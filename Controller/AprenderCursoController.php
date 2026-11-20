
<?php

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../Middleware/AuthMiddleware.php';
require_once __DIR__ . '/../Model/conexion.php';

// =====================================================
// 1. VALIDAR ACCESO
// =====================================================

AuthMiddleware::requiereRol([
    'Estudiante'
]);

$idUsuario = AuthMiddleware::obtenerUsuarioId();
$rolSesion = AuthMiddleware::obtenerRol();

// =====================================================
// 2. OBTENER ID DEL CURSO
// =====================================================

$idCurso = filter_input(
    INPUT_GET,
    'id',
    FILTER_VALIDATE_INT
);

if (!$idCurso || $idCurso <= 0) {

    http_response_code(400);

    exit('El identificador del curso no es válido.');

}

try {

    $database = new Database();
    $db = $database->conectar();

    // =====================================================
    // 3. VALIDAR ESTUDIANTE
    // =====================================================

    $sqlUsuario = "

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

    $stmtUsuario = $db->prepare($sqlUsuario);

    $stmtUsuario->execute([
        'id' => $idUsuario
    ]);

    $usuarioDB = $stmtUsuario->fetch(PDO::FETCH_ASSOC);

    if (
        !$usuarioDB ||
        $usuarioDB['estatus'] !== 'Activo' ||
        strtolower(trim($usuarioDB['nombre_rol'])) !== 'estudiante' ||
        $rolSesion !== 'Estudiante'
    ) {

        http_response_code(403);

        exit('No tienes autorización para acceder.');

    }

    // =====================================================
    // 4. OBTENER CURSO Y VALIDAR INSCRIPCIÓN
    // =====================================================

    $sqlCurso = "

        SELECT

            c.id_curso,
            c.nombre_curso,
            c.descripcion,
            c.imagen_url,
            c.video_url,
            c.nivel,
            c.estatus AS curso_publicado,

            cat.nombre_categoria,

            CONCAT(
                instructor.nombre,
                ' ',
                instructor.apellidos
            ) AS instructor,

            i.id_inscripcion,
            i.fecha_inscripcion,
            i.estatus AS estado_inscripcion

        FROM cursos c

        INNER JOIN categorias cat
            ON cat.id_categoria = c.id_categoria

        INNER JOIN usuarios instructor
            ON instructor.id_usuario = c.id_instructor

        INNER JOIN inscripciones i
            ON i.id_curso = c.id_curso

        WHERE

            c.id_curso = :id_curso

            AND i.id_estudiante = :id_estudiante

            AND i.estatus IN ('Activa', 'Terminada')

        LIMIT 1

    ";

    $stmtCurso = $db->prepare($sqlCurso);

    $stmtCurso->execute([
        'id_curso' => $idCurso,
        'id_estudiante' => $idUsuario
    ]);

    $cursoDB = $stmtCurso->fetch(PDO::FETCH_ASSOC);

    if (!$cursoDB) {

        http_response_code(403);

        exit('No estás inscrito en este curso o no tienes acceso.');

    }

    // =====================================================
    // 5. OBTENER MÓDULOS
    // =====================================================

    $sqlModulos = "

        SELECT

            id_modulo,
            titulo,
            orden

        FROM modulos

        WHERE id_curso = :id_curso

        ORDER BY orden ASC

    ";

    $stmtModulos = $db->prepare($sqlModulos);

    $stmtModulos->execute([
        'id_curso' => $idCurso
    ]);

    $modulosDB = $stmtModulos->fetchAll(PDO::FETCH_ASSOC);

    // =====================================================
    // 6. PREPARAR ESTRUCTURA DE MÓDULOS
    // =====================================================

    $modulos = [];

    foreach ($modulosDB as $modulo) {

        $idModulo = (int) $modulo['id_modulo'];

        $modulos[$idModulo] = [

            'id' => $idModulo,

            'titulo' => $modulo['titulo'],

            'orden' => (int) $modulo['orden'],

            'lecciones' => []

        ];

    }

    // =====================================================
    // 7. OBTENER LECCIONES, MATERIALES Y PROGRESO
    // =====================================================

    $sqlLecciones = "

        SELECT

            l.id_leccion,
            l.id_modulo,
            l.titulo,
            l.descripcion,
            l.orden,

            mm.id_multimedia,
            mm.link_multimedia,
            mm.tipo,

            COALESCE(
                pl.completada,
                0
            ) AS completada

        FROM lecciones l

        LEFT JOIN multimedia mm

            ON mm.id_leccion = l.id_leccion

            AND mm.id_curso = l.id_curso

        LEFT JOIN progreso_leccion pl

            ON pl.id_leccion = l.id_leccion

            AND pl.id_estudiante = :id_estudiante

        WHERE l.id_curso = :id_curso

        ORDER BY

            l.id_modulo ASC,
            l.orden ASC,
            mm.id_multimedia ASC

    ";

    $stmtLecciones = $db->prepare($sqlLecciones);

    $stmtLecciones->execute([
        'id_estudiante' => $idUsuario,
        'id_curso' => $idCurso
    ]);

    $leccionesDB = $stmtLecciones->fetchAll(PDO::FETCH_ASSOC);

    // =====================================================
    // 8. ORGANIZAR LECCIONES Y MATERIALES
    // =====================================================

    $leccionesOrganizadas = [];

    foreach ($leccionesDB as $fila) {

        $idLeccion = (int) $fila['id_leccion'];

        $idModulo = $fila['id_modulo'] !== null
            ? (int) $fila['id_modulo']
            : 0;

        // ---------------------------------------------
        // CREAR MÓDULO PARA LECCIONES SIN MÓDULO
        // ---------------------------------------------

        if (!isset($modulos[$idModulo])) {

            $modulos[$idModulo] = [

                'id' => $idModulo,

                'titulo' => 'Lecciones generales',

                'orden' => 999999,

                'lecciones' => []

            ];

        }

        // ---------------------------------------------
        // CREAR LECCIÓN UNA SOLA VEZ
        // ---------------------------------------------

        if (!isset($leccionesOrganizadas[$idLeccion])) {

            $leccionesOrganizadas[$idLeccion] = [

                'id' => $idLeccion,

                'titulo' => $fila['titulo'],

                'descripcion' => $fila['descripcion'],

                'orden' => (int) $fila['orden'],

                'completada' => (bool) $fila['completada'],

                'materiales' => []

            ];

        }

        // ---------------------------------------------
        // AGREGAR MATERIAL MULTIMEDIA
        // ---------------------------------------------

        if ($fila['id_multimedia'] !== null) {

            $leccionesOrganizadas[$idLeccion]['materiales'][] = [

                'id' => (int) $fila['id_multimedia'],

                'url' => $fila['link_multimedia'],

                'tipo' => $fila['tipo']

            ];

        }

    }

    // =====================================================
    // 9. DISTRIBUIR LECCIONES EN SUS MÓDULOS
    // =====================================================

    foreach ($leccionesDB as $fila) {

        $idModulo = $fila['id_modulo'] !== null
            ? (int) $fila['id_modulo']
            : 0;

        $idLeccion = (int) $fila['id_leccion'];

        // Evitar agregar una misma lección varias veces
        // debido a que puede tener varios materiales.

        $existe = false;

        foreach ($modulos[$idModulo]['lecciones'] as $leccion) {

            if ($leccion['id'] === $idLeccion) {

                $existe = true;
                break;

            }

        }

        if (!$existe) {

            $modulos[$idModulo]['lecciones'][] =
                $leccionesOrganizadas[$idLeccion];

        }

    }

    // =====================================================
    // 10. ORDENAR MÓDULOS Y LECCIONES
    // =====================================================

    usort($modulos, function ($a, $b) {

        return $a['orden'] <=> $b['orden'];

    });

    foreach ($modulos as &$modulo) {

        usort(
            $modulo['lecciones'],
            function ($a, $b) {

                return $a['orden'] <=> $b['orden'];

            }
        );

    }

    unset($modulo);

    $modulos = array_values($modulos);

    // =====================================================
    // 11. CALCULAR PROGRESO DEL ESTUDIANTE
    // =====================================================

    $totalLecciones = 0;

    $leccionesCompletadas = 0;

    foreach ($modulos as $modulo) {

        foreach ($modulo['lecciones'] as $leccion) {

            $totalLecciones++;

            if ($leccion['completada']) {

                $leccionesCompletadas++;

            }

        }

    }

    $progreso = $totalLecciones > 0

        ? (int) round(
            ($leccionesCompletadas / $totalLecciones) * 100
        )

        : 0;

    // =====================================================
    // 12. PREPARAR DATOS PARA LA VISTA
    // =====================================================

    $datos = [

        'usuario' => [

            'id' => (int) $usuarioDB['id_usuario'],

            'nombre' => $usuarioDB['nombre'],

            'apellido' => $usuarioDB['apellidos'],

            'correo' => $usuarioDB['email'],

            'foto' => $usuarioDB['foto'],

            'rol' => 'Estudiante'

        ],

        'curso' => [

            'id' => (int) $cursoDB['id_curso'],

            'titulo' => $cursoDB['nombre_curso'],

            'descripcion' => $cursoDB['descripcion'],

            'imagen' => $cursoDB['imagen_url'],

            'video' => $cursoDB['video_url'],

            'categoria' => $cursoDB['nombre_categoria'],

            'nivel' => $cursoDB['nivel'],

            'instructor' => $cursoDB['instructor'],

            'estado_inscripcion' => $cursoDB['estado_inscripcion'],

            'fecha_inscripcion' => $cursoDB['fecha_inscripcion']

        ],

        'modulos' => $modulos,

        'progreso' => [

            'total_lecciones' => $totalLecciones,

            'completadas' => $leccionesCompletadas,

            'porcentaje' => $progreso

        ]

    ];

    // =====================================================
    // 13. CARGAR VISTA
    // =====================================================

    require __DIR__ . '/../View/Estudiante/CursoIn.php';

} catch (Throwable $e) {

    error_log(
        'Error en AprenderCursoController: ' . $e->getMessage()
    );

    http_response_code(500);

        ErrorHandler::handle(
        $e,
        'Cargar cursos',
        true
    );

    exit('No se pudo cargar el contenido del curso.');

}