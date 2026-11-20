
<?php

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../Middleware/AuthMiddleware.php';
require_once __DIR__ . '/../Model/conexion.php';

// =====================================================
// 1. RESPUESTA JSON
// =====================================================

header('Content-Type: application/json; charset=utf-8');

function responderJSON($success, $message, $data = [], $status = 200)
{
    http_response_code($status);

    echo json_encode([
        'success' => $success,
        'message' => $message,
        'data' => $data
    ], JSON_UNESCAPED_UNICODE);

    exit;
}

// =====================================================
// 2. VALIDAR ACCESO
// =====================================================

AuthMiddleware::requiereRol([
    'Estudiante'
]);

$idEstudiante = AuthMiddleware::obtenerUsuarioId();

$rolSesion = AuthMiddleware::obtenerRol();

if (!$idEstudiante || $rolSesion !== 'Estudiante') {

    responderJSON(
        false,
        'No se pudo identificar al estudiante.',
        [],
        401
    );

}

// =====================================================
// 3. VALIDAR MÉTODO HTTP
// =====================================================

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {

    responderJSON(
        false,
        'Método no permitido.',
        [],
        405
    );

}

// =====================================================
// 4. RECIBIR DATOS
// =====================================================

$idCurso = filter_input(
    INPUT_POST,
    'id_curso',
    FILTER_VALIDATE_INT
);

$idLeccion = filter_input(
    INPUT_POST,
    'id_leccion',
    FILTER_VALIDATE_INT
);

if (
    !$idCurso ||
    !$idLeccion ||
    $idCurso <= 0 ||
    $idLeccion <= 0
) {

    responderJSON(
        false,
        'Los datos del curso o de la lección no son válidos.',
        [],
        400
    );

}

// =====================================================
// 5. CONECTAR A LA BASE DE DATOS
// =====================================================

