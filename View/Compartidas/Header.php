<?php

require_once __DIR__ . '/../../config.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$autenticado = isset($_SESSION['usuario_id']);

?>

<header class="navbar">

    <div class="navbar__logo">
        <a href="<?= url('View/Public/Index.php') ?>">
            ACADEMIA
        </a>
    </div>

    <nav class="navbar__links">
        <a href="<?= url('View/Public/Categorias.php') ?>">
            Categorías
        </a>

        <a href="<?= url('View/Public/Busqueda.php') ?>">
            Explorar
        </a>
    </nav>

    <form
        class="navbar__search"
        action="<?= url('View/Public/Busqueda.php') ?>"
        method="GET"
    >
        <input
            type="text"
            name="q"
            placeholder="¿Qué quieres aprender?"
        >

        <button type="submit">
            🔍
        </button>
    </form>

    <div class="navbar__actions">

        <?php if ($autenticado): ?>

            <a
                href="<?= htmlspecialchars(url('Controller/TableroController.php'), ENT_QUOTES, 'UTF-8') ?>"
                class="btn btn--primary"
            >
                Mi tablero
            </a>

            <a
                href="<?= url('Controller/LogoutController.php') ?>"
                class="btn btn--secondary"
            >
                Cerrar sesión
            </a>

        <?php else: ?>

            <a
                href="<?= url('View/Auth/Login.php') ?>"
                class="btn btn--secondary"
            >
                Iniciar sesión
            </a>

            <a
                href="<?= url('View/Auth/Registro.php') ?>"
                class="btn btn--primary"
            >
                Registrarse
            </a>

        <?php endif; ?>

    </div>

</header>