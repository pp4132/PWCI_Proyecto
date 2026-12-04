<?php

require_once __DIR__ . "/../../Middleware/AuthMiddleware.php";

AuthMiddleware::requiereRol([
    "Administrador",
    "Instructor",
    "Estudiante"
]);

$usuario = $datos["usuario"] ?? [];
$estadisticas = $datos["estadisticas"] ?? [];
$cursos = $datos["cursos"] ?? [];
$actividad = $datos["actividad"] ?? [];

$todosLosCursos = $datos["todosLosCursos"] ?? [];
$mensajeCategoria = $datos["mensajeCategoria"] ?? "";
$tipoMensajeCategoria = $datos["tipoMensajeCategoria"] ?? "";

$nombre = $usuario["nombre"] ?? "Usuario";
$apellido = $usuario["apellido"] ?? "";
$rol = $usuario["rol"] ?? "Usuario";

$inicial = mb_strtoupper(
    mb_substr($nombre, 0, 1, "UTF-8"),
    "UTF-8"
);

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
        Tablero | Academia
    </title>


    <!-- CSS GENERAL -->

    <link
        rel="stylesheet"
        href="../View/css/Style.css"
    >


    <!-- CSS DEL TABLERO -->

    <link
        rel="stylesheet"
        href="../View/css/Tablero.css"
    >

</head>


<body class="dashboard-body">


