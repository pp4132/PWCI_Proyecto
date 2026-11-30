<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../Middleware/AuthMiddleware.php';
require_once __DIR__ . '/../Model/conexion.php';
require_once __DIR__ . '/../Model/Categoria.php';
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

    $categoria=new Categoria($db);
    $modeloUsuario=new Usuario($db);

    $categorias= $categoria->obtener();

    $usuarioDB = $modeloUsuario->obtenerUsuario($idUsuario);

    if (
        !$usuarioDB ||
        $usuarioDB['estatus'] !== 'Activo'
    ) {
        http_response_code(403);
        exit('La cuenta no está activa o no existe.');
    }

    $rolesPermitidos = [
        'instructor' => 'Instructor'
    ];

    $claveRol = strtolower(
        trim($usuarioDB['nombre_rol'])
    );

    $rolBD = $rolesPermitidos[$claveRol] ?? null;

    if ($rolBD === null || $rolBD !== $rolSesion) {
        http_response_code(403);
        exit('La sesión no coincide con el rol actual.');
    }

    $datos = [
        'usuario' => [
            'id' => (int) $usuarioDB['id_usuario'],
            'nombre' => $usuarioDB['nombre'],
            'apellido' => $usuarioDB['apellidos'],
            'correo' => $usuarioDB['email'],
            'foto' => $usuarioDB['foto'],
            'telefono' => '',
            'rol' => $rolBD
        ]
    ];

    require __DIR__ . '/../View/Instructor/CreacionCurso.php';

} catch (Throwable $e) {
    error_log('Error en CrearCursosController: ' . $e->getMessage());

    http_response_code(500);

    ErrorHandler::handle(
        $e,
        'Crear curso',
        true
    );
    exit('No se pudo cargar para crear los cursos.');
}
