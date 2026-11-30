<?php

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../Middleware/AuthMiddleware.php';
require_once __DIR__ . '/../Model/conexion.php';
require_once __DIR__ . '/../Model/Kardex.php';
require_once __DIR__ . '/../Model/Usuario.php';
require_once __DIR__ . '/../Model/ErrorHandler.php';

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
    // 2. CONECTAR BASE DE DATOS
    // =====================================================

    $database = new Database();
    $db = $database->conectar();

    // =====================================================
    // 3. INSTANCIAR MODELO
    // =====================================================

    $modeloKardex = new Kardex($db);
    $modeloUsuario = new Usuario($db);

    // =====================================================
    // 4. OBTENER INFORMACIÓN DEL ESTUDIANTE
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
    // 5. VALIDAR ROL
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
    // 6. OBTENER HISTORIAL ACADÉMICO
    // =====================================================

    $kardexDB = $modeloKardex->obtenerCursos(
        $idUsuario
    );

    $kardex = [];

    foreach ($kardexDB as $curso) {

        $kardex[] = [

            'id' => (int) $curso['id'],

            'curso' => $curso['curso'],

            'categoria' => $curso['categoria'],

            'instructor' => $curso['instructor'],

            'fecha' => date(
                'd/m/Y',
                strtotime($curso['fecha_inscripcion'])
            ),

            'progreso' => (int) $curso['progreso'],

            'estado' => $curso['estado'],

            'estado_inscripcion' => $curso['estado_inscripcion'],

            'lecciones' => (int) $curso['total_lecciones'],

            'completadas' => (int) $curso['lecciones_completadas']

        ];
    }

    // =====================================================
    // 7. OBTENER CERTIFICADOS
    // =====================================================

    $certificadosDB = $modeloKardex->obtenerCertificados(
        $idUsuario
    );

    $certificados = [];

    foreach ($certificadosDB as $certificado) {

        $certificados[] = [

            'id' => (int) $certificado['id_certificado'],

            'curso' => $certificado['curso'],

            'instructor' => $certificado['instructor'],

            'fecha' => date(
                'd/m/Y',
                strtotime($certificado['fecha_terminacion'])
            ),

            'codigo' => 'CERT-' .
                $certificado['id_certificado']

        ];
    }

    // =====================================================
    // 8. PREPARAR INFORMACIÓN PARA LA VISTA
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

        'kardex' => $kardex,

        'certificados' => $certificados

    ];

    // =====================================================
    // 9. CARGAR VISTA
    // =====================================================

    require __DIR__ . '/../View/Estudiante/Kardex.php';

} catch (Throwable $e) {

    error_log(
        'Error en KardexController: ' . $e->getMessage()
    );

    http_response_code(500);

    ErrorHandler::handle(
        $e,
        'Cargar kardex',
        true
    );

    exit('No se pudo cargar el Kardex.');
}
