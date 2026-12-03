
<?php

class Curso
{
    private PDO $conexion;

    public function __construct(PDO $conexion)
    {
        $this->conexion = $conexion;
    }

    // ==========================================
    // OBTENER CURSO PARA COMPRA

    public function obtenerParaCompra(int $idCurso): ?array
    {
        $sql = "SELECT id_curso, nombre_curso, precio_curso
                FROM cursos
                WHERE id_curso = :id
                  AND estatus = 1
                LIMIT 1";

        $stmt = $this->conexion->prepare($sql);
        $stmt->execute(['id' => $idCurso]);

        $curso = $stmt->fetch(PDO::FETCH_ASSOC);

        return $curso ?: null;
    }

    // ==========================================
    // VERIFICAR INSCRIPCIÓN
    // ==========================================

    public function estudianteInscrito(
        int $idEstudiante,
        int $idCurso
    ): bool {
        $sql = "SELECT 1
                FROM inscripciones
                WHERE id_estudiante = :estudiante
                  AND id_curso = :curso
                  AND estatus IN ('Activa', 'Terminada')
                LIMIT 1";

        $stmt = $this->conexion->prepare($sql);

        $stmt->execute([
            'estudiante' => $idEstudiante,
            'curso' => $idCurso
        ]);

        return $stmt->fetchColumn() !== false;
    }

    // ==========================================
    // OBTENER CATEGORÍAS
    // ==========================================

