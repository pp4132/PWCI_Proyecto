<?php
require_once __DIR__ . '/../../config.php';

/*
 * Los datos llegan desde PerfilController.php.
 */

$usuario = $datos['usuario'] ?? [];

$nombre = $usuario['nombre'] ?? '';
$apellido = $usuario['apellido'] ?? '';
$correo = $usuario['correo'] ?? '';
$telefono = $usuario['telefono'] ?? '';
$rol = $usuario['rol'] ?? '';

$cursos = $datos["cursos"] ?? [];


$inicial = strtoupper(
    substr($nombre, 0, 1)
);

// =====================================================
// ESTADÍSTICAS
// =====================================================

$totalCursos = count($cursos);

$cursosCompletados = 0;

$totalProgreso = 0;

foreach ($cursos as $curso) {

    $progreso = (int) $curso['progreso'];

    $totalProgreso += $progreso;

    if ($curso['estado'] === 'Completado') {

        $cursosCompletados++;

    }

}

$progresoGeneral = $totalCursos > 0
    ? round($totalProgreso / $totalCursos)
    : 0;

$cursosEnProgreso = $totalCursos - $cursosCompletados;
?>

<!DOCTYPE html>

<html lang="es">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>
        Mis cursos | Academia
    </title>


    <!-- CSS GENERAL -->
    <link rel="stylesheet"
            href="<?= url('View/css/Style.css') ?>">

    <!-- CSS DEL TABLERO -->
    <link rel="stylesheet"
        href="<?= url('View/css/Tablero.css') ?>">


    <!-- CSS DE CURSOS -->
    <link rel="stylesheet"
        href="<?= url('View/css/Cursos.css') ?>">

</head>


<body class="dashboard-body">


