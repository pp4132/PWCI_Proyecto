
<?php

$inicial = strtoupper(substr($nombreUsuario, 0, 1));
$endpointChat = url("Controller/ChatCursoController.php");

function chatEscapar($valor): string
{
    return htmlspecialchars(
        (string) $valor,
        ENT_QUOTES,
        "UTF-8"
    );
}

$usuario = $datos["usuario"] ?? [];
$estadisticas = $datos["estadisticas"] ?? [];
$cursos = $datos["cursos"] ?? [];
$actividad = $datos["actividad"] ?? [];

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
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Chat de cursos | Academia</title>

    <link rel="stylesheet" href="../View/css/Style.css">
    <link rel="stylesheet" href="../View/css/Tablero.css">
    <link rel="stylesheet" href="../View/css/ChatCurso.css">
</head>

<body class="dashboard-body">

<div class="dashboard">

    <?php require_once __DIR__ . "/SideBar.php"; ?>

    <main class="dashboard-main">

        <header class="dashboard-header">

            <button
                type="button"
                class="mobile-menu"
                id="mobileMenu"
            >
                ☰
            </button>

            <div class="dashboard-header__search">
                <span>🔍</span>
                <input type="search" placeholder="Buscar cursos...">
            </div>

            <div class="dashboard-header__actions">

                <div class="header-user">

                    <div class="header-user__avatar">
                        <?= chatEscapar($inicial) ?>
                    </div>

                    <div>
                        <strong><?= chatEscapar($nombreUsuario) ?></strong>
                        <span><?= chatEscapar($rol) ?></span>
                    </div>

                </div>

            </div>

        </header>

        <div class="chat-page">

            <!-- LISTA DE CURSOS -->

            <aside class="chat-sidebar">

                <div class="chat-sidebar__header">

                    <div>
                        <span class="section-tag">COMUNICACIÓN</span>
                        <h1>Mensajes</h1>
                    </div>

                    <span class="chat-count">
                        <?= count($cursos) ?>
                    </span>

                </div>

                <div class="conversation-list">

                    <?php if (empty($cursos)): ?>

                        <p class="courses-empty">
                            No tienes cursos disponibles para conversar.
                        </p>

                    <?php else: ?>

                        <?php foreach ($cursos as $curso): ?>

                            <a
                                href="<?= chatEscapar(
                                    $endpointChat . "?id=" . (int) $curso["id_curso"]
                                ) ?>"
                                class="conversation <?= 
                                    (int) $curso["id_curso"] === (int) $idCurso
                                    ? "active"
                                    : ""
                                ?>"
                            >

                                <div class="conversation__avatar purple">
                                    <?= chatEscapar(
                                        strtoupper(substr($curso["nombre_curso"], 0, 1))
                                    ) ?>
                                </div>

                                <div class="conversation__content">

                                    <div class="conversation__top">
                                        <strong>
                                            <?= chatEscapar($curso["nombre_curso"]) ?>
                                        </strong>
                                    </div>

                                    <span class="conversation__course">
                                        Chat del curso
                                    </span>

                                    <p>
                                        Entrar a la conversación
                                    </p>

                                </div>

                            </a>

                        <?php endforeach; ?>

                    <?php endif; ?>

                </div>

            </aside>

            <!-- VENTANA DEL CHAT -->

            <section class="chat-window">

                <?php if ($cursoSeleccionado === null): ?>

                    <div class="courses-empty">
                        <h2>No hay cursos disponibles</h2>
                        <p>No tienes acceso a ningún chat de curso.</p>
                    </div>

                <?php else: ?>

                    <header class="chat-window__header">

                        <div class="chat-contact">

                            <div class="chat-contact__avatar purple">
                                <?= chatEscapar(
                                    strtoupper(substr($cursoSeleccionado["nombre_curso"], 0, 1))
                                ) ?>
                            </div>

                            <div>
                                <strong>
                                    <?= chatEscapar($cursoSeleccionado["nombre_curso"]) ?>
                                </strong>

                                <span>Conversación del curso</span>
                            </div>

                        </div>

                    </header>

                    <div class="chat-course-info">

                        <div>
                            <span>CONVERSACIÓN DEL CURSO</span>

                            <strong>
                                <?= chatEscapar($cursoSeleccionado["nombre_curso"]) ?>
                            </strong>
                        </div>

                    </div>

                    <!-- CONTENEDOR DE MENSAJES -->

                    <div
                        class="messages"
                        id="messages"
                        data-endpoint="<?= chatEscapar($endpointChat) ?>"
                        data-course="<?= (int) $idCurso ?>"
                        data-user="<?= (int) $idUsuario ?>"
                        data-role="<?= chatEscapar($rol) ?>"
                    >

                        <?php if (empty($mensajes)): ?>

                            <div class="messages__date">
                                Inicio de la conversación
                            </div>

                        <?php else: ?>

                            <?php foreach ($mensajes as $mensaje): ?>

                                <?php
                                    $propio = (int) $mensaje["id_usuario"] === $idUsuario;
                                    $emisor = trim(
                                        $mensaje["nombre"] . " " .
                                        ($mensaje["apellidos"] ?? "")
                                    );
                                ?>

                                <div class="message-row <?= $propio ? "message-row--own" : "" ?>">

                                    <?php if (!$propio): ?>
                                        <div class="message-avatar purple">
                                            <?= chatEscapar(
                                                strtoupper(substr($mensaje["nombre"], 0, 1))
                                            ) ?>
                                        </div>
                                    <?php endif; ?>

                                    <div class="message">

                                        <?php if (!$propio): ?>
                                            <small class="message__sender">
                                                <?= chatEscapar($emisor) ?>
                                            </small>
                                        <?php endif; ?>

                                        <div class="message__bubble">
                                            <?php if ((int) ($mensaje["eliminado"] ?? 0) === 1): ?>
                                                <em class="message-deleted">
                                                    Este comentario fue eliminado por un administrador.
                                                </em>
                                            <?php else: ?>
                                                <?= nl2br(chatEscapar($mensaje["mensaje"])) ?>
                                            <?php endif; ?>
                                        </div>

                                        <small class="message__time">
                                            <?= chatEscapar(
                                                date("d/m/Y H:i", strtotime($mensaje["fecha_mensaje"]))
                                            ) ?>
                                        </small>

                                        <?php if (
                                            $rol === "Administrador" &&
                                            (int) ($mensaje["eliminado"] ?? 0) === 0
                                        ): ?>
                                            <button
                                                type="button"
                                                class="message-delete"
                                                data-id-mensaje="<?= (int) $mensaje["id_mensaje"] ?>"
                                                title="Eliminar comentario"
                                                aria-label="Eliminar comentario"
                                            >
                                                🗑 Eliminar
                                            </button>
                                        <?php endif; ?>
                                    </div>

                                </div>

                            <?php endforeach; ?>

                        <?php endif; ?>

                    </div>

                    <!-- FORMULARIO -->

                    <form
                        class="chat-input"
                        id="chatForm"
                        data-token="<?= chatEscapar($tokenCSRF) ?>"
                    >

                        <input
                            type="text"
                            name="mensaje"
                            id="mensaje"
                            placeholder="Escribe un mensaje..."
                            maxlength="2000"
                            autocomplete="off"
                            required
                        >

                        <button
                            type="submit"
                            class="chat-input__send"
                            id="sendMessage"
                            aria-label="Enviar mensaje"
                        >
                            ↑
                        </button>

                    </form>

                    <p id="chatStatus" aria-live="polite"></p>

                <?php endif; ?>

            </section>

        </div>

    </main>

</div>

<script src="../View/js/Main.js"></script>
<script src="../View/js/ChatCurso.js"></script>

</body>
</html>
