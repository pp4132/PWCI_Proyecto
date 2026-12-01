<?php

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../Middleware/AuthMiddleware.php';
require_once __DIR__ . '/../Model/conexion.php';
require_once __DIR__ . '/../Model/Curso.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Solo los instructores pueden dar de baja sus cursos.
AuthMiddleware::requiereRol(['Instructor']);

$idInstructor = AuthMiddleware::obtenerUsuarioId();

// Solo aceptar solicitudes POST.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Método no permitido.');
}

// Validar token CSRF.
$token = $_POST['csrf_token'] ?? '';

if (
    empty($_SESSION['csrf_baja_curso']) ||
    !is_string($token) ||
    !hash_equals($_SESSION['csrf_baja_curso'], $token)
) {
    http_response_code(403);
    exit('Solicitud no válida. Regresa a Mis cursos e inténtalo nuevamente.');
}

// Validar identificador.
$idCurso = filter_var(
    $_POST['id_curso'] ?? null,
    FILTER_VALIDATE_INT
);

if (!$idCurso || $idCurso <= 0) {
    header('Location: ' . url('Controller/MisCursosController.php?baja=error'));
    exit;
}

try {

    $database = new Database();
    $db = $database->conectar();

    $cursoModel = new Curso($db);

    $resultado = $cursoModel->darBajaCurso(
        $idCurso,
        $idInstructor
    );

    // Evitar reutilizar el token después de la operación.
    unset($_SESSION['csrf_baja_curso']);

    if ($resultado) {
        header('Location: ' . url('Controller/MisCursosController.php?baja=ok'));
        exit;
    }

    header('Location: ' . url('Controller/MisCursosController.php?baja=error'));
    exit;

} catch (Throwable $e) {

    error_log(
        'Error al dar de baja el curso: ' . $e->getMessage()
    );

    header('Location: ' . url('Controller/MisCursosController.php?baja=error'));
    exit;
}
