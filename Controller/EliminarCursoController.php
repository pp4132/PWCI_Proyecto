<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../Middleware/AuthMiddleware.php';
require_once __DIR__ . '/../Model/conexion.php';
require_once __DIR__ . '/../Model/Curso.php';
require_once __DIR__ . '/../Model/Usuario.php';
require_once __DIR__ . '/../Model/ErrorHandler.php';

AuthMiddleware::requiereRol([
    'Instructor'
]);

$idUsuario = AuthMiddleware::obtenerUsuarioId();
$rolSesion = AuthMiddleware::obtenerRol();

try {
    $database = new Database();
    $db = $database->conectar();
    $modelocurso = new Curso($db);

    
    

    require __DIR__ . '/../Controller/MisCursosController.php';

} catch (Throwable $e) {
    error_log('Error en EliminarCursoController: ' . $e->getMessage());

    http_response_code(500);

    ErrorHandler::handle(
        $e,
        'Crear curso',
        true
    );
    exit('No se pudo cargar para crear los cursos.');
}
