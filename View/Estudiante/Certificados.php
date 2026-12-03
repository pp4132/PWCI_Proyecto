
<?php

require_once __DIR__ . '/../../config.php';

$usuario = $datos['usuario'] ?? [];

$nombre = $usuario['nombre'] ?? '';
$apellido = $usuario['apellido'] ?? '';
$correo = $usuario['correo'] ?? '';
$rol = $usuario['rol'] ?? '';

$certificados = $datos['certificados'] ?? [];

$certificado = $datos['certificado'] ?? null;


$inicial = strtoupper(
    substr($usuario['nombre'] ?? 'E', 0, 1)
);

?>

<!DOCTYPE html>
<html lang="es">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Mis certificados | Academia</title>

    <link rel="stylesheet"
        href="<?= url('View/css/Style.css') ?>">

    <link rel="stylesheet"
        href="<?= url('View/css/Tablero.css') ?>">

    <link rel="stylesheet"
        href="<?= url('View/css/Certificados.css') ?>">

</head>

<body class="dashboard-body">

<div class="dashboard">

    <?php require_once __DIR__ . '/../Compartidas/SideBar.php'; ?>

    <main class="dashboard-main">

        <header class="dashboard-header">

            <button
                type="button"
                class="mobile-menu"
                id="mobileMenu">

                ☰

            </button>

            <div class="dashboard-header__actions">

                <div class="header-user">

                    <div class="header-user__avatar">

                        <?= htmlspecialchars($inicial) ?>

                    </div>

                    <div>

                        <strong>
                            <?= htmlspecialchars($nombre) ?>
                        </strong>

                        <span>Estudiante</span>

                    </div>

                </div>

            </div>

        </header>

        <div class="dashboard-content certificates-page">

            <section class="courses-heading">

                <div>

                    <span class="section-tag">
                        RECONOCIMIENTOS
                    </span>

                    <h1>Mis certificados</h1>

                    <p>
                        Consulta los certificados de los cursos que has completado.
                    </p>

                </div>

            </section>

            <?php if ($certificado): ?>

                <section class="certificate-detail">

                    <div class="certificate-detail__icon">
                        🏆
                    </div>

                    <h2>¡Felicidades!</h2>

                    <p>
                        Has completado satisfactoriamente el curso:
                    </p>

                    <h3>
                        <?= htmlspecialchars($certificado['curso']) ?>
                    </h3>

                    <div class="certificate-information">

                        <p>
                            <strong>Estudiante:</strong>
                            <?= htmlspecialchars($certificado['estudiante']) ?>
                        </p>

                        <p>
                            <strong>Instructor:</strong>
                            <?= htmlspecialchars($certificado['instructor']) ?>
                        </p>

                        <p>
                            <strong>Fecha de terminación:</strong>
                            <?= date(
                                'd/m/Y',
                                strtotime($certificado['fecha_terminacion'])
                            ) ?>
                        </p>

                        <p>
                            <strong>Certificado:</strong>
                            #<?= $certificado['id'] ?>
                        </p>

                    </div>

                    <a
                        href="<?= url('Controller/DescargarCertificadoController.php?id=' . $certificado['id']) ?>"
                        class="btn btn--primary">

                        Descargar certificado PDF

                    </a>

                    <a
                        href="<?= url('Controller/CertificadoController.php') ?>"
                        class="btn btn--outline">

                        Volver a mis certificados

                    </a>

                </section>

            <?php else: ?>

                <?php if (!empty($certificados)): ?>

                    <section class="certificates-grid">

                        <?php foreach ($certificados as $item): ?>

                            <article class="certificate-card">

                                <div class="certificate-card__icon">
                                    🏆
                                </div>

                                <div class="certificate-card__content">

                                    <span class="section-tag">
                                        CURSO COMPLETADO
                                    </span>

                                    <h2>
                                        <?= htmlspecialchars($item['curso']) ?>
                                    </h2>

                                    <p>
                                        Instructor:
                                        <?= htmlspecialchars($item['instructor']) ?>
                                    </p>

                                    <p>
                                        Fecha:
                                        <?= date(
                                            'd/m/Y',
                                            strtotime($item['fecha_terminacion'])
                                        ) ?>
                                    </p>

                                    <a
                                        href="<?= url('Controller/CertificadoController.php?id=' . $item['id']) ?>"
                                        class="btn btn--primary">

                                        Ver certificado

                                    </a>

                                </div>

                            </article>

                        <?php endforeach; ?>

                    </section>

                <?php else: ?>

                    <section class="courses-empty">

                        <div class="courses-empty__icon">
                            🏆
                        </div>

                        <h2>
                            Todavía no tienes certificados
                        </h2>

                        <p>
                            Completa todos los módulos y lecciones de un curso
                            para obtener tu certificado.
                        </p>

                        <a
                            href="<?= url('Controller/CursosController.php') ?>"
                            class="btn btn--primary">

                            Ir a mis cursos

                        </a>

                    </section>

                <?php endif; ?>

            <?php endif; ?>

        </div>

    </main>

</div>

<script src="<?= url('View/js/Main.js') ?>"></script>

</body>
</html>