<div class="dashboard">


    <!-- =====================================================
         SIDEBAR
    ====================================================== -->
    <?php require_once __DIR__ . "/../Compartidas/SideBar.php"; ?>



    <!-- =====================================================
         CONTENIDO PRINCIPAL
    ====================================================== -->

    <main class="dashboard-main">


        <!-- =================================================
             HEADER
        ================================================== -->

        <header class="dashboard-header">


            <button
                type="button"
                class="mobile-menu"
                id="mobileMenu"
            >
                ☰
            </button>


            <div class="dashboard-header__search">

                <span>
                    🔍
                </span>


                <input
                    type="search"
                    placeholder="Buscar cursos..."
                >

            </div>


            <div class="dashboard-header__actions">


                <button
                    type="button"
                    class="notification-button"
                    aria-label="Notificaciones"
                >

                    ♢

                    <span>
                        2
                    </span>

                </button>


                <div class="header-user">


                    <div class="header-user__avatar">

                        <?= htmlspecialchars($inicial) ?>

                    </div>


                    <div>

                        <strong>

                            <?= htmlspecialchars($nombre) ?>

                        </strong>


                        <span>

                            <?= htmlspecialchars($rol) ?>

                        </span>

                    </div>


                </div>


            </div>


        </header>



        <!-- =================================================
             CONTENIDO
        ================================================== -->

        <div class="dashboard-content cursos-page">


            <!-- =================================================
                 CABECERA
            ================================================== -->

            <section class="courses-heading">


                <div>

                    <span class="section-tag">
                        APRENDIZAJE
                    </span>


                    <h1>
                        Mis cursos
                    </h1>


                    <p>
                        Continúa aprendiendo y alcanza tus objetivos.
                    </p>

                </div>


                <a
                    href="../Public/Busqueda.php"
                    class="btn btn--primary"
                >

                    Explorar cursos

                </a>


            </section>



            <!-- =================================================
                 RESUMEN
            ================================================== -->

            <section class="courses-summary">


                <div class="summary-card">


                    <div class="summary-card__icon purple">
                        ▣
                    </div>


                    <div>

                        <span>
                            Cursos inscritos
                        </span>


                        <strong>
                            <?= $totalCursos ?>
                        </strong>

                    </div>


                </div>


                <div class="summary-card">


                    <div class="summary-card__icon blue">
                        ◔
                    </div>


                    <div>

                        <span>
                            En progreso
                        </span>


                        <strong>
                            <?= $cursosEnProgreso ?>
                        </strong>

                    </div>


                </div>


                <div class="summary-card">


                    <div class="summary-card__icon green">
                        ✓
                    </div>


                    <div>

                        <span>
                            Completados
                        </span>


                        <strong>
                            <?= $cursosCompletados ?>
                        </strong>

                    </div>


                </div>


                <div class="summary-card">


                    <div class="summary-card__icon orange">
                        %
                    </div>


                    <div>

                        <span>
                            Progreso general
                        </span>


                        <strong>
                            <?= $progresoGeneral ?>%
                        </strong>

                    </div>


                </div>


            </section>



            <!-- =================================================
                 FILTROS
            ================================================== -->

            <section class="courses-toolbar">


                <div class="courses-toolbar__title">

                    <h2>
                        Mis cursos
                    </h2>


                    <span>
                        <?= $totalCursos ?> cursos
                    </span>

                </div>


                <div class="courses-toolbar__actions">


                    <div class="course-search">

                        <span>
                            🔍
                        </span>


                        <input
                            type="search"
                            placeholder="Buscar en mis cursos..."
                        >

                    </div>


                    <select
                        class="course-filter"
                        aria-label="Filtrar cursos"
                    >

                        <option value="todos">
                            Todos
                        </option>

                        <option value="progreso">
                            En progreso
                        </option>

                        <option value="completados">
                            Completados
                        </option>

                    </select>


                </div>


            </section>



            <!-- =================================================
                 GRID DE CURSOS
            ================================================== -->

            <section class="courses-grid">


                <?php foreach ($cursos as $curso): ?>


                    <?php

                        $progreso =
                            (int) ($curso["progreso"] ?? 0);

                        $completado = $curso['estado'] === 'Completado';

                    ?>


                    <article class="course-card">


                        <!-- IMAGEN -->

                        <div
                            class="
                                course-card__image
                                <?= htmlspecialchars(
                                    $curso["color"] ?? "purple"
                                ) ?>
                            "
                        >


                            <span class="course-card__category">

                                <?= htmlspecialchars(
                                    $curso["categoria"]
                                ) ?>

                            </span>


                            <div class="course-card__image-icon">

                                <?php if ($completado): ?>

                                    ✓

                                <?php else: ?>

                                    ▶

                                <?php endif; ?>

                            </div>


                        </div>



                        <!-- CONTENIDO -->

                        <div class="course-card__content">


                            <div class="course-card__top">


                                <span
                                    class="
                                        course-status
                                        <?= $completado
                                            ? "completed"
                                            : "" ?>
                                    "
                                >

                                    <?php if ($completado): ?>

                                        ✓ Completado

                                    <?php else: ?>

                                        En progreso

                                    <?php endif; ?>

                                </span>

                                <span class="course-duration">
                                    Inscrito:
                                    <?= htmlspecialchars(
                                        date('d/m/Y', strtotime($curso['fecha_inscripcion']))
                                    ) ?>
                                </span>


                            </div>


                            <h3>

                                <?= htmlspecialchars(
                                    $curso["titulo"]
                                ) ?>

                            </h3>


                            <p class="course-instructor">

                                Instructor:

                                <strong>

                                    <?= htmlspecialchars(
                                        $curso["instructor"]
                                    ) ?>
                                </strong>
                            </p>

                            <!-- PROGRESO -->
                            <div class="course-card__progress">
                                <div
                                    class="
                                        course-progress__header
                                    "
                                >
                                    <span>
                                        Progreso
                                    </span>

                                    <strong>

                                        <?= $progreso ?>%

                                    </strong>
                                </div>

                                <div class="progress-bar">
                                    <span
                                        style="
                                            width:
                                            <?= $progreso ?>%;
                                        "
                                    ></span>
                                </div>

                                <small>
                                    <?= htmlspecialchars(
                                        $curso["completadas"] ?? 0
                                    ) ?>
                                    de
                                    <?= htmlspecialchars(
                                        $curso["lecciones"] ?? 0
                                    ) ?>
                                    lecciones completadas
                                </small>
                            </div>

                            <!-- ACCIÓN -->
                            <a href="<?= htmlspecialchars(url('Controller/AprenderCursoController.php?id=' . $curso['id']), ENT_QUOTES, 'UTF-8') ?>"
                                class="btn <?= $completado
                                    ? 'btn--outline'
                                    : 'btn--primary' ?> course-card__button">
                                <?= $completado
                                    ? 'Ver curso'
                                    : 'Continuar aprendiendo' ?>
                            </a>

                            <?php if (!$completado): ?>
                                <a href="../Controller/ChatCursoController.php?id=<?= urlencode($curso['id']) ?>"
                                    class="btn btn--secondary">
                                    Chat
                                </a>
                            <?php endif; ?>
                        </div>
                    </article>
                <?php endforeach; ?>
            </section>



            <!-- =================================================
                 SIN CURSOS
            ================================================== -->
            <?php if (!empty($cursos)): ?>
                <section class="courses-grid">

                    <?php foreach ($cursos as $curso): ?>

                        <!-- Aquí conservas tu tarjeta actual -->

                    <?php endforeach; ?>

                </section>
            <?php else: ?>
                <section class="courses-empty">

                    <div class="courses-empty__icon">
                        ▣
                    </div>

                    <h2>
                        Todavía no tienes cursos
                    </h2>

                    <p>
                        Explora nuestro catálogo y comienza tu aprendizaje.
                    </p>

                    <a
                        href="<?= htmlspecialchars(url('View/Public/Busqueda.php'), ENT_QUOTES, 'UTF-8') ?>"
                        class="btn btn--primary"
                    >
                        Explorar cursos
                    </a>
                </section>
            <?php endif; ?>
        </div>
    </main>
</div>

<script src="<?= url('View/js/Main.js') ?>"></script>
</body>

</html>
