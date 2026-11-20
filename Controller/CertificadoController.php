
<?php

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../Middleware/AuthMiddleware.php';
require_once __DIR__ . '/../Model/conexion.php';
require_once __DIR__ . '/../Model/ErrorHandler.php';

// =====================================================
// 1. VALIDAR ACCESO
// =====================================================

AuthMiddleware::requiereRol([
    'Estudiante'
]);

$idEstudiante = AuthMiddleware::obtenerUsuarioId();
$rolSesion = AuthMiddleware::obtenerRol();

if (!$idEstudiante || $rolSesion !== 'Estudiante') {

    http_response_code(403);
    exit('No tienes autorización para consultar certificados.');

}

// =====================================================
// 2. OBTENER IDENTIFICADOR DEL CERTIFICADO
// =====================================================

$idCertificado = filter_input(
    INPUT_GET,
    'id',
    FILTER_VALIDATE_INT
);

try {

    $database = new Database();
    $db = $database->conectar();

    // =====================================================
    // 3. VALIDAR ESTUDIANTE
    // =====================================================
    $sql = "
        SELECT
            u.id_usuario,
            u.nombre,
            u.apellidos,
            u.email,
            u.foto,
            u.estatus,
            r.nombre_rol
        FROM usuarios u
        INNER JOIN roles r
            ON r.id_rol = u.id_rol
        WHERE u.id_usuario = :id
        LIMIT 1
    ";

    $stmtUsuario = $db->prepare($sql);

    $stmtUsuario->execute([
        'id' => $idEstudiante
    ]);

    $usuarioDB = $stmtUsuario->fetch(PDO::FETCH_ASSOC);

    if (
        !$usuarioDB ||
        $usuarioDB['estatus'] !== 'Activo' ||
        strtolower(trim($usuarioDB['nombre_rol'])) !== 'estudiante'
    ) {

        http_response_code(403);
        exit('La cuenta no está autorizada.');

    }

    // =====================================================
    // 4. CONSULTAR CERTIFICADOS
    // =====================================================

    $sqlCertificados = "

        SELECT

            cert.id_certificado,
            cert.id_curso,
            cert.fecha_terminacion,

            c.nombre_curso,
            c.descripcion,
            c.imagen_url,

            CONCAT(
                instructor.nombre,
                ' ',
                instructor.apellidos
            ) AS instructor,

            CONCAT(
                estudiante.nombre,
                ' ',
                estudiante.apellidos
            ) AS estudiante

        FROM certificados cert

        INNER JOIN cursos c
            ON c.id_curso = cert.id_curso

        INNER JOIN usuarios estudiante
            ON estudiante.id_usuario = cert.id_estudiante

        INNER JOIN usuarios instructor
            ON instructor.id_usuario = cert.id_instructor

        WHERE cert.id_estudiante = :id_estudiante

        ORDER BY cert.fecha_terminacion DESC

    ";

    $stmtCertificados = $db->prepare($sqlCertificados);

    $stmtCertificados->execute([
        'id_estudiante' => $idEstudiante
    ]);

    $certificadosDB = $stmtCertificados->fetchAll(
        PDO::FETCH_ASSOC
    );

    // =====================================================
    // 5. PREPARAR CERTIFICADOS
    // =====================================================

    $certificados = [];

    foreach ($certificadosDB as $certificado) {

        $certificados[] = [

            'id' => (int) $certificado['id_certificado'],

            'id_curso' => (int) $certificado['id_curso'],

            'curso' => $certificado['nombre_curso'],

            'descripcion' => $certificado['descripcion'],

            'imagen' => $certificado['imagen_url'],

            'estudiante' => $certificado['estudiante'],

            'instructor' => $certificado['instructor'],

            'fecha_terminacion' => $certificado['fecha_terminacion']

        ];

    }

    // =====================================================
    // 6. CONSULTAR CERTIFICADO INDIVIDUAL
    // =====================================================

    $certificadoSeleccionado = null;

    if ($idCertificado !== false && $idCertificado !== null) {

        if ($idCertificado <= 0) {

            http_response_code(400);
            exit('Identificador de certificado inválido.');

        }

        foreach ($certificados as $certificado) {

            if ($certificado['id'] === $idCertificado) {

                $certificadoSeleccionado = $certificado;
                break;

            }

        }

        if (!$certificadoSeleccionado) {

            http_response_code(404);
            exit('El certificado no existe o no te pertenece.');

        }

    }

    // =====================================================
    // 7. PREPARAR DATOS PARA LA VISTA
    // =====================================================

    $datos = [
        'usuario' => [
            'id' => (int) $usuarioDB['id_usuario'],
            'nombre' => $usuarioDB['nombre'],
            'apellido' => $usuarioDB['apellidos'],
            'correo' => $usuarioDB['email'],
            'foto' => $usuarioDB['foto'],
            'telefono' => '',
            'rol' => $rolSesion
        ],

        'certificados' => $certificados,

        'certificado' => $certificadoSeleccionado

    ];

    // =====================================================
    // 8. CARGAR VISTA
    // =====================================================

    require __DIR__ . '/../View/Estudiante/Certificados.php';

} catch (Throwable $e) {

    error_log(
        'Error en CertificadoController: ' . $e->getMessage()
    );

    http_response_code(500);

    ErrorHandler::handle(
        $e,
        'certificados no cargo:',
        true
    );

    exit('No se pudieron cargar los certificados.');

}
