<?php

require_once __DIR__ . '/../../config.php';

// =====================================================
// 1. RECIBIR DATOS DEL CONTROLADOR
// =====================================================

$usuario = $datos['usuario'] ?? [];
$curso = $datos['curso'] ?? [];
$modulos = $datos['modulos'] ?? [];
$progreso = $datos['progreso'] ?? [];

$nombre = $usuario['nombre'] ?? '';

$tituloCurso = $curso['titulo'] ?? 'Curso';
$descripcionCurso = $curso['descripcion'] ?? '';
$instructor = $curso['instructor'] ?? '';
$categoria = $curso['categoria'] ?? '';
$nivel = $curso['nivel'] ?? 'Principiante';

$porcentaje = (int) ($progreso['porcentaje'] ?? 0);
$totalLecciones = (int) ($progreso['total_lecciones'] ?? 0);
$completadas = (int) ($progreso['completadas'] ?? 0);


// =====================================================
// 2. PREPARAR DATOS PARA JAVASCRIPT
// =====================================================

$datosJS = [

    'curso' => [

        'id' => (int) ($curso['id'] ?? 0),

        'titulo' => $tituloCurso,

        'descripcion' => $descripcionCurso,

        'instructor' => $instructor,

        'categoria' => $categoria,

        'nivel' => $nivel

    ],

    'modulos' => $modulos,

    'progreso' => [

        'total' => $totalLecciones,

        'completadas' => $completadas,

        'porcentaje' => $porcentaje

    ],

    // Controlador que guarda el progreso.
    'progresoUrl' => url(
        'Controller/ProgresoLeccionController.php'
    ),

    // Controlador que obtiene las preguntas.
    'evaluacionUrl' => url(
        'Controller/EvaluacionLeccionController.php'
    ),

    // Controlador que califica las respuestas.
    'resolverEvaluacionUrl' => url(
        'Controller/ResolverEvaluacionController.php'
    )

];

// =====================================================
// 3. CONVERTIR DATOS A JSON
// =====================================================

$jsonCurso = json_encode(

    $datosJS,

    JSON_HEX_TAG |
    JSON_HEX_APOS |
    JSON_HEX_QUOT |
    JSON_HEX_AMP |
    JSON_UNESCAPED_UNICODE |
    JSON_THROW_ON_ERROR

);


?>

<!DOCTYPE html>
<html lang="es">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>
        <?= htmlspecialchars($tituloCurso, ENT_QUOTES, 'UTF-8') ?>
        | MiAcademia
    </title>

    <link
        rel="stylesheet"
        href="<?= url('View/css/Style.css') ?>"
    >

    <link
        rel="stylesheet"
        href="<?= url('View/css/Cursoin.css') ?>"
    >

    <script>
        window.CURSO_DATA = <?= $jsonCurso ?>;
        
    </script>

    <script
        src="<?= url('View/js/curso.js') ?>"
        defer
    ></script>

</head>