try {

    $database = new Database();

    $db = $database->conectar();

    $db->setAttribute(
        PDO::ATTR_ERRMODE,
        PDO::ERRMODE_EXCEPTION
    );

    // =================================================
    // 6. INICIAR TRANSACCIÓN
    // =================================================

    $db->beginTransaction();

    // =================================================
    // 7. VALIDAR INSCRIPCIÓN
    // =================================================

    $sqlInscripcion = "

        SELECT

            id_inscripcion,
            estatus,
            progreso

        FROM inscripciones

        WHERE id_estudiante = :id_estudiante

        AND id_curso = :id_curso

        LIMIT 1

        FOR UPDATE

    ";

    $stmtInscripcion = $db->prepare($sqlInscripcion);

    $stmtInscripcion->execute([

        'id_estudiante' => $idEstudiante,

        'id_curso' => $idCurso

    ]);

    $inscripcion = $stmtInscripcion->fetch(PDO::FETCH_ASSOC);

    if (!$inscripcion) {

        $db->rollBack();

        responderJSON(
            false,
            'No estás inscrito en este curso.',
            [],
            403
        );

    }

    if ($inscripcion['estatus'] !== 'Activa') {

        $db->rollBack();

        responderJSON(
            false,
            'Este curso ya está terminado o no está disponible.',
            [],
            403
        );

    }

    // =================================================
    // 8. VALIDAR LECCIÓN
    // =================================================

    $sqlLeccion = "

        SELECT

            l.id_leccion,

            l.id_curso,

            c.id_instructor

        FROM lecciones l

        INNER JOIN cursos c
            ON c.id_curso = l.id_curso

        WHERE l.id_leccion = :id_leccion

        AND l.id_curso = :id_curso

        LIMIT 1

    ";

    $stmtLeccion = $db->prepare($sqlLeccion);

    $stmtLeccion->execute([

        'id_leccion' => $idLeccion,

        'id_curso' => $idCurso

    ]);

    $leccion = $stmtLeccion->fetch(PDO::FETCH_ASSOC);

    if (!$leccion) {

        $db->rollBack();

        responderJSON(
            false,
            'La lección no pertenece a este curso.',
            [],
            404
        );

    }

    // =================================================
    // 9. VERIFICAR SI EL CURSO YA ESTÁ TERMINADO
    // =================================================

    if ($inscripcion['estatus'] === 'Terminada') {

        $sqlCertificadoExistente = "

            SELECT id_certificado

            FROM certificados

            WHERE id_estudiante = :id_estudiante

            AND id_curso = :id_curso

            LIMIT 1

        ";

        $stmtCertificado = $db->prepare(
            $sqlCertificadoExistente
        );

        $stmtCertificado->execute([

            'id_estudiante' => $idEstudiante,

            'id_curso' => $idCurso

        ]);

        $certificadoExistente = $stmtCertificado->fetch(
            PDO::FETCH_ASSOC
        );

        $db->commit();

        responderJSON(

            true,

            'Este curso ya está completado.',

            [

                'id_curso' => (int) $idCurso,

                'id_leccion' => (int) $idLeccion,

                'progreso' => 100,

                'curso_completado' => true,

                'id_certificado' => $certificadoExistente
                    ? (int) $certificadoExistente['id_certificado']
                    : null,

                'certificado_generado' => (bool) $certificadoExistente

            ]

        );

    }

    // =====================================================
    // VALIDAR QUE LA EVALUACIÓN ESTÉ APROBADA
    // =====================================================

    $sqlEvaluacion = "

        SELECT id_intento

        FROM evaluacion_intentos

        WHERE id_estudiante = :estudiante

        AND id_leccion = :leccion

        AND aprobado = 1

        ORDER BY id_intento DESC

        LIMIT 1

    ";

    $stmtEvaluacion = $db->prepare($sqlEvaluacion);

    $stmtEvaluacion->execute([

        'estudiante' => $idEstudiante,

        'leccion' => $idLeccion

    ]);

    $evaluacionAprobada = $stmtEvaluacion->fetch(
        PDO::FETCH_ASSOC
    );

    if (!$evaluacionAprobada) {

        $db->rollBack();

        responderJSON(
            false,
            'Debes aprobar la evaluación antes de completar esta lección.',
            [],
            403
        );

    }

    // =================================================
    // 10. REGISTRAR LECCIÓN COMPLETADA
    // =================================================

    $sqlProgreso = "

        INSERT INTO progreso_leccion (

            id_estudiante,

            id_leccion,

            completada,

            fecha_completada

        )

        VALUES (

            :id_estudiante,

            :id_leccion,

            1,

            NOW()

        )

        ON DUPLICATE KEY UPDATE

            completada = 1,

            fecha_completada = COALESCE(
                fecha_completada,
                NOW()
            )

    ";

    $stmtProgreso = $db->prepare($sqlProgreso);

    $stmtProgreso->execute([

        'id_estudiante' => $idEstudiante,

        'id_leccion' => $idLeccion

    ]);

    // =================================================
    // 11. CALCULAR ESTADÍSTICAS
    // =================================================

    $sqlEstadisticas = "

        SELECT

            COUNT(l.id_leccion) AS total_lecciones,

            COALESCE(

                SUM(

                    CASE

                        WHEN pl.completada = 1 THEN 1

                        ELSE 0

                    END

                ),

                0

            ) AS lecciones_completadas

        FROM lecciones l

        LEFT JOIN progreso_leccion pl

            ON pl.id_leccion = l.id_leccion

            AND pl.id_estudiante = :id_estudiante

        WHERE l.id_curso = :id_curso

    ";

    $stmtEstadisticas = $db->prepare($sqlEstadisticas);

    $stmtEstadisticas->execute([

        'id_estudiante' => $idEstudiante,

        'id_curso' => $idCurso

    ]);

    $estadisticas = $stmtEstadisticas->fetch(PDO::FETCH_ASSOC);

    $totalLecciones = (int) $estadisticas['total_lecciones'];

    $leccionesCompletadas = (int) $estadisticas['lecciones_completadas'];

    if ($totalLecciones === 0) {

        $db->rollBack();

        responderJSON(
            false,
            'El curso todavía no tiene lecciones.',
            [],
            400
        );

    }

    // =================================================
    // 12. CALCULAR PORCENTAJE
    // =================================================

    $porcentaje = round(

        ($leccionesCompletadas / $totalLecciones) * 100,

        2

    );

    $cursoCompletado = (

        $leccionesCompletadas >= $totalLecciones

    );

    // =================================================
    // 13. ACTUALIZAR INSCRIPCIÓN
    // =================================================

    if ($cursoCompletado) {

        $sqlActualizar = "

            UPDATE inscripciones

            SET

                progreso = 100,

                estatus = 'Terminada',

                fecha_terminacion = COALESCE(
                    fecha_terminacion,
                    NOW()
                )

            WHERE id_inscripcion = :id_inscripcion

        ";

    } else {

        $sqlActualizar = "

            UPDATE inscripciones

            SET progreso = :progreso

            WHERE id_inscripcion = :id_inscripcion

        ";

    }

    $stmtActualizar = $db->prepare($sqlActualizar);

    if ($cursoCompletado) {

        $stmtActualizar->execute([

            'id_inscripcion' => $inscripcion['id_inscripcion']

        ]);

    } else {

        $stmtActualizar->execute([

            'progreso' => $porcentaje,

            'id_inscripcion' => $inscripcion['id_inscripcion']

        ]);

    }

    // =================================================
    // 14. GENERAR CERTIFICADO AUTOMÁTICAMENTE
    // =================================================

    $idCertificado = null;

    $certificadoGenerado = false;

    if ($cursoCompletado) {

        // ---------------------------------------------
        // VERIFICAR CERTIFICADO EXISTENTE
        // ---------------------------------------------

        $sqlBuscarCertificado = "

            SELECT id_certificado

            FROM certificados

            WHERE id_estudiante = :id_estudiante

            AND id_curso = :id_curso

            LIMIT 1

            FOR UPDATE

        ";

        $stmtBuscarCertificado = $db->prepare(
            $sqlBuscarCertificado
        );

        $stmtBuscarCertificado->execute([

            'id_estudiante' => $idEstudiante,

            'id_curso' => $idCurso

        ]);

        $certificadoExistente = $stmtBuscarCertificado->fetch(
            PDO::FETCH_ASSOC
        );

        if ($certificadoExistente) {

            $idCertificado = (int) $certificadoExistente['id_certificado'];

        } else {

            // -----------------------------------------
            // INSERTAR CERTIFICADO
            // -----------------------------------------

            $sqlCrearCertificado = "

                INSERT INTO certificados (

                    id_estudiante,

                    id_curso,

                    id_instructor,

                    fecha_terminacion

                )

                VALUES (

                    :id_estudiante,

                    :id_curso,

                    :id_instructor,

                    CURDATE()

                )

            ";

            $stmtCrearCertificado = $db->prepare(
                $sqlCrearCertificado
            );

            $stmtCrearCertificado->execute([

                'id_estudiante' => $idEstudiante,

                'id_curso' => $idCurso,

                'id_instructor' => $leccion['id_instructor']

            ]);

            $idCertificado = (int) $db->lastInsertId();

            $certificadoGenerado = true;

        }

    }

    // =================================================
    // 15. CONFIRMAR TRANSACCIÓN
    // =================================================

    $db->commit();

    // =================================================
    // 16. RESPUESTA JSON
    // =================================================

    if ($cursoCompletado) {

        $mensaje = $certificadoGenerado

            ? '¡Felicidades! Has completado el curso y tu certificado ha sido generado.'

            : '¡Felicidades! Tu curso está completado. Tu certificado ya estaba registrado.';

    } else {

        $mensaje = 'La lección se completó correctamente.';

    }

    responderJSON(

        true,

        $mensaje,

        [

            'id_curso' => (int) $idCurso,

            'id_leccion' => (int) $idLeccion,

            'total_lecciones' => $totalLecciones,

            'lecciones_completadas' => $leccionesCompletadas,

            'progreso' => $porcentaje,

            'curso_completado' => $cursoCompletado,

            'id_certificado' => $idCertificado,

            'certificado_generado' => $certificadoGenerado

        ]

    );

} catch (Throwable $e) {

    // =================================================
    // 17. MANEJO DE ERRORES
    // =================================================

    if (

        isset($db) &&

        $db->inTransaction()

    ) {

        $db->rollBack();

    }

    error_log(

        'Error en ProgresoLeccionController: ' .

        $e->getMessage()

    );

    responderJSON(

        false,

        'No se pudo guardar el progreso de la lección.',

        [],

        500

    );

}