<div class="dashboard">


    <!-- =====================================================
         SIDEBAR
    ====================================================== -->
    <?php require_once __DIR__ . "/SideBar.php"; ?>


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
            <!-- BUSCADOR -->
            <div class="dashboard-header__search">
                <span>
                    🔍
                </span>
                <input
                    type="search"
                    placeholder="Buscar cursos..."
                >
            </div>
            <!-- ACCIONES -->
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

                <!-- USUARIO -->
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
        <div class="dashboard-content">
            <!-- =================================================
                 BIENVENIDA
            ================================================== -->
            <section class="dashboard-welcome">
                <div>
                    <span class="section-tag">
                        MI ESPACIO
                    </span>
                    <h1>
                        Buenos días,
                        <span>
                            <?= htmlspecialchars($nombre) ?>
                        </span>.
                    </h1>
                    <p>
                        Aquí tienes un resumen de tu actividad.
                    </p>
                </div>
                <?php if ($rol === "Estudiante"): ?>
                    <a
                        href="../Public/Busqueda.php"
                        class="btn btn--primary"
                    >
                        Explorar cursos
                    </a>
                <?php elseif ($rol === "Instructor"): ?>
                    <a
                        href="../Instructor/CreacionCurso.php"
                        class="btn btn--primary"
                    >
                        Crear curso
                    </a>
                <?php elseif ($rol === "Administrador"): ?>
                    <a
                        href="../Admin/ConsultaReportes.php"
                        class="btn btn--primary"
                    >
                        Consultar reportes
                    </a>
                <?php endif; ?>
            </section>

            <!-- =================================================
                 ESTADÍSTICAS
            ================================================== -->

            <section class="dashboard-stats">


                <?php foreach ($estadisticas as $estadistica): ?>


                    <div class="stat-card">


                        <div
                            class="
                                stat-card__icon
                                <?= htmlspecialchars(
                                    $estadistica["color"] ?? "purple"
                                ) ?>
                            "
                        >

                            <?= htmlspecialchars(
                                $estadistica["icono"] ?? "•"
                            ) ?>

                        </div>


                        <div>

                            <span>

                                <?= htmlspecialchars(
                                    $estadistica["nombre"]
                                ) ?>

                            </span>


                            <strong>

                                <?= htmlspecialchars(
                                    $estadistica["valor"]
                                ) ?>

                            </strong>

                        </div>


                    </div>


                <?php endforeach; ?>


            </section>



            <!-- =================================================
                 CONTENIDO SEGÚN EL ROL
            ================================================== -->

            <?php if ($rol === "Estudiante"): ?>
                <section class="dashboard-section">
                    <div class="dashboard-section__header">
                        <div>
                            <h2>
                                Continúa aprendiendo
                            </h2>

                            <p>
                                Retoma tus cursos donde los dejaste.
                            </p>
                        </div>

                        <a href="../Estudiante/Cursos.php">
                            Ver todos
                        </a>
                    </div>

                    <div class="student-courses">
                        <?php foreach ($cursos as $curso): ?>
                            <article class="student-course">
                                <div class="student-course__image
                                <?= htmlspecialchars($curso["color"] ?? "purple") ?>">
                                    <span>
                                        <?= htmlspecialchars(
                                            $curso["categoria"]
                                        ) ?>
                                    </span>
                                </div>

                                <div class="student-course__content">
                                    <div>
                                        <span class="course-category">
                                            <?= htmlspecialchars(
                                                $curso["categoria"]
                                            ) ?>
                                        </span>

                                        <h3>
                                            <?= htmlspecialchars(
                                                $curso["titulo"]
                                            ) ?>
                                        </h3>

                                        <p>
                                            Instructor:
                                            <?= htmlspecialchars(
                                                $curso["instructor"]
                                            ) ?>
                                        </p>
                                    </div>

                                    <div class="course-progress">
                                        <div class="course-progress__header">
                                            <span>
                                                Progreso
                                            </span>

                                            <strong>
                                                <?= htmlspecialchars(
                                                    $curso["progreso"]
                                                ) ?>%
                                            </strong>
                                        </div>

                                        <div class="progress-bar">
                                            <span
                                                style="
                                                    width:
                                                    <?= htmlspecialchars(
                                                        $curso["progreso"]
                                                    ) ?>%;"
                                            ></span>
                                        </div>
                                    </div>
                                </div>

                                <div class="student-course__action">
                                    <a href="<?= htmlspecialchars(url('Controller/AprenderCursoController.php?id=' . $curso['id']), ENT_QUOTES, 'UTF-8') ?>"
                                        class="btn btn--primary">
                                        Continuar
                                    </a>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                </section>
            <?php elseif ($rol === "Instructor"): ?>
                <section class="dashboard-section">
                    <div class="dashboard-section__header">
                        <div>
                            <h2>
                                Mis cursos
                            </h2>

                            <p>
                                Administra los cursos que has creado.
                            </p>
                        </div>

                        <a href="../Instructor/MisCursos.php">
                            Ver todos
                        </a>
                    </div>

                    <div class="student-courses">
                        <?php foreach ($cursos as $curso): ?>
                            <article class="student-course">
                                <div class="
                                    student-course__image
                                    <?= htmlspecialchars(
                                        $curso["color"] ?? "purple"
                                    ) ?>
                                ">
                                    <span>
                                        <?= htmlspecialchars(
                                            $curso["categoria"]
                                        ) ?>
                                    </span>
                                </div>

                                <div
                                    class="
                                        student-course__content
                                ">
                                    <span class="course-category">
                                        <?= htmlspecialchars(
                                            $curso["categoria"]
                                        ) ?>
                                    </span>

                                    <h3>
                                        <?= htmlspecialchars(
                                            $curso["titulo"]
                                        ) ?>
                                    </h3>

                                    <p>
                                        <?= htmlspecialchars(
                                            $curso["estudiantes"] ?? 0
                                        ) ?>
                                        estudiantes inscritos
                                    </p>
                                </div>

                                <div
                                    class="
                                        student-course__action
                                ">
                                    <a href="../Instructor/MisCursos.php?id=<?= urlencode($curso["id"]) ?>"
                                        class="btn btn--primary">
                                        Administrar
                                    </a>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                </section>
            <?php elseif ($rol === "Administrador"): ?>
                <section class="dashboard-section">

                    <div class="dashboard-section__header">
                        <div>
                            <h2>Crear categoría</h2>
                            <p>
                                Agrega nuevas categorías para organizar los cursos.
                            </p>
                        </div>
                    </div>

                    <?php if ($mensajeCategoria !== ""): ?>

                        <div class="alert alert--<?= htmlspecialchars($tipoMensajeCategoria) ?>">
                            <?= htmlspecialchars($mensajeCategoria) ?>
                        </div>

                    <?php endif; ?>

                    <form method="POST" action="" class="category-form">

                        <div class="form-group">

                            <label for="nombre_categoria">
                                Nombre de la categoría
                            </label>

                            <input
                                type="text"
                                id="nombre_categoria"
                                name="nombre_categoria"
                                maxlength="100"
                                placeholder="Ej. Programación"
                                required
                            >

                        </div>

                        <div class="form-group">

                            <label for="descripcion">
                                Descripción
                            </label>

                            <textarea
                                id="descripcion"
                                name="descripcion"
                                rows="3"
                                placeholder="Describe brevemente esta categoría..."
                            ></textarea>

                        </div>

                        <button
                            type="submit"
                            class="btn btn--primary"
                        >
                            Crear categoría
                        </button>

                    </form>

                </section>

                <!-- CHAT DE TODOS LOS CURSOS -->
                <section class="dashboard-section">
                    <div class="dashboard-section__header">
                        <div>
                            <h2>Chat de todos los cursos</h2>

                            <p>
                                Consulta y participa en las conversaciones
                                de cualquier curso de la plataforma.
                            </p>
                        </div>

                        <span>
                            <?= count($todosLosCursos) ?> cursos
                        </span>
                    </div>

                    <div class="student-courses">
                        <?php if (!empty($todosLosCursos)): ?>
                            <?php foreach ($todosLosCursos as $curso): ?>
                                <article class="student-course">
                                    <div class="student-course__content">
                                        <span class="course-category">
                                            <?= htmlspecialchars(
                                                $curso["categoria"]
                                            ) ?>
                                        </span>

                                        <h3>
                                            <?= htmlspecialchars(
                                                $curso["titulo"]
                                            ) ?>
                                        </h3>

                                        <p>
                                            Instructor:
                                            <?= htmlspecialchars(
                                                $curso["instructor"]
                                            ) ?>
                                        </p>

                                        <p>
                                            <?= (int) $curso["estudiantes"] ?>
                                            estudiantes inscritos
                                        </p>

                                        <p>
                                            Estado:
                                            <?= $curso["estatus"]
                                                ? "Publicado"
                                                : "Inactivo"
                                            ?>
                                        </p>
                                    </div>

                                    <div class="student-course__action">
                                        <a
                                            href="../Controller/ChatCursoController.php?id=<?= urlencode($curso['id']) ?>"
                                            class="btn btn--secondary"
                                        >
                                            Chat
                                        </a>
                                    </div>
                                </article>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <p>
                                Todavía no hay cursos registrados.
                            </p>
                        <?php endif; ?>
                    </div>
                </section>

                <!-- ACTIVIDAD DEL SISTEMA -->
                <section class="dashboard-section">

                    <div class="dashboard-section__header">

                        <div>

                            <h2>Actividad del sistema</h2>

                            <p>
                                Resumen general de la plataforma.
                            </p>

                        </div>

                        <a href="../Admin/ConsultaReportes.php">
                            Ver reportes
                        </a>

                    </div>


                    <div class="student-courses">

                        <?php foreach ($actividad as $item): ?>

                            <article class="dashboard-panel">

                                <div>

                                    <span class="course-category">

                                        <?= htmlspecialchars($item["tipo"]) ?>

                                    </span>

                                    <h3>

                                        <?= htmlspecialchars($item["titulo"]) ?>

                                    </h3>

                                    <p>

                                        <?= htmlspecialchars($item["descripcion"]) ?>

                                    </p>

                                </div>

                            </article>

                        <?php endforeach; ?>

                    </div>

                </section>

            <?php endif; ?>



            <!-- =================================================
                 ACTIVIDAD RECIENTE
            ================================================== -->

            <?php if (!empty($actividad)): ?>


                <div class="dashboard-bottom">


                    <section class="dashboard-panel">


                        <div class="dashboard-panel__header">


                            <div>

                                <h2>
                                    Actividad reciente
                                </h2>

                                <p>
                                    Últimos movimientos.
                                </p>

                            </div>


                        </div>


                        <div class="activity-list">


                            <?php foreach ($actividad as $item): ?>


                                <div class="activity">


                                    <div
                                        class="
                                            activity__icon
                                            <?= htmlspecialchars(
                                                $item["color"] ?? "purple"
                                            ) ?>
                                        "
                                    >

                                        <?= htmlspecialchars(
                                            $item["icono"] ?? "•"
                                        ) ?>

                                    </div>


                                    <div>


                                        <strong>

                                            <?= htmlspecialchars(
                                                $item["titulo"]
                                            ) ?>

                                        </strong>


                                        <p>

                                            <?= htmlspecialchars(
                                                $item["descripcion"]
                                            ) ?>

                                        </p>


                                        <small>

                                            <?= htmlspecialchars(
                                                $item["fecha"] ?? ""
                                            ) ?>

                                        </small>


                                    </div>


                                </div>


                            <?php endforeach; ?>


                        </div>


                    </section>


                </div>


            <?php endif; ?>


        </div>


    </main>


</div>



<!-- =====================================================
     JAVASCRIPT
====================================================== -->

<script src="../View/js/Main.js"></script>


</body>

</html>
