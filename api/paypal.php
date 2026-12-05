<?php

session_start();

require_once __DIR__ . '/../Model/conexion.php';
require_once __DIR__ . '/../Model/ErrorHandler.php';
require_once __DIR__ . '/../Controller/ApiPayPalController.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function responderPayPal(int $codigo, array $datos): never
{
    http_response_code($codigo);
    echo json_encode($datos);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');

    responderPayPal(405, [
        'success' => false,
        'message' => 'Método no permitido.'
    ]);
}

if (
    empty($_SESSION['usuario_id'])
    || ($_SESSION['usuario_rol'] ?? '') !== 'Estudiante'
) {
    responderPayPal(403, [
        'success' => false,
        'message' => 'No tienes permisos para realizar compras.'
    ]);
}

try {
    $datos = json_decode(
        file_get_contents('php://input'),
        true,
        512,
        JSON_THROW_ON_ERROR
    );

    if (!is_array($datos)) {
        throw new InvalidArgumentException(
            'La petición no es válida.'
        );
    }

    $idCurso = filter_var(
        $datos['id_curso'] ?? null,
        FILTER_VALIDATE_INT
    );

    if (!$idCurso || $idCurso <= 0) {
        throw new InvalidArgumentException(
            'El identificador del curso no es válido.'
        );
    }

    $baseDatos = new Database();
    $pdo = $baseDatos->conectar();

    $controller = new ApiPayPalController($pdo);

    $resultado = $controller->crearOrden(
        (int) $_SESSION['usuario_id'],
        (int) $idCurso
    );

    responderPayPal(200, $resultado);

} catch (JsonException $e) {
    responderPayPal(400, [
        'success' => false,
        'message' => 'El cuerpo de la petición no contiene JSON válido.'
    ]);

} catch (InvalidArgumentException $e) {
    responderPayPal(400, [
        'success' => false,
        'message' => $e->getMessage()
    ]);

} catch (RuntimeException $e) {
    error_log('Error iniciando PayPal: ' . $e->getMessage());

    responderPayPal(422, [
        'success' => false,
        'message' => $e->getMessage()
    ]);

} catch (Throwable $e) {
    error_log('Error interno de PayPal: ' . $e);

    responderPayPal(500, [
        'success' => false,
        'message' => 'No se pudo iniciar el pago con PayPal.'
    ]);
}