<body class="learning-page">

    <?php require __DIR__ . '/../Compartidas/Header.php'; ?>

    <main class="learning-layout">

        <!-- =========================================
             ENCABEZADO DEL CURSO
        ========================================== -->

        <section class="learning-heading">

            <div class="learning-heading__breadcrumb">

                <a href="<?= url('Controller/CursosController.php') ?>">
                    Mis cursos
                </a>

                <span>/</span>

                <span>
                    <?= htmlspecialchars($categoria, ENT_QUOTES, 'UTF-8') ?>
                </span>

            </div>

            <h1>
                <?= htmlspecialchars($tituloCurso, ENT_QUOTES, 'UTF-8') ?>
            </h1>

            <p>
                <?= htmlspecialchars($descripcionCurso, ENT_QUOTES, 'UTF-8') ?>
            </p>

            <div class="learning-heading__meta">

                <span>
                    Instructor:
                    <strong>
                        <?= htmlspecialchars($instructor, ENT_QUOTES, 'UTF-8') ?>
                    </strong>
                </span>

                <span>
                    <?= htmlspecialchars($nivel, ENT_QUOTES, 'UTF-8') ?>
                </span>

            </div>

        </section>

        <!-- =========================================
             CUERPO PRINCIPAL
        ========================================== -->

        <div class="learning-grid">

            <!-- =====================================
                 SIDEBAR
            ====================================== -->

            <aside
                class="course-sidebar"
                aria-label="Índice del curso"
            >

                <!-- PROGRESO -->

                <div class="progress-card">

                    <div class="progress-card__header">

                        <h2>Tu progreso</h2>

                        <span id="progress-percent">
                            <?= $porcentaje ?> %
                        </span>

                    </div>

                    <div
                        class="progress-track"
                        id="progress-track"
                        role="progressbar"
                        aria-label="Progreso del curso"
                        aria-valuemin="0"
                        aria-valuemax="100"
                        aria-valuenow="<?= $porcentaje ?>"
                    >

                        <div
                            class="progress-track__fill"
                            id="progress-fill"
                            style="width: <?= $porcentaje ?>%"
                        ></div>

                    </div>

                    <p id="progress-detail">

                        <?= $completadas ?>
                        de
                        <?= $totalLecciones ?>
                        lecciones completadas

                    </p>

                </div>

                <!-- TEMARIO -->

                <div class="curriculum-card">

                    <div class="curriculum-card__header">

                        <h2>Contenido del curso</h2>

                        <span id="lesson-total">
                            <?= $totalLecciones ?> lecciones
                        </span>

                    </div>

                    <div
                        id="course-index"
                        class="course-index"
                    >

                        <p>Cargando contenido...</p>

                    </div>

                </div>

            </aside>

            <!-- =====================================
                 ÁREA DE APRENDIZAJE
            ====================================== -->

            <section class="learning-content">

                <div id="section-view">

                    <!-- INFORMACIÓN DE LECCIÓN -->

                    <div class="content-heading">

                        <div>

                            <span
                                class="content-eyebrow"
                                id="section-number"
                            >
                                LECCIÓN 1
                            </span>

                            <h2 id="section-title">
                                Selecciona una lección
                            </h2>

                            <p id="section-description">
                                Selecciona una lección del temario para comenzar.
                            </p>

                        </div>

                        <span
                            class="content-counter"
                            id="material-counter"
                        >
                            Material 0 de 0
                        </span>

                    </div>

                    <!-- MATERIAL MULTIMEDIA -->

                    <div
                        id="material-view"
                        class="material-view"
                    >

                        <div class="material-placeholder">
                            Selecciona una lección para visualizar su contenido.
                        </div>

                    </div>

                    <!-- NAVEGACIÓN -->

                    <div class="material-navigation">

                        <button
                            type="button"
                            class="btn btn--outline"
                            id="previous-material"
                            disabled
                        >
                            ← Anterior
                        </button>

                        <button
                            type="button"
                            class="btn btn--primary"
                            id="next-material"
                            disabled
                        >
                            Siguiente material →
                        </button>

                    </div>

                    <!-- FINALIZAR LECCIÓN -->

                    <section class="section-finish">

                        <div class="section-finish__info">

                            <div class="section-finish__icon">
                                ✓
                            </div>

                            <div>

                                <h3>¿Has terminado de estudiar?</h3>

                                <p>
                                    Revisa todos los materiales y presenta la evaluación
                                    obligatoria para completar esta lección.
                                </p>

                                <span id="materials-status">
                                    0 de 0 materiales revisados
                                </span>

                            </div>

                        </div>

                        <div class="section-finish__footer">

                            <div class="section-finish__requirements">

                                <span>Estado de la lección</span>

                                <strong id="lesson-status">
                                    Pendiente
                                </strong>

                            </div>

                            <button
                                type="button"
                                class="btn btn--primary btn--large"
                                id="finish-section"
                                disabled
                            >
                                Presentar evaluación
                            </button>

                        </div>

                    </section>

                </div>

                <!-- =================================
                     EVALUACIÓN
                ================================== -->
                <section id="quiz-view" hidden>

                    <div class="evaluation-heading">

                        <span class="content-eyebrow">
                            EVALUACIÓN
                        </span>

                        <h2>Evaluación de la lección</h2>

                        <p>
                            Responde todas las preguntas para aprobar esta lección.
                            Puedes intentarlo tantas veces como necesites.
                        </p>

                    </div>

                    <form id="quiz-form">

                        <div id="quiz-questions">

                            <p>Cargando evaluación...</p>

                        </div>

                        <div
                            id="evaluation-result"
                            role="status"
                            aria-live="polite"
                            hidden
                        ></div>

                        <button
                            type="submit"
                            id="submit-evaluation"
                            class="btn btn--primary"
                        >
                            Enviar evaluación
                        </button>

                        <button
                            type="button"
                            id="retry-evaluation"
                            class="btn btn--outline"
                            hidden
                        >
                            Volver a intentarlo
                        </button>

                    </form>

                    <button
                        type="button"
                        id="back-to-material"
                        class="btn btn--outline"
                    >
                        Volver a la lección
                    </button>

                    <a
                        href="<?= htmlspecialchars(url('Controller/TableroController.php'), ENT_QUOTES, 'UTF-8') ?>"
                        class="btn btn--primary"
                    >
                        Volver al tablero
                    </a>

                </section>


            </section>
        </div>

    </main>

    <?php require __DIR__ . '/../Compartidas/Footer.php'; ?>

    <script src="<?= url('View/js/evaluacion.js') ?>"></script>

</body>
</html>
