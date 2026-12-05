
<?php

class MensajeChat
{
    private PDO $conexion;

    public function __construct(PDO $conexion)
    {
        $this->conexion = $conexion;
    }

    /**
     * Obtener los cursos disponibles para el usuario.
     */
    public function obtenerCursosDisponibles(
        int $idUsuario,
        string $rol
    ): array {

        if ($rol === "Administrador") {

            $sql = "SELECT id_curso, nombre_curso
                    FROM cursos
                    WHERE estatus = 1
                    ORDER BY nombre_curso";

        } elseif ($rol === "Instructor") {

            $sql = "SELECT id_curso, nombre_curso
                    FROM cursos
                    WHERE id_instructor = :usuario
                      AND estatus = 1
                    ORDER BY nombre_curso";

        } elseif ($rol === "Estudiante") {

            $sql = "SELECT c.id_curso, c.nombre_curso
                    FROM cursos c
                    INNER JOIN inscripciones i
                        ON i.id_curso = c.id_curso
                    WHERE i.id_estudiante = :usuario
                      AND i.estatus = 'Activa'
                      AND c.estatus = 1
                    ORDER BY c.nombre_curso";

        } else {
            return [];
        }

        $consulta = $this->conexion->prepare($sql);

        if ($rol !== "Administrador") {
            $consulta->execute([
                "usuario" => $idUsuario
            ]);
        } else {
            $consulta->execute();
        }

        return $consulta->fetchAll();
    }

    /**
     * Comprobar si el usuario tiene acceso a un curso.
     */
    public function tieneAcceso(
        int $idCurso,
        int $idUsuario,
        string $rol
    ): bool {

        if ($rol === "Administrador") {
            $sql = "SELECT COUNT(*)
                    FROM cursos
                    WHERE id_curso = :curso
                      AND estatus = 1";

            $consulta = $this->conexion->prepare($sql);
            $consulta->execute(["curso" => $idCurso]);

            return (int) $consulta->fetchColumn() > 0;
        }

        if ($rol === "Instructor") {
            $sql = "SELECT COUNT(*)
                    FROM cursos
                    WHERE id_curso = :curso
                      AND id_instructor = :usuario
                      AND estatus = 1";

        } elseif ($rol === "Estudiante") {
            $sql = "SELECT COUNT(*)
                    FROM inscripciones i
                    INNER JOIN cursos c
                        ON c.id_curso = i.id_curso
                    WHERE i.id_curso = :curso
                      AND i.id_estudiante = :usuario
                      AND i.estatus = 'Activa'
                      AND c.estatus = 1";

        } else {
            return false;
        }

        $consulta = $this->conexion->prepare($sql);

        $consulta->execute([
            "curso" => $idCurso,
            "usuario" => $idUsuario
        ]);

        return (int) $consulta->fetchColumn() > 0;
    }

    /**
     * Obtener información del curso.
     */
    public function obtenerCurso(int $idCurso): ?array
    {
        $sql = "SELECT
                    id_curso,
                    nombre_curso,
                    id_instructor
                FROM cursos
                WHERE id_curso = :curso
                LIMIT 1";

        $consulta = $this->conexion->prepare($sql);
        $consulta->execute(["curso" => $idCurso]);

        $curso = $consulta->fetch();

        return $curso ?: null;
    }

    /**
     * Obtener mensajes de un curso.
     */
    public function obtenerMensajes(int $idCurso): array
    {
        $sql = "SELECT
                    m.id_mensaje,
                    m.id_curso,
                    m.id_usuario,
                    m.mensaje,
                    m.fecha_mensaje,
                    m.eliminado,
                    m.eliminado_por,
                    m.fecha_eliminacion,
                    u.nombre,
                    u.apellidos,
                    u.foto
                FROM mensajes_chat m
                INNER JOIN usuarios u
                    ON u.id_usuario = m.id_usuario
                WHERE m.id_curso = :curso
                ORDER BY m.fecha_mensaje ASC,
                        m.id_mensaje ASC
                LIMIT 300";

        $consulta = $this->conexion->prepare($sql);

        $consulta->execute([
            "curso" => $idCurso
        ]);

        return $consulta->fetchAll();
    }

    /**
     * Registrar un mensaje.
     */
    public function enviarMensaje(
        int $idCurso,
        int $idUsuario,
        string $mensaje
    ): bool {

        $sql = "INSERT INTO mensajes_chat
                (id_curso, id_usuario, mensaje)
                VALUES
                (:curso, :usuario, :mensaje)";

        $consulta = $this->conexion->prepare($sql);

        return $consulta->execute([
            "curso" => $idCurso,
            "usuario" => $idUsuario,
            "mensaje" => $mensaje
        ]);
    }

    /**
     * Eliminar lógicamente un mensaje.
     * La autorización de administrador también se valida
     * obligatoriamente desde el controlador.
     */
    public function eliminarMensaje(
        int $idMensaje,
        int $idCurso,
        int $idAdministrador
    ): bool {

        $sql = "UPDATE mensajes_chat
                SET
                    eliminado = 1,
                    eliminado_por = :administrador,
                    fecha_eliminacion = NOW()
                WHERE id_mensaje = :mensaje
                AND id_curso = :curso
                AND eliminado = 0";

        $consulta = $this->conexion->prepare($sql);

        $consulta->execute([
            "administrador" => $idAdministrador,
            "mensaje" => $idMensaje,
            "curso" => $idCurso
        ]);

        return $consulta->rowCount() > 0;
    }
}
