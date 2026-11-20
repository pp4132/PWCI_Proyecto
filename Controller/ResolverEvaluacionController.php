<?php

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../Middleware/AuthMiddleware.php';
require_once __DIR__ . '/../Model/conexion.php';
require_once __DIR__ . '/../Model/ErrorHandler.php';

header('Content-Type: application/json; charset=utf-8');

// =====================================================
// 1. CONFIGURACIÓN
// =====================================================

const CALIFICACION_MINIMA = 70;

function responderResultado($success, $message, $data = [], $status = 200)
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

AuthMiddleware::requiereRol(['Estudiante']);

$idEstudiante = AuthMiddleware::obtenerUsuarioId();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    responderResultado(false, 'Método no permitido.', [], 405);
}

if (!$idEstudiante) {
    responderResultado(false, 'Estudiante no identificado.', [], 401);
}

// =====================================================
// 3. RECIBIR JSON
// =====================================================

$entrada = json_decode(
    file_get_contents('php://input'),
    true
);

if (!is_array($entrada)) {
    responderResultado(false, 'Solicitud no válida.', [], 400);
}

$idCurso = filter_var(
    $entrada['id_curso'] ?? null,
    FILTER_VALIDATE_INT
);

$idLeccion = filter_var(
    $entrada['id_leccion'] ?? null,
    FILTER_VALIDATE_INT
);

$respuestas = $entrada['respuestas'] ?? null;

if (
    !$idCurso ||
    !$idLeccion ||
    $idCurso <= 0 ||
    $idLeccion <= 0 ||
    !is_array($respuestas) ||
    empty($respuestas)
) {
    responderResultado(
        false,
        'Los datos de la evaluación son incorrectos.',
        [],
        400
    );
}

