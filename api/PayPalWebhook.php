<?php

require_once __DIR__ . '/../Model/ENV.php';
require_once __DIR__ . '/../Model/conexion.php';
require_once __DIR__ . '/../Model/Pago.php';
require_once __DIR__ . '/../Model/PayPalService.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function responderPayPalWebhook(
    int $codigo,
    array $datos
): never {
    http_response_code($codigo);

    echo json_encode(
        $datos,
        JSON_UNESCAPED_UNICODE
    );

    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');

    responderPayPalWebhook(405, [
        'success' => false,
        'message' => 'Método no permitido.'
    ]);
}

try {
    // 1. Cargar configuración.
    Env::cargar(__DIR__ . '/../.env');

    $clientId = $_ENV['PAYPAL_CLIENT_ID'] ?? '';
    $clientSecret = $_ENV['PAYPAL_CLIENT_SECRET'] ?? '';
    $mode = $_ENV['PAYPAL_MODE'] ?? 'sandbox';
    $webhookId = $_ENV['PAYPAL_WEBHOOK_ID'] ?? '';

    if (
        $clientId === ''
        || $clientSecret === ''
        || $webhookId === ''
    ) {
        throw new RuntimeException(
            'La configuración del webhook PayPal está incompleta.'
        );
    }

    // 2. Obtener el cuerpo original.
    $payload = file_get_contents('php://input');

    if ($payload === false || $payload === '') {
        responderPayPalWebhook(400, [
            'success' => false,
            'message' => 'El cuerpo del evento está vacío.'
        ]);
    }

    // 3. Decodificar el evento.
    $evento = json_decode(
        $payload,
        true,
        512,
        JSON_THROW_ON_ERROR
    );

    if (!is_array($evento)) {
        responderPayPalWebhook(400, [
            'success' => false,
            'message' => 'El evento recibido no es válido.'
        ]);
    }

    // 4. Obtener los encabezados enviados por PayPal.
    $headers = [
        'transmission_id' =>
            $_SERVER['HTTP_PAYPAL_TRANSMISSION_ID'] ?? '',

        'transmission_time' =>
            $_SERVER['HTTP_PAYPAL_TRANSMISSION_TIME'] ?? '',

        'cert_url' =>
            $_SERVER['HTTP_PAYPAL_CERT_URL'] ?? '',

        'auth_algo' =>
            $_SERVER['HTTP_PAYPAL_AUTH_ALGO'] ?? '',

        'transmission_sig' =>
            $_SERVER['HTTP_PAYPAL_TRANSMISSION_SIG'] ?? ''
    ];

    $paypal = new PayPalService(
        $clientId,
        $clientSecret,
        $mode
    );

    // 5. Verificar la autenticidad del evento.
    $firmaValida = $paypal->verificarWebhook(
        $headers,
        $evento,
        $webhookId
    );

    if (!$firmaValida) {
        error_log(
            'PayPal webhook: firma inválida. Evento: '
            . ($evento['id'] ?? 'sin ID')
        );

        responderPayPalWebhook(400, [
            'success' => false,
            'message' => 'La firma del webhook no es válida.'
        ]);
    }

    // 6. Identificar el evento.
    $tipo = $evento['event_type'] ?? '';

    // Solo procesamos las capturas completadas.
    if ($tipo !== 'PAYMENT.CAPTURE.COMPLETED') {
        responderPayPalWebhook(200, [
            'success' => true,
            'message' => 'Evento recibido e ignorado.'
        ]);
    }

    $recurso = $evento['resource'] ?? [];

    if (
        !is_array($recurso)
        || ($recurso['status'] ?? '') !== 'COMPLETED'
    ) {
        responderPayPalWebhook(400, [
            'success' => false,
            'message' => 'Los datos de la captura no son válidos.'
        ]);
    }

    $captureId = $recurso['id'] ?? '';

    $orderId =
        $recurso['supplementary_data']['related_ids']['order_id']
        ?? '';

    if (
        !is_string($captureId)
        || $captureId === ''
        || !is_string($orderId)
        || $orderId === ''
    ) {
        responderPayPalWebhook(400, [
            'success' => false,
            'message' => 'No se identificó la orden o la captura.'
        ]);
    }

    // 7. Consultar la orden directamente en PayPal.
    $orden = $paypal->obtenerOrden($orderId);

    if (($orden['status'] ?? '') !== 'COMPLETED') {
        responderPayPalWebhook(200, [
            'success' => true,
            'message' => 'La orden todavía no está completada.'
        ]);
    }

    // 8. Comprobar que la captura recibida pertenece
    //    realmente a la orden consultada.
    $capturaEncontrada = null;
    $unidadEncontrada = null;

    foreach (($orden['purchase_units'] ?? []) as $unidad) {
        $capturas = $unidad['payments']['captures'] ?? [];

        foreach ($capturas as $captura) {
            if (
                ($captura['id'] ?? '') === $captureId
                && ($captura['status'] ?? '') === 'COMPLETED'
            ) {
                $capturaEncontrada = $captura;
                $unidadEncontrada = $unidad;
                break 2;
            }
        }
    }

    if (!$capturaEncontrada || !$unidadEncontrada) {
        throw new RuntimeException(
            'La captura no coincide con la orden consultada.'
        );
    }

    // 9. Comprobar estudiante, curso e importe.
    $idEstudiante = filter_var(
        $unidadEncontrada['custom_id'] ?? null,
        FILTER_VALIDATE_INT
    );

    $idCurso = filter_var(
        $unidadEncontrada['reference_id'] ?? null,
        FILTER_VALIDATE_INT
    );

    $importe = $capturaEncontrada['amount'] ?? [];

    $moneda = strtoupper(
        $importe['currency_code'] ?? ''
    );

    $valor = $importe['value'] ?? '';

    if (
        !$idEstudiante
        || !$idCurso
        || $moneda !== 'MXN'
        || !is_string($valor)
        || !preg_match('/^\d+\.\d{2}$/', $valor)
        || (float) $valor <= 0
    ) {
        throw new RuntimeException(
            'Los datos de la captura no son válidos.'
        );
    }

    // 10. Conectar a MySQL.
    $baseDatos = new Database();
    $pdo = $baseDatos->conectar();

    $pagoModel = new Pago($pdo);

    // 11. Confirmar el pago e inscribir al estudiante.
    // Este método comprueba la orden, el propietario,
    // el curso, el importe y la moneda dentro de una transacción.
    $pagoModel->confirmarPagoPayPal(
        $orderId,
        (int) $idEstudiante,
        (int) $idCurso,
        $valor,
        $moneda
    );

    responderPayPalWebhook(200, [
        'success' => true,
        'message' => 'Pago PayPal confirmado correctamente.'
    ]);

} catch (JsonException $e) {
    responderPayPalWebhook(400, [
        'success' => false,
        'message' => 'El evento no contiene JSON válido.'
    ]);

} catch (Throwable $e) {
    error_log(
        'Error procesando PayPalWebhook: ' . $e
    );

    // Un error interno devuelve 500 para que PayPal
    // pueda volver a intentar entregar la notificación.
    responderPayPalWebhook(500, [
        'success' => false,
        'message' => 'No fue posible procesar el evento.'
    ]);
}