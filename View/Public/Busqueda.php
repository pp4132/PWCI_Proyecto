
<?php

require_once __DIR__ . "/../../Controller/BusquedaController.php";

try {

    $controller = new BusquedaController();

    $datos = $controller->index($_GET);

    $busqueda = $datos['busqueda'];

    $categoriaSeleccionada = $datos['categoriaSeleccionada'];

    $nivelesSeleccionados = $datos['nivelesSeleccionados'];

    $preciosSeleccionados = $datos['preciosSeleccionados'];

    $ordenSeleccionado = $datos['ordenSeleccionado'];

    $resultados = $datos['cursos'];

    $categorias = $datos['categorias'];

} catch (Throwable $e) {

    error_log($e->getMessage());

    http_response_code(500);

    $errorBusqueda = true;

    $busqueda = '';
    $categoriaSeleccionada = '';
    $nivelesSeleccionados = [];
    $preciosSeleccionados = [];
    $ordenSeleccionado = 'relevancia';

    $resultados = [];
    $categorias = [];

}

?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Buscar cursos | Academia</title>
    <link rel="stylesheet" href="../css/Style.css">
    <link rel="stylesheet" href="../css/Busqueda.css">
</head>

<body>


    <?php include("../Compartidas/Header.php")?>
    

    <main>
        <!-- =================================
             ENCABEZADO
        ================================== -->
        <section class="search-header">
            <div class="container">
                <span class="section-tag">
                    EXPLORA NUESTROS CURSOS
                </span>

                <h1>
                    Encuentra algo que
                    <span>quieras aprender.</span>
                </h1>

                <!-- BUSCADOR -->
                <form
                    action="../Public/Busqueda.php"
                    method="GET"
                    class="main-search"
                >

                    <div class="main-search__input">
                        <span>
                            🔍
                        </span>
                        <input
                            type="search"
                            name="q"
                            value="<?= htmlspecialchars($busqueda) ?>"
                            placeholder="Buscar por nombre, tema o instructor..."
                            aria-label="Buscar cursos"
                        >

                    </div>


                    <?php if ($categoriaSeleccionada !== ""): ?>

                        <input
                            type="hidden"
                            name="categoria"
                            value="<?= htmlspecialchars($categoriaSeleccionada) ?>"
                        >

                    <?php endif; ?>


                    <button
                        type="submit"
                        class="btn btn--primary"
                    >
                        Buscar
                    </button>
                </form>
            </div>
        </section>

        <!-- =================================
             RESULTADOS
        ================================== -->
        <section class="search-results">
            <div class="container">

                <!-- BARRA SUPERIOR -->
                <div class="results-toolbar">
                    <div>
                        <?php if ($busqueda !== ""): ?>
                            <h2>
                                Resultados para
                                "<?= htmlspecialchars($busqueda) ?>"
                            </h2>
                        <?php elseif ($categoriaSeleccionada !== ""): ?>
                            <h2>
                                Cursos de
                                <?= htmlspecialchars($categoriaSeleccionada) ?>
                            </h2>
                        <?php else: ?>
                            <h2>
                                Todos los cursos
                            </h2>
                        <?php endif; ?>

                        <p>
                            <?= count($resultados) ?>
                            cursos encontrados
                        </p>
                    </div>

                    <!-- ORDENAMIENTO -->
                    <div class="sort-control">
                        <label for="ordenar">
                            Ordenar por
                        </label>

                        <select
                            id="ordenar"onchange="const params = new URLSearchParams(window.location.search);
                                params.set('orden', this.value);
                                window.location.href = 'Busqueda.php?' + params.toString();">
                            <option value="relevancia"
                                <?= $ordenSeleccionado === 'relevancia' ? 'selected' : '' ?>>
                                Relevancia
                            </option>

                            <option value="rating"
                                <?= $ordenSeleccionado === 'rating' ? 'selected' : '' ?>>
                                Mejor valorados
                            </option>

                            <option value="precio-menor"
                                <?= $ordenSeleccionado === 'precio-menor' ? 'selected' : '' ?>>
                                Precio: menor a mayor
                            </option>

                            <option value="precio-mayor"
                                <?= $ordenSeleccionado === 'precio-mayor' ? 'selected' : '' ?>>
                                Precio: mayor a menor
                            </option>
                        </select>
                    </div>
                </div>

                <!-- =================================
                     CONTENIDO PRINCIPAL
                ================================== -->
                <div class="search-layout">
                    <!-- =================================
                         FILTROS
                    ================================= -->
                    <aside class="filters">

                        <div class="filters__header">

                            <h3>Filtrar</h3>

                            <a href="Busqueda.php">
                                Limpiar
                            </a>

                        </div>

                        <form method="GET" action="Busqueda.php">

                            <!-- CONSERVAR BÚSQUEDA -->

                            <input
                                type="hidden"
                                name="q"
                                value="<?= htmlspecialchars($busqueda) ?>"
                            >

                            <!-- CATEGORÍAS -->

                            <div class="filter-group">

                                <h4>Categoría</h4>

                                <?php foreach ($categorias as $categoria): ?>

                                    <label class="filter-option">

                                        <input
                                            type="radio"
                                            name="categoria"
                                            value="<?= htmlspecialchars($categoria['nombre_categoria']) ?>"
                                            <?= $categoriaSeleccionada === $categoria['nombre_categoria']
                                                ? 'checked'
                                                : '' ?>
                                            onchange="this.form.submit()"
                                        >

                                        <span>
                                            <?= htmlspecialchars($categoria['nombre_categoria']) ?>
                                        </span>

                                    </label>

                                <?php endforeach; ?>

                            </div>

                            <!-- NIVEL -->

                            <div class="filter-group">

                                <h4>Nivel</h4>

                                <?php foreach (['Principiante', 'Intermedio', 'Avanzado'] as $nivel): ?>

                                    <label class="filter-option">

                                        <input
                                            type="checkbox"
                                            name="nivel[]"
                                            value="<?= $nivel ?>"
                                            <?= in_array($nivel, $nivelesSeleccionados, true)
                                                ? 'checked'
                                                : '' ?>
                                            onchange="this.form.submit()"
                                        >

                                        <span><?= $nivel ?></span>

                                    </label>

                                <?php endforeach; ?>

                            </div>

                            <!-- PRECIO -->

                            <div class="filter-group">

                                <h4>Precio</h4>

                                <label class="filter-option">

                                    <input
                                        type="checkbox"
                                        name="precio[]"
                                        value="gratis"
                                        <?= in_array('gratis', $preciosSeleccionados, true)
                                            ? 'checked'
                                            : '' ?>
                                        onchange="this.form.submit()"
                                    >

                                    <span>Gratis</span>

                                </label>

                                <label class="filter-option">

                                    <input
                                        type="checkbox"
                                        name="precio[]"
                                        value="pago"
                                        <?= in_array('pago', $preciosSeleccionados, true)
                                            ? 'checked'
                                            : '' ?>
                                        onchange="this.form.submit()"
                                    >

                                    <span>De pago</span>

                                </label>

                            </div>

                            <!-- ORDENAMIENTO -->

                            <input
                                type="hidden"
                                name="orden"
                                value="<?= htmlspecialchars($ordenSeleccionado) ?>"
                            >

                        </form>

                    </aside>

                    <!-- =================================
                         LISTADO
                    ================================== -->
                    <div class="results-list">
                        <?php if (count($resultados) > 0): ?>
                            <?php foreach ($resultados as $curso): ?>
                                <article class="result-card">
                                    <!-- IMAGEN -->
                                    <div class="result-card__image">

                                        <?php if (!empty($curso['imagen_url'])): ?>

                                            <img
                                                src="<?= htmlspecialchars($curso['imagen_url']) ?>"
                                                alt="<?= htmlspecialchars($curso['titulo']) ?>"
                                            >

                                        <?php else: ?>

                                            <span>
                                                <?= htmlspecialchars($curso['categoria']) ?>
                                            </span>

                                        <?php endif; ?>

                                    </div>

                                    <!-- INFORMACIÓN -->
                                    <div class="result-card__content">
                                        <span class="result-card__category">
                                            <?= htmlspecialchars(
                                                $curso["categoria"]
                                            ) ?>
                                        </span>

                                        <h3>
                                            <a
                                                href="CursoPreambulo.php?id=<?= $curso["id"] ?>">

                                                <?= htmlspecialchars(
                                                    $curso["titulo"]
                                                ) ?>
                                            </a>
                                        </h3>

                                        <p class="result-card__description">

                                            <?= htmlspecialchars(
                                                $curso['descripcion'] ?? 'Sin descripción disponible.'
                                            ) ?>

                                        </p>

                                        <p class="result-card__instructor">

                                            Instructor:

                                            <strong>
                                                <?= htmlspecialchars($curso['instructor']) ?>
                                            </strong>

                                        </p>

                                        <!-- METADATOS -->
                                        <div class="result-card__meta">

                                            <span>
                                                ⭐ <?= number_format((float)$curso['rating'], 1) ?>
                                            </span>

                                            <span>
                                                👥 <?= (int)$curso['estudiantes'] ?>
                                            </span>

                                            <span>
                                                📚 <?= (int)$curso['total_lecciones'] ?> lecciones
                                            </span>

                                            <span>
                                                <?= htmlspecialchars($curso['nivel'] ?? 'Sin nivel') ?>
                                            </span>

                                        </div>
                                    </div>

                                    <!-- PRECIO -->
                                    <div class="result-card__price">
                                        <strong>

                                            <?= (float)$curso['precio'] == 0
                                                ? 'Gratis'
                                                : '$' . number_format((float)$curso['precio'], 2) ?>

                                        </strong>

                                        <a href="CursoPreambulo.php?id=<?= (int)$curso['id'] ?>" class="btn btn--primary">
                                            Ver curso
                                        </a>
                                    </div>
                                </article>
                            <?php endforeach; ?>
                        <?php else: ?>

                            <!-- =================================
                                 SIN RESULTADOS
                            ================================== -->
                            <div class="no-results">
                                <div class="no-results__icon">
                                    🔍
                                </div>

                                <h2>
                                    No encontramos cursos
                                </h2>

                                <p>
                                    No hay cursos que coincidan con
                                    tu búsqueda. Intenta utilizar
                                    otros términos.
                                </p>

                                <a
                                    href="../Public/Busqueda.php"
                                    class="btn btn--primary"
                                >
                                    Ver todos los cursos
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <!-- =====================================
         FOOTER
    ====================================== -->
    <?php include("../Compartidas/Footer.php")?>

    <!-- JAVASCRIPT -->

    <script src="../js/Main.js"></script>

</body>

</html>