try {

    $database = new Database();
    $db = $database->conectar();

    $db->setAttribute(
        PDO::ATTR_ERRMODE,
        PDO::ERRMODE_EXCEPTION
    );

    // =================================================
    // 4. INICIAR TRANSACCIÓN
    // =================================================

    $db->beginTransaction();

    // =================================================
    // 5. VALIDAR INSCRIPCIÓN Y LECCIÓN
    // =================================================

    $sqlAcceso = "
        SELECT
            i.id_inscripcion

        FROM inscripciones i

        INNER JOIN cursos c
            ON c.id_curso = i.id_curso

        INNER JOIN lecciones l
            ON l.id_curso = c.id_curso

        INNER JOIN usuarios u
            ON u.id_usuario = i.id_estudiante

        WHERE i.id_estudiante = :estudiante
          AND i.id_curso = :curso
          AND l.id_leccion = :leccion
          AND i.estatus = 'Activa'
          AND c.estatus = 1
          AND u.estatus = 'Activo'

        LIMIT 1

        FOR UPDATE
    ";

    $stmtAcceso = $db->prepare($sqlAcceso);

    $stmtAcceso->execute([
        'estudiante' => $idEstudiante,
        'curso' => $idCurso,
        'leccion' => $idLeccion
    ]);

    $inscripcion = $stmtAcceso->fetch(PDO::FETCH_ASSOC);

    if (!$inscripcion) {

        $db->rollBack();

        responderResultado(
            false,
            'No tienes autorización para presentar esta evaluación.',
            [],
            403
        );

    }

    // =================================================
    // 6. OBTENER TODAS LAS PREGUNTAS
    // =================================================

    $sqlPreguntas = "
        SELECT id_pregunta

        FROM preguntas

        WHERE id_leccion = :leccion
    ";

    $stmtPreguntas = $db->prepare($sqlPreguntas);

    $stmtPreguntas->execute([
        'leccion' => $idLeccion
    ]);

    $preguntasDB = $stmtPreguntas->fetchAll(PDO::FETCH_COLUMN);

    $preguntasEsperadas = array_map(
        'intval',
        $preguntasDB
    );

    if (empty($preguntasEsperadas)) {

        $db->rollBack();

        responderResultado(
            false,
            'Esta lección no tiene preguntas configuradas.',
            [],
            400
        );

    }

    // =================================================
    // 7. VALIDAR QUE SE RESPONDIERON TODAS
    // =================================================

    $respuestasNormalizadas = [];

    foreach ($respuestas as $respuesta) {

        if (!is_array($respuesta)) {

            $db->rollBack();

            responderResultado(
                false,
                'Formato de respuesta incorrecto.',
                [],
                400
            );

        }

        $idPregunta = filter_var(
            $respuesta['id_pregunta'] ?? null,
            FILTER_VALIDATE_INT
        );

        $idRespuesta = filter_var(
            $respuesta['id_respuesta'] ?? null,
            FILTER_VALIDATE_INT
        );

        if (
            !$idPregunta ||
            !$idRespuesta ||
            $idPregunta <= 0 ||
            $idRespuesta <= 0 ||
            isset($respuestasNormalizadas[$idPregunta])
        ) {

            $db->rollBack();

            responderResultado(
                false,
                'Hay respuestas inválidas o preguntas duplicadas.',
                [],
                400
            );

        }

        $respuestasNormalizadas[$idPregunta] = $idRespuesta;

    }

    $preguntasRecibidas = array_map(
        'intval',
        array_keys($respuestasNormalizadas)
    );

    sort($preguntasEsperadas);
    sort($preguntasRecibidas);

    if ($preguntasEsperadas !== $preguntasRecibidas) {

        $db->rollBack();

        responderResultado(
            false,
            'Debes responder todas las preguntas de la evaluación.',
            [],
            400
        );

    }

    // =================================================
    // 8. COMPROBAR RESPUESTAS
    // =================================================

    $sqlComprobar = "
        SELECT
            es_correcta

        FROM respuestas

        WHERE id_respuesta = :respuesta
          AND id_pregunta = :pregunta

        LIMIT 1
    ";

    $stmtComprobar = $db->prepare($sqlComprobar);

    $resultados = [];

    $correctas = 0;

    foreach ($respuestasNormalizadas as $idPregunta => $idRespuesta) {

        $stmtComprobar->execute([
            'respuesta' => $idRespuesta,
            'pregunta' => $idPregunta
        ]);

        $respuestaDB = $stmtComprobar->fetch(PDO::FETCH_ASSOC);

        if (!$respuestaDB) {

            $db->rollBack();

            responderResultado(
                false,
                'Una de las respuestas no pertenece a su pregunta.',
                [],
                400
            );

        }

        $esCorrecta = (bool) $respuestaDB['es_correcta'];

        if ($esCorrecta) {
            $correctas++;
        }

        $resultados[] = [
            'id_pregunta' => (int) $idPregunta,
            'id_respuesta' => (int) $idRespuesta,
            'correcta' => $esCorrecta
        ];

    }

    // =================================================
    // 9. CALCULAR CALIFICACIÓN
    // =================================================

    $totalPreguntas = count($preguntasEsperadas);

    $calificacion = round(
        ($correctas / $totalPreguntas) * 100,
        2
    );

    $aprobado = $calificacion >= CALIFICACION_MINIMA;

    // =================================================
    // 10. REGISTRAR INTENTO
    // =================================================

    $sqlIntento = "
        INSERT INTO evaluacion_intentos (
            id_estudiante,
            id_leccion,
            total_preguntas,
            respuestas_correctas,
            calificacion,
            aprobado
        )

        VALUES (
            :estudiante,
            :leccion,
            :total,
            :correctas,
            :calificacion,
            :aprobado
        )
    ";

    $stmtIntento = $db->prepare($sqlIntento);

    $stmtIntento->execute([
        'estudiante' => $idEstudiante,
        'leccion' => $idLeccion,
        'total' => $totalPreguntas,
        'correctas' => $correctas,
        'calificacion' => $calificacion,
        'aprobado' => (int) $aprobado
    ]);

    $idIntento = (int) $db->lastInsertId();

    // =================================================
    // 11. GUARDAR RESPUESTAS DEL INTENTO
    // =================================================

    $sqlGuardar = "
        INSERT INTO respuestas_estudiante (
            id_intento,
            id_estudiante,
            id_pregunta,
            id_respuesta,
            correcta
        )

        VALUES (
            :intento,
            :estudiante,
            :pregunta,
            :respuesta,
            :correcta
        )
    ";

    $stmtGuardar = $db->prepare($sqlGuardar);

    foreach ($resultados as $resultado) {

        $stmtGuardar->execute([
            'intento' => $idIntento,
            'estudiante' => $idEstudiante,
            'pregunta' => $resultado['id_pregunta'],
            'respuesta' => $resultado['id_respuesta'],
            'correcta' => (int) $resultado['correcta']
        ]);

    }

    // =================================================
    // 12. COMPLETAR LECCIÓN SI APROBÓ
    // =================================================

    $progresoCurso = null;
    $cursoCompletado = false;

    if ($aprobado) {

        $sqlCompletar = "
            INSERT INTO progreso_leccion (
                id_estudiante,
                id_leccion,
                completada,
                fecha_completada
            )

            VALUES (
                :estudiante,
                :leccion,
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

        $stmtCompletar = $db->prepare($sqlCompletar);

        $stmtCompletar->execute([
            'estudiante' => $idEstudiante,
            'leccion' => $idLeccion
        ]);

        // =============================================
        // 13. RECALCULAR PROGRESO DEL CURSO
        // =============================================

        $sqlEstadisticas = "
            SELECT
                COUNT(l.id_leccion) AS total,

                SUM(
                    CASE
                        WHEN COALESCE(pl.completada, 0) = 1
                        THEN 1
                        ELSE 0
                    END
                ) AS completadas

            FROM lecciones l

            LEFT JOIN progreso_leccion pl
                ON pl.id_leccion = l.id_leccion
                AND pl.id_estudiante = :estudiante

            WHERE l.id_curso = :curso
        ";

        $stmtEstadisticas = $db->prepare($sqlEstadisticas);

        $stmtEstadisticas->execute([
            'estudiante' => $idEstudiante,
            'curso' => $idCurso
        ]);

        $estadisticas = $stmtEstadisticas->fetch(PDO::FETCH_ASSOC);

        $totalLecciones = (int) $estadisticas['total'];

        $leccionesCompletadas = (int) $estadisticas['completadas'];

        $progresoCurso = $totalLecciones > 0
            ? round(
                ($leccionesCompletadas / $totalLecciones) * 100,
                2
            )
            : 0;

        $cursoCompletado = (
            $totalLecciones > 0 &&
            $leccionesCompletadas >= $totalLecciones
        );

        // =============================================
        // 14. ACTUALIZAR INSCRIPCIÓN
        // =============================================

        $sqlActualizar = "
            UPDATE inscripciones

            SET
                progreso = :progreso,

                estatus = :estatus,

                fecha_terminacion = CASE
                    WHEN :terminado = 1
                    THEN COALESCE(fecha_terminacion, NOW())
                    ELSE NULL
                END

            WHERE id_inscripcion = :inscripcion
        ";

        $stmtActualizar = $db->prepare($sqlActualizar);

        $stmtActualizar->execute([
            'progreso' => $progresoCurso,
            'estatus' => $cursoCompletado ? 'Terminada' : 'Activa',
            'terminado' => (int) $cursoCompletado,
            'inscripcion' => $inscripcion['id_inscripcion']
        ]);

    }

    // =================================================
    // 15. CONFIRMAR TRANSACCIÓN
    // =================================================

    $db->commit();

    // =================================================
    // 16. RESPUESTA
    // =================================================

    responderResultado(
        true,

        $aprobado
            ? '¡Felicidades! Has aprobado la evaluación.'
            : 'No has alcanzado la calificación mínima. Puedes intentarlo nuevamente.',

        [
            'id_intento' => $idIntento,
            'total_preguntas' => $totalPreguntas,
            'respuestas_correctas' => $correctas,
            'calificacion' => $calificacion,
            'calificacion_minima' => CALIFICACION_MINIMA,
            'aprobado' => $aprobado,
            'resultados' => $resultados,
            'progreso_curso' => $progresoCurso,
            'curso_completado' => $cursoCompletado
        ]
    );


} catch (Throwable $e) {

    if (isset($db) && $db->inTransaction()) {
        $db->rollBack();
    }

    // Registrar el error antes de mostrar la respuesta
    error_log(
        "ERROR EN RESOLVER EVALUACIÓN: " .
        $e->getMessage() .
        " | Archivo: " . $e->getFile() .
        " | Línea: " . $e->getLine() .
        " | Traza: " . $e->getTraceAsString()
    );

    ErrorHandler::handle(
        $e,
        'Resolver evaluación',
        true
    );
}