    public function obtenerCategorias(): array
    {
        $sql = "SELECT id_categoria, nombre_categoria
                FROM categorias
                ORDER BY nombre_categoria ASC";

        $stmt = $this->conexion->query($sql);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // ==========================================
    // CREAR CURSO CON MÓDULOS Y LECCIONES
    // ==========================================
    public function crearCurso(
        array $datos,
        int $idInstructor
    ): int {

        try {

            $this->conexion->beginTransaction();

            // 1. Crear curso
            $sqlCurso = "
                INSERT INTO cursos (
                    id_categoria,
                    id_instructor,
                    nombre_curso,
                    descripcion,
                    precio_curso,
                    nivel,
                    estatus
                ) VALUES (
                    :categoria,
                    :instructor,
                    :nombre,
                    :descripcion,
                    :precio,
                    :nivel,
                    1
                )
            ";

            $stmtCurso = $this->conexion->prepare($sqlCurso);

            $stmtCurso->execute([
                'categoria' => $datos['categoria'],
                'instructor' => $idInstructor,
                'nombre' => $datos['titulo'],
                'descripcion' => $datos['descripcion'],
                'precio' => $datos['precio'],
                'nivel' => $datos['nivel']
            ]);

            $idCurso = (int) $this->conexion->lastInsertId();

            // 2. Guardar video de presentación
            if (!empty($datos['video'])) {

                $stmtVideo = $this->conexion->prepare("
                    INSERT INTO multimedia (
                        id_curso,
                        id_leccion,
                        link_multimedia,
                        tipo
                    ) VALUES (
                        :curso,
                        NULL,
                        :video,
                        'Video de presentación'
                    )
                ");

                $stmtVideo->execute([
                    'curso' => $idCurso,
                    'video' => $datos['video']
                ]);
            }

            // 3. Preparar consultas
            $stmtModulo = $this->conexion->prepare("
                INSERT INTO modulos (
                    id_curso,
                    titulo,
                    orden
                ) VALUES (
                    :curso,
                    :titulo,
                    :orden
                )
            ");

            $stmtLeccion = $this->conexion->prepare("
                INSERT INTO lecciones (
                    id_curso,
                    id_modulo,
                    titulo,
                    orden
                ) VALUES (
                    :curso,
                    :modulo,
                    :titulo,
                    :orden
                )
            ");
            
            $stmtMultimedia = $this->conexion->prepare("
                INSERT INTO multimedia (
                    id_curso,
                    id_leccion,
                    link_multimedia,
                    tipo
                )
                VALUES (
                    :curso,
                    :leccion,
                    :url,
                    'video'
                )
            ");

            $stmtPregunta = $this->conexion->prepare("
                INSERT INTO preguntas (
                    id_leccion,
                    pregunta
                ) VALUES (
                    :leccion,
                    :pregunta
                )
            ");

            $stmtRespuesta = $this->conexion->prepare("
                INSERT INTO respuestas (
                    id_pregunta,
                    respuesta,
                    es_correcta
                ) VALUES (
                    :pregunta,
                    :respuesta,
                    :correcta
                )
            ");

            // 4. Registrar módulos y lecciones
            foreach ($datos['modulos'] as $indiceModulo => $modulo) {

                $stmtModulo->execute([
                    'curso' => $idCurso,
                    'titulo' => $modulo['titulo'],
                    'orden' => $indiceModulo + 1
                ]);

                $idModulo = (int) $this->conexion->lastInsertId();

                foreach ($modulo['lecciones'] as $indiceLeccion => $leccion) {

                    $stmtLeccion->execute([
                        'curso' => $idCurso,
                        'modulo' => $idModulo,
                        'titulo' => $leccion['titulo'],
                        'orden' => $indiceLeccion + 1
                    ]);

                    $idLeccion = (int) $this->conexion->lastInsertId();

                    // Guardar video asociado a la lección
                    if (!empty($leccion['video'])) {

                        $stmtMultimedia->execute([
                            'curso' => $idCurso,
                            'leccion' => $idLeccion,
                            'url' => $leccion['video']
                        ]);
                    }

                    // 5. Registrar preguntas
                    foreach ($leccion['preguntas'] as $pregunta) {

                        $stmtPregunta->execute([
                            'leccion' => $idLeccion,
                            'pregunta' => $pregunta['pregunta']
                        ]);

                        $idPregunta = (int) $this->conexion->lastInsertId();

                        // 6. Registrar respuestas
                        foreach ($pregunta['respuestas'] as $indice => $respuesta) {

                            $stmtRespuesta->execute([
                                'pregunta' => $idPregunta,
                                'respuesta' => $respuesta,
                                'correcta' => (
                                    $indice === (int) $pregunta['correcta']
                                ) ? 1 : 0
                            ]);
                        }
                    }
                }
            }

            // 7. Confirmar transacción
            $this->conexion->commit();

            return $idCurso;

        } catch (Throwable $e) {

            if ($this->conexion->inTransaction()) {
                $this->conexion->rollBack();
            }

            throw $e;
        }
    }


    public function obtenerDestacados(int $limite = 4): array {
        $sql = "SELECT
                    c.id_curso,
                    c.id_categoria,
                    c.nombre_curso,
                    c.descripcion,
                    c.precio_curso,
                    c.promedio_general,
                    c.imagen_url,
                    c.nivel,

                    cat.nombre_categoria,

                    u.nombre AS nombre_instructor,
                    u.apellidos AS apellidos_instructor

                FROM cursos c

                INNER JOIN categorias cat
                    ON c.id_categoria = cat.id_categoria

                INNER JOIN usuarios u
                    ON c.id_instructor = u.id_usuario

                WHERE c.estatus = 1
                  AND u.estatus = 'Activo'

                ORDER BY
                    c.promedio_general DESC,
                    c.id_curso DESC

                LIMIT :limite";

        $consulta = $this->conexion->prepare($sql);

        $consulta->bindValue(
            ':limite',
            $limite,
            PDO::PARAM_INT
        );

        $consulta->execute();

        return $consulta->fetchAll(PDO::FETCH_ASSOC);
    }

    public function obtenerDestacadosConEstudiantes(int $limite = 3): array {
        $sql = "SELECT
                    c.id_curso,
                    c.id_categoria,
                    c.nombre_curso,
                    c.descripcion,
                    c.precio_curso,
                    c.promedio_general,
                    c.imagen_url,
                    c.nivel,

                    cat.nombre_categoria,

                    u.nombre AS nombre_instructor,
                    u.apellidos AS apellidos_instructor,

                    COUNT(
                        DISTINCT i.id_inscripcion
                    ) AS total_estudiantes

                FROM cursos c

                INNER JOIN categorias cat
                    ON c.id_categoria = cat.id_categoria

                INNER JOIN usuarios u
                    ON c.id_instructor = u.id_usuario

                LEFT JOIN inscripciones i
                    ON c.id_curso = i.id_curso
                    AND i.estatus IN ('Activa', 'Terminada')

                WHERE c.estatus = 1
                AND u.estatus = 'Activo'

                GROUP BY
                    c.id_curso,
                    c.id_categoria,
                    c.nombre_curso,
                    c.descripcion,
                    c.precio_curso,
                    c.promedio_general,
                    c.imagen_url,
                    c.nivel,
                    cat.nombre_categoria,
                    u.nombre,
                    u.apellidos

                ORDER BY
                    c.promedio_general DESC,
                    total_estudiantes DESC

                LIMIT :limite";

        $consulta = $this->conexion->prepare($sql);

        $consulta->bindValue(
            ':limite',
            $limite,
            PDO::PARAM_INT
        );

        $consulta->execute();

        return $consulta->fetchAll(PDO::FETCH_ASSOC);
    }

    public function obtenerCursosEstudiante(int $idEstudiante): array
    {
        $sql = "
            SELECT
                c.id_curso AS id,
                c.nombre_curso AS titulo,
                c.descripcion,
                c.imagen_url,
                cat.nombre_categoria AS categoria,

                CONCAT(
                    instructor.nombre,
                    ' ',
                    instructor.apellidos
                ) AS instructor,

                COALESCE(lecciones.total_lecciones, 0)
                    AS lecciones,

                COALESCE(lecciones.lecciones_completadas, 0)
                    AS completadas,

                CASE
                    WHEN COALESCE(lecciones.total_lecciones, 0) > 0
                    THEN ROUND(
                        (
                            COALESCE(lecciones.lecciones_completadas, 0) /
                            lecciones.total_lecciones
                        ) * 100,
                        0
                    )
                    ELSE 0
                END AS progreso,

                i.estatus AS estado_inscripcion,
                i.fecha_inscripcion,

                CASE
                    WHEN COALESCE(lecciones.total_lecciones, 0) > 0
                        AND COALESCE(lecciones.lecciones_completadas, 0)
                            >= lecciones.total_lecciones
                    THEN 1
                    ELSE 0
                END AS completado

            FROM inscripciones i

            INNER JOIN cursos c
                ON c.id_curso = i.id_curso

            INNER JOIN categorias cat
                ON cat.id_categoria = c.id_categoria

            INNER JOIN usuarios instructor
                ON instructor.id_usuario = c.id_instructor

            LEFT JOIN (
                SELECT
                    l.id_curso,
                    COUNT(l.id_leccion) AS total_lecciones,

                    SUM(
                        CASE
                            WHEN pl.completada = 1 THEN 1
                            ELSE 0
                        END
                    ) AS lecciones_completadas

                FROM lecciones l

                LEFT JOIN progreso_leccion pl
                    ON pl.id_leccion = l.id_leccion
                    AND pl.id_estudiante = :id_progreso

                GROUP BY l.id_curso
            ) lecciones
                ON lecciones.id_curso = c.id_curso

            WHERE
                i.id_estudiante = :id_estudiante
                AND i.estatus IN ('Activa', 'Terminada')

            ORDER BY
                completado ASC,

                CASE
                    WHEN i.estatus = 'Activa' THEN 0
                    ELSE 1
                END ASC,

                i.fecha_inscripcion DESC
        ";

        $stmt = $this->conexion->prepare($sql);

        $stmt->execute([
            'id_progreso' => $idEstudiante,
            'id_estudiante' => $idEstudiante
        ]);

        return $stmt->fetchAll();
    }

    public function darBajaCurso(
        int $idCurso,
        int $idInstructor
    ): bool {

        $sql = "
            UPDATE cursos
            SET estatus = 0
            WHERE id_curso = :curso
            AND id_instructor = :instructor
            AND estatus = 1
        ";

        $stmt = $this->conexion->prepare($sql);

        $stmt->execute([
            'curso' => $idCurso,
            'instructor' => $idInstructor
        ]);

        return $stmt->rowCount() > 0;
    }



    // ==========================================
    // BUSCAR CURSOS CON FILTROS
    // ==========================================
    public function buscarCursos(array $filtros): array
    {
        $sql = "
            SELECT
                c.id_curso AS id,
                c.nombre_curso AS titulo,
                c.descripcion,
                c.precio_curso AS precio,
                c.promedio_general AS rating,
                c.imagen_url,
                c.nivel,

                cat.id_categoria,
                cat.nombre_categoria AS categoria,

                CONCAT(
                    u.nombre,
                    ' ',
                    u.apellidos
                ) AS instructor,

                (
                    SELECT COUNT(*)
                    FROM inscripciones i
                    WHERE i.id_curso = c.id_curso
                    AND i.estatus IN ('Activa', 'Terminada')
                ) AS estudiantes,

                (
                    SELECT COUNT(*)
                    FROM lecciones l
                    WHERE l.id_curso = c.id_curso
                ) AS total_lecciones

            FROM cursos c

            INNER JOIN categorias cat
                ON cat.id_categoria = c.id_categoria

            INNER JOIN usuarios u
                ON u.id_usuario = c.id_instructor

            WHERE c.estatus = 1
            AND u.estatus = 'Activo'
        ";

        $parametros = [];

        // ======================================
        // BÚSQUEDA POR TEXTO
        // ======================================

        $busqueda = trim($filtros['q'] ?? '');

        if ($busqueda !== '') {

            $sql .= "
                AND (
                    c.nombre_curso LIKE :busqueda_titulo
                    OR c.descripcion LIKE :busqueda_descripcion
                    OR cat.nombre_categoria LIKE :busqueda_categoria
                    OR u.nombre LIKE :busqueda_nombre
                    OR u.apellidos LIKE :busqueda_apellidos
                    OR CONCAT(u.nombre, ' ', u.apellidos)
                        LIKE :busqueda_instructor
                )
            ";

            $valorBusqueda = "%{$busqueda}%";

            $parametros['busqueda_titulo'] = $valorBusqueda;
            $parametros['busqueda_descripcion'] = $valorBusqueda;
            $parametros['busqueda_categoria'] = $valorBusqueda;
            $parametros['busqueda_nombre'] = $valorBusqueda;
            $parametros['busqueda_apellidos'] = $valorBusqueda;
            $parametros['busqueda_instructor'] = $valorBusqueda;
        }

        // ======================================
        // FILTRO POR CATEGORÍA
        // ======================================

        $categoria = trim($filtros['categoria'] ?? '');

        if ($categoria !== '') {

            $sql .= "
                AND cat.nombre_categoria = :categoria
            ";

            $parametros['categoria'] = $categoria;
        }

        // ======================================
        // FILTRO POR NIVEL
        // ======================================

        $niveles = $filtros['nivel'] ?? [];

        if (!is_array($niveles)) {
            $niveles = [];
        }

        $nivelesPermitidos = [
            'Principiante',
            'Intermedio',
            'Avanzado'
        ];

        $niveles = array_values(
            array_intersect(
                $niveles,
                $nivelesPermitidos
            )
        );

        if (!empty($niveles)) {

            $marcadores = [];

            foreach ($niveles as $indice => $nivel) {

                $nombreParametro = "nivel_" . $indice;

                $marcadores[] = ":" . $nombreParametro;

                $parametros[$nombreParametro] = $nivel;
            }

            $sql .= "
                AND c.nivel IN (
                    " . implode(', ', $marcadores) . "
                )
            ";
        }

        // ======================================
        // FILTRO POR PRECIO
        // ======================================

        $precios = $filtros['precio'] ?? [];

        if (!is_array($precios)) {
            $precios = [];
        }

        $preciosPermitidos = ['gratis', 'pago'];

        $precios = array_values(
            array_intersect(
                $precios,
                $preciosPermitidos
            )
        );

        if (count($precios) === 1) {

            if ($precios[0] === 'gratis') {

                $sql .= " AND c.precio_curso = 0";

            } else {

                $sql .= " AND c.precio_curso > 0";

            }
        }

        // ======================================
        // ORDENAMIENTO
        // ======================================

        $orden = $filtros['orden'] ?? 'relevancia';

        switch ($orden) {

            case 'rating':

                $sql .= "
                    ORDER BY
                        c.promedio_general DESC,
                        c.id_curso DESC
                ";

                break;

            case 'precio-menor':

                $sql .= "
                    ORDER BY
                        c.precio_curso ASC,
                        c.id_curso DESC
                ";

                break;

            case 'precio-mayor':

                $sql .= "
                    ORDER BY
                        c.precio_curso DESC,
                        c.id_curso DESC
                ";

                break;

            case 'relevancia':

            default:

                if ($busqueda !== '') {

                    $sql .= "
                        ORDER BY
                            CASE
                                WHEN c.nombre_curso = :busqueda_exacta
                                    THEN 1

                                WHEN c.nombre_curso LIKE :busqueda_inicio
                                    THEN 2

                                ELSE 3
                            END ASC,

                            c.promedio_general DESC,
                            c.id_curso DESC
                    ";

                    $parametros['busqueda_exacta'] = $busqueda;
                    $parametros['busqueda_inicio'] = $busqueda . '%';

                } else {

                    $sql .= "
                        ORDER BY
                            c.id_curso DESC
                    ";
                }

                break;
        }

        $consulta = $this->conexion->prepare($sql);

        $consulta->execute($parametros);

        return $consulta->fetchAll(PDO::FETCH_ASSOC);
    }
}
