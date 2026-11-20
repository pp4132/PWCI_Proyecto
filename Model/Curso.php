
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

            // 2. Guardar video de presentación en multimedia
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
                    id_curso, titulo, orden
                ) VALUES (
                    :curso, :titulo, :orden
                )
            ");

            $stmtLeccion = $this->conexion->prepare("
                INSERT INTO lecciones (
                    id_curso, id_modulo, titulo, orden
                ) VALUES (
                    :curso, :modulo, :titulo, :orden
                )
            ");

            $stmtPregunta = $this->conexion->prepare("
                INSERT INTO preguntas (
                    id_leccion, pregunta
                ) VALUES (
                    :leccion, :pregunta
                )
            ");

            $stmtRespuesta = $this->conexion->prepare("
                INSERT INTO respuestas (
                    id_pregunta, respuesta, es_correcta
                ) VALUES (
                    :pregunta, :respuesta, :correcta
                )
            ");

            // 4. Guardar módulos, lecciones y evaluaciones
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

                    foreach ($leccion['preguntas'] as $pregunta) {

                        $stmtPregunta->execute([
                            'leccion' => $idLeccion,
                            'pregunta' => $pregunta['pregunta']
                        ]);

                        $idPregunta = (int) $this->conexion->lastInsertId();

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

}
