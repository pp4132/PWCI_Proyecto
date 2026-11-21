<?php

class Kardex
{
    private PDO $conexion;

    public function __construct(PDO $conexion)
    {
        $this->conexion = $conexion;
    }

    // =====================================================
    // 2. OBTENER HISTORIAL ACADÉMICO
    // =====================================================

    public function obtenerCursos(int $idEstudiante): array
    {
        $sql = "
            SELECT
                c.id_curso AS id,
                c.nombre_curso AS curso,
                cat.nombre_categoria AS categoria,

                CONCAT(
                    instructor.nombre,
                    ' ',
                    instructor.apellidos
                ) AS instructor,

                i.fecha_inscripcion,
                i.estatus AS estado_inscripcion,

                COALESCE(
                    lecciones.total_lecciones,
                    0
                ) AS total_lecciones,

                COALESCE(
                    lecciones.lecciones_completadas,
                    0
                ) AS lecciones_completadas,

                CASE
                    WHEN i.estatus = 'Terminada'
                        THEN 100

                    WHEN COALESCE(
                        lecciones.total_lecciones,
                        0
                    ) = 0
                        THEN 0

                    ELSE ROUND(
                        (
                            lecciones.lecciones_completadas /
                            lecciones.total_lecciones
                        ) * 100,
                        0
                    )
                END AS progreso,

                CASE
                    WHEN i.estatus = 'Terminada'
                        THEN 'Completado'

                    WHEN i.estatus = 'Cancelada'
                        THEN 'Cancelada'

                    WHEN COALESCE(
                        lecciones.total_lecciones,
                        0
                    ) > 0
                    AND lecciones.lecciones_completadas >=
                        lecciones.total_lecciones
                        THEN 'Completado'

                    ELSE 'En progreso'
                END AS estado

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
                            WHEN pl.completada = 1
                                THEN 1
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

            WHERE i.id_estudiante = :id_estudiante

            ORDER BY
                CASE
                    WHEN i.estatus = 'Cancelada'
                        THEN 2
                    WHEN i.estatus = 'Terminada'
                        THEN 1
                    ELSE 0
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

    // =====================================================
    // 3. OBTENER CERTIFICADOS
    // =====================================================

    public function obtenerCertificados(int $idEstudiante): array
    {
        $sql = "
            SELECT
                cert.id_certificado,
                cert.fecha_terminacion,
                c.id_curso,
                c.nombre_curso AS curso,

                CONCAT(
                    instructor.nombre,
                    ' ',
                    instructor.apellidos
                ) AS instructor

            FROM certificados cert

            INNER JOIN cursos c
                ON c.id_curso = cert.id_curso

            INNER JOIN usuarios instructor
                ON instructor.id_usuario = cert.id_instructor

            WHERE cert.id_estudiante = :id_estudiante

            ORDER BY cert.fecha_terminacion DESC
        ";

        $stmt = $this->conexion->prepare($sql);

        $stmt->execute([
            'id_estudiante' => $idEstudiante
        ]);

        return $stmt->fetchAll();
    }
}
