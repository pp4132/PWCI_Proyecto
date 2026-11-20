
<?php

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../Middleware/AuthMiddleware.php';
require_once __DIR__ . '/../Model/conexion.php';

header('Content-Type: application/json; charset=utf-8');

function responderEvaluacion($success, $message, $data = [], $status = 200)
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
// 1. VALIDAR ACCESO
// =====================================================

AuthMiddleware::requiereRol(['Estudiante']);

$idEstudiante = AuthMiddleware::obtenerUsuarioId();

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    responderEvaluacion(false, 'Método no permitido.', [], 405);
}

// =====================================================
// 2. VALIDAR IDENTIFICADORES
// =====================================================

$idCurso = filter_input(INPUT_GET, 'id_curso', FILTER_VALIDATE_INT);
$idLeccion = filter_input(INPUT_GET, 'id_leccion', FILTER_VALIDATE_INT);

if (!$idCurso || !$idLeccion || $idCurso <= 0 || $idLeccion <= 0) {
    responderEvaluacion(false, 'Identificadores no válidos.', [], 400);
}

try {

    $database = new Database();
    $db = $database->conectar();

    // =================================================
    // 3. VALIDAR INSCRIPCIÓN ACTIVA
    // =================================================

    $sqlAcceso = "
        SELECT i.id_inscripcion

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
    ";

    $stmt = $db->prepare($sqlAcceso);

    $stmt->execute([
        'estudiante' => $idEstudiante,
        'curso' => $idCurso,
        'leccion' => $idLeccion
    ]);

    if (!$stmt->fetch(PDO::FETCH_ASSOC)) {
        responderEvaluacion(
            false,
            'No tienes acceso a esta evaluación.',
            [],
            403
        );
    }

    // =================================================
    // 4. OBTENER PREGUNTAS
    // =================================================

    $sqlPreguntas = "
        SELECT
            id_pregunta,
            pregunta

        FROM preguntas

        WHERE id_leccion = :leccion

        ORDER BY id_pregunta ASC
    ";

    $stmtPreguntas = $db->prepare($sqlPreguntas);

    $stmtPreguntas->execute([
        'leccion' => $idLeccion
    ]);

    $preguntasDB = $stmtPreguntas->fetchAll(PDO::FETCH_ASSOC);

    if (empty($preguntasDB)) {
        responderEvaluacion(
            false,
            'Esta lección todavía no tiene preguntas.',
            [],
            404
        );
    }

    // =================================================
    // 5. OBTENER RESPUESTAS SIN MOSTRAR LAS CORRECTAS
    // =================================================

    $sqlRespuestas = "
        SELECT
            id_respuesta,
            id_pregunta,
            respuesta

        FROM respuestas

        WHERE id_pregunta = :pregunta

        ORDER BY id_respuesta ASC
    ";

    $stmtRespuestas = $db->prepare($sqlRespuestas);

    $preguntas = [];

    foreach ($preguntasDB as $pregunta) {

        $idPregunta = (int) $pregunta['id_pregunta'];

        $stmtRespuestas->execute([
            'pregunta' => $idPregunta
        ]);

        $respuestasDB = $stmtRespuestas->fetchAll(PDO::FETCH_ASSOC);

        if (count($respuestasDB) < 2) {
            responderEvaluacion(
                false,
                'Una pregunta no tiene suficientes opciones.',
                [],
                422
            );
        }

        $opciones = [];

        foreach ($respuestasDB as $respuesta) {

            $opciones[] = [
                'id' => (int) $respuesta['id_respuesta'],
                'texto' => $respuesta['respuesta']
            ];

        }

        $preguntas[] = [
            'id' => $idPregunta,
            'pregunta' => $pregunta['pregunta'],
            'respuestas' => $opciones
        ];

    }

    // =================================================
    // 6. ENVIAR EVALUACIÓN
    // =================================================

    responderEvaluacion(
        true,
        'Evaluación obtenida correctamente.',
        [
            'id_curso' => (int) $idCurso,
            'id_leccion' => (int) $idLeccion,
            'total_preguntas' => count($preguntas),
            'preguntas' => $preguntas
        ]
    );

} catch (Throwable $e) {

    error_log(
        'Error EvaluacionLeccionController: ' . $e->getMessage()
    );

    responderEvaluacion(
        false,
        'No se pudo cargar la evaluación.',
        [],
        500
    );

}
