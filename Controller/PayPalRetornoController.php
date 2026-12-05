<?php

session_start();

require_once __DIR__ . '/../Model/ENV.php';
require_once __DIR__ . '/../Model/conexion.php';
require_once __DIR__ . '/../Model/Pago.php';
require_once __DIR__ . '/../Model/PayPalService.php';

function mostrarResultadoPayPal(
    string $mensaje,
    bool $exito = false
): never {
    $titulo = $exito ? 'Pago completado' : 'Pago no completado';

    echo '<!DOCTYPE html>
    <html lang="es">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>' . htmlspecialchars($titulo, ENT_QUOTES, 'UTF-8') . '</title>
    </head>
    <body>
        <main>
            <h1>' . htmlspecialchars($titulo, ENT_QUOTES, 'UTF-8') . '</h1>
            <p>' . htmlspecialchars($mensaje, ENT_QUOTES, 'UTF-8') . '</p>
            <a href="../View/Compartidas/Tablero.php">Volver al tablero</a>
        </main>
    </body>
    </html>';

    exit;
}

if (
    empty($_SESSION['usuario_id'])
    || ($_SESSION['usuario_rol'] ?? '') !== 'Estudiante'
) {
    http_response_code(403);
    mostrarResultadoPayPal(
        'Debes iniciar sesión como estudiante para consultar tu pago.'
    );
}

$orderId = $_GET['token'] ?? '';

if (!is_string($orderId) || trim($orderId) === '') {
    http_response_code(400);
    mostrarResultadoPayPal(
        'No se recibió un identificador de orden válido.'
    );
}

try {
    Env::cargar(__DIR__ . '/../.env');

    $baseDatos = new Database();
    $pdo = $baseDatos->conectar();

    $pagoModel = new Pago($pdo);

    $idEstudiante = (int) $_SESSION['usuario_id'];

    // Comprobar que la orden pertenece al estudiante.
    $pago = $pagoModel->obtenerOrdenPayPal(
        $orderId,
        $idEstudiante
    );

    if (!$pago) {
        http_response_code(403);
        mostrarResultadoPayPal(
            'La orden no pertenece a tu cuenta.'
        );
    }

    // Si ya se completó, no volver a capturar ni inscribir.
    if ($pago['estado_pago'] === 'Completado') {
        mostrarResultadoPayPal(
            'Tu pago ya está confirmado y tu inscripción está registrada.',
            true
        );
    }

    if ($pago['estado_pago'] !== 'Pendiente') {
        mostrarResultadoPayPal(
            'Esta orden ya no se encuentra pendiente.'
        );
    }

    $paypal = new PayPalService(
        $_ENV['PAYPAL_CLIENT_ID'] ?? '',
        $_ENV['PAYPAL_CLIENT_SECRET'] ?? '',
        $_ENV['PAYPAL_MODE'] ?? 'sandbox'
    );

    // Consultar la orden directamente en PayPal.
    $orden = $paypal->obtenerOrden($orderId);

    if (($orden['status'] ?? '') === 'COMPLETED') {
        // PayPal ya capturó la orden. Recuperamos sus datos
        // en lugar de intentar capturarla otra vez.
        $captura = $orden;

    } elseif (($orden['status'] ?? '') === 'APPROVED') {
        $captura = $paypal->capturarOrden($orderId);

    } else {
        mostrarResultadoPayPal(
            'PayPal todavía no ha aprobado esta orden.'
        );
    }

    // Capturar el pago desde el servidor.
    $captura = $paypal->capturarOrden($orderId);

    if (($captura['status'] ?? '') !== 'COMPLETED') {
        mostrarResultadoPayPal(
            'PayPal no confirmó la captura del pago.'
        );
    }

    $unidad = $captura['purchase_units'][0] ?? [];
    $capturaDatos = $unidad['payments']['captures'][0] ?? [];
    $importe = $capturaDatos['amount'] ?? [];

    $idEstudianteOrden = filter_var(
        $unidad['custom_id'] ?? null,
        FILTER_VALIDATE_INT
    );

    $idCursoOrden = filter_var(
        $unidad['reference_id'] ?? null,
        FILTER_VALIDATE_INT
    );

    if (
        $idEstudianteOrden !== $idEstudiante
        || $idCursoOrden !== (int) $pago['id_curso']
        || ($capturaDatos['status'] ?? '') !== 'COMPLETED'
        || strtoupper($importe['currency_code'] ?? '') !== 'MXN'
        || !isset($importe['value'])
    ) {
        throw new RuntimeException(
            'Los datos confirmados por PayPal no coinciden con el pago.'
        );
    }

    // Confirmar en MySQL e inscribir al estudiante.
    $pagoModel->confirmarPagoPayPal(
        $orderId,
        $idEstudiante,
        (int) $pago['id_curso'],
        (string) $importe['value'],
        (string) $importe['currency_code']
    );

    mostrarResultadoPayPal(
        'Tu pago fue confirmado correctamente. Ya puedes acceder al curso.',
        true
    );

} catch (Throwable $e) {
    error_log('Error en retorno PayPal: ' . $e);

    http_response_code(500);

    mostrarResultadoPayPal(
        'No pudimos confirmar tu pago en este momento. Si PayPal ya realizó el cobro, no vuelvas a pagar; contacta con soporte para verificar la operación.'
    );
}