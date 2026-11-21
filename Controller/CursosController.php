
<?php

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../Middleware/AuthMiddleware.php';
require_once __DIR__ . '/../Model/conexion.php';
require_once __DIR__ . '/../Model/Usuario.php';
require_once __DIR__ . '/../Model/Curso.php';

// =====================================================
// 1. VALIDAR ACCESO
// =====================================================

AuthMiddleware::requiereRol([
    'Estudiante'
]);

$idUsuario = AuthMiddleware::obtenerUsuarioId();
$rolSesion = AuthMiddleware::obtenerRol();

try {

    // =====================================================
    // 2. CONECTAR A LA BASE DE DATOS
    // =====================================================

    $database = new Database();
    $db = $database->conectar();

    $modeloUsuario = new Usuario($db);
    $modeloCurso = new Curso($db);

    // =====================================================
    // 3. OBTENER Y VALIDAR AL USUARIO
    // =====================================================

    $usuarioDB = $modeloUsuario->obtenerUsuario($idUsuario);

    if (
        !$usuarioDB ||
        $usuarioDB['estatus'] !== 'Activo'
    ) {
        http_response_code(403);
        exit('La cuenta no está activa o no existe.');
    }

    // =====================================================
    // 4. VALIDAR ROL
    // =====================================================

    $rolesPermitidos = [
        'estudiante' => 'Estudiante'
    ];

    $claveRol = strtolower(
        trim($usuarioDB['nombre_rol'])
    );

    $rolBD = $rolesPermitidos[$claveRol] ?? null;

    if (
        $rolBD === null ||
        $rolBD !== $rolSesion
    ) {
        http_response_code(403);
        exit('La sesión no coincide con el rol actual.');
    }

    // =====================================================
    // 5. OBTENER CURSOS DEL ESTUDIANTE
    // =====================================================

    $cursosDB = $modeloCurso->obtenerCursosEstudiante(
        $idUsuario
    );

    // =====================================================
    // 6. PREPARAR DATOS PARA LA VISTA
    // =====================================================

    $cursos = [];

    foreach ($cursosDB as $curso) {

        $completado = (bool) $curso['completado'];

        $cursos[] = [
            'id' => (int) $curso['id'],

            'titulo' => $curso['titulo'],

            'categoria' => $curso['categoria'],

            'instructor' => $curso['instructor'],

            'progreso' => (int) $curso['progreso'],

            'lecciones' => (int) $curso['lecciones'],

            'completadas' => (int) $curso['completadas'],

            'estado' => $completado
                ? 'Completado'
                : 'En progreso',

            'imagen_url' => $curso['imagen_url'],

            'fecha_inscripcion' => $curso['fecha_inscripcion'],

            'color' => 'purple'
        ];
    }

    // =====================================================
    // 7. ENVIAR INFORMACIÓN A LA VISTA
    // =====================================================

    $datos = [

        'usuario' => [
            'id' => (int) $usuarioDB['id_usuario'],

            'nombre' => $usuarioDB['nombre'],

            'apellido' => $usuarioDB['apellidos'],

            'correo' => $usuarioDB['email'],

            'foto' => $usuarioDB['foto'],

            'telefono' => '',

            'rol' => $rolBD
        ],

        'cursos' => $cursos
    ];

    require __DIR__ . '/../View/Estudiante/Cursos.php';

} catch (Throwable $e) {

    error_log(
        'Error en CursosController: ' . $e->getMessage()
    );

    http_response_code(500);

    exit('No se pudo cargar los cursos.');
}
