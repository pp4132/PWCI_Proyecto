<?php
class Pago
{
    private PDO $conexion;

    public function __construct(PDO $conexion)
    {
        $this->conexion = $conexion;
    }

   
public function crearPendiente(
    int $idEstudiante,
    int $idCurso,
    float $monto,
    string $sessionId
): void {

    if (
        $idEstudiante <= 0
        || $idCurso <= 0
        || $monto <= 0
        || !is_finite($monto)
        || trim($sessionId) === ''
    ) {
        throw new InvalidArgumentException(
            'Los datos del pago no son válidos.'
        );
    }

    $sql = "INSERT INTO pagos (
                id_estudiante,
                id_curso,
                monto,
                metodo_pago,
                estado_pago,
                referencia_pago,
                stripe_session_id
            ) VALUES (
                :estudiante,
                :curso,
                :monto,
                'Stripe Checkout',
                'Pendiente',
                :referencia,
                :session
            )";

    $stmt = $this->conexion->prepare($sql);

    $stmt->execute([
        'estudiante' => $idEstudiante,
        'curso' => $idCurso,
        'monto' => number_format($monto, 2, '.', ''),
        'referencia' => $sessionId,
        'session' => $sessionId
    ]);
}


    /**
     * Confirma un pago e inscribe al estudiante.
     * Debe llamarse solo después de validar el webhook
     * y verificar que Stripe confirma el pago.
     */
    public function confirmarPago(
        string $sessionId,
        int $idEstudiante,
        int $idCurso,
        int $importeCentavos,
        string $moneda
    ): void {
        if (
            $sessionId === ''
            || $idEstudiante <= 0
            || $idCurso <= 0
            || $importeCentavos <= 0
            || strtolower($moneda) !== 'mxn'
        ) {
            throw new RuntimeException(
                'Los datos del pago no son válidos.'
            );
        }

        $this->conexion->beginTransaction();

        try {
            // Bloquear el pago para evitar dos confirmaciones
            // concurrentes de la misma sesión.
            $sql = "SELECT
                id_pago,
                id_estudiante,
                id_curso,
                monto,
                estado_pago,
                stripe_session_id
            FROM pagos
            WHERE referencia_pago = :referencia
            LIMIT 1
            FOR UPDATE";

            $stmt = $this->conexion->prepare($sql);
            $stmt->execute(['referencia' => $sessionId]);

            $pago = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$pago) {
                throw new RuntimeException(
                    'No existe un pago asociado a esta sesión.'
                );
            }

            if (
                $pago['stripe_session_id'] !== null
                && $pago['stripe_session_id'] !== $sessionId
            ) {
                throw new RuntimeException(
                    'El identificador de sesión no coincide.'
                );
            }

            if (
                (int) $pago['id_estudiante'] !== $idEstudiante
                || (int) $pago['id_curso'] !== $idCurso
            ) {
                throw new RuntimeException(
                    'La sesión no corresponde al estudiante y curso.'
                );
            }

            // Comparar en centavos para evitar errores de flotantes.
            $montoRegistrado = (int) round(
                (float) $pago['monto'] * 100
            );

            if ($montoRegistrado !== $importeCentavos) {
                throw new RuntimeException(
                    'El importe confirmado no coincide con el pago.'
                );
            }

            if ($pago['estado_pago'] === 'Completado') {
                // Un evento repetido no debe duplicar la inscripción.
                $this->conexion->commit();
                return;
            }

            if ($pago['estado_pago'] !== 'Pendiente') {
                throw new RuntimeException(
                    'El pago no se encuentra pendiente.'
                );
            }

            $actualizar = $this->conexion->prepare(
                "UPDATE pagos
                 SET estado_pago = 'Completado'
                 WHERE id_pago = :id_pago
                   AND estado_pago = 'Pendiente'"
            );

            $actualizar->execute([
                'id_pago' => $pago['id_pago']
            ]);

            // La restricción UNIQUE de inscripciones impide duplicados.
            $inscripcion = $this->conexion->prepare(
                "INSERT INTO inscripciones (
                    id_estudiante,
                    id_curso,
                    estatus,
                    progreso
                ) VALUES (
                    :estudiante,
                    :curso,
                    'Activa',
                    0
                )
                ON DUPLICATE KEY UPDATE
                    estatus = 'Activa',
                    fecha_terminacion = NULL"
            );

            $inscripcion->execute([
                'estudiante' => $idEstudiante,
                'curso' => $idCurso
            ]);

            $this->conexion->commit();

        } catch (Throwable $e) {
            if ($this->conexion->inTransaction()) {
                $this->conexion->rollBack();
            }

            throw $e;
        }
    }

    public function marcarFallido(string $sessionId): void
    {
        $sql = "UPDATE pagos
                SET estado_pago = 'Fallido'
                WHERE referencia_pago = :referencia
                  AND estado_pago = 'Pendiente'";

        $stmt = $this->conexion->prepare($sql);
        $stmt->execute(['referencia' => $sessionId]);
    }


/**
 * Obtiene el resumen de ventas e ingresos de un instructor.
 */
public function obtenerResumenInstructor(int $idInstructor): array
{
    $sql = "
        SELECT
            COUNT(p.id_pago) AS total_ventas,

            COALESCE(SUM(p.monto), 0) AS ingresos_totales,

            COALESCE(
                SUM(
                    CASE
                        WHEN YEAR(p.fecha_pago) = YEAR(CURDATE())
                        AND MONTH(p.fecha_pago) = MONTH(CURDATE())
                        THEN p.monto
                        ELSE 0
                    END
                ),
                0
            ) AS ingresos_mes,

            COUNT(
                CASE
                    WHEN YEAR(p.fecha_pago) = YEAR(CURDATE())
                    AND MONTH(p.fecha_pago) = MONTH(CURDATE())
                    THEN p.id_pago
                END
            ) AS ventas_mes,

            COALESCE(
                SUM(
                    CASE
                        WHEN p.fecha_pago >= DATE_FORMAT(
                            DATE_SUB(CURDATE(), INTERVAL 1 MONTH),
                            '%Y-%m-01'
                        )
                        AND p.fecha_pago < DATE_FORMAT(
                            CURDATE(),
                            '%Y-%m-01'
                        )
                        THEN p.monto
                        ELSE 0
                    END
                ),
                0
            ) AS ingresos_mes_anterior

        FROM pagos p

        INNER JOIN cursos c
            ON c.id_curso = p.id_curso

        WHERE c.id_instructor = :idInstructor
        AND p.estado_pago = 'Completado'
    ";

    $stmt = $this->conexion->prepare($sql);

    $stmt->execute([
        'idInstructor' => $idInstructor
    ]);

    return $stmt->fetch() ?: [];
}

/**
 * Obtiene las últimas 10 ventas de los cursos del instructor.
 */
public function obtenerVentasRecientes(int $idInstructor): array
{
    $sql = "
        SELECT
            p.id_pago,
            p.monto,
            p.fecha_pago,
            p.estado_pago,
            p.metodo_pago,

            c.id_curso,
            c.nombre_curso,

            u.id_usuario,
            u.nombre,
            u.apellidos

        FROM pagos p

        INNER JOIN cursos c
            ON c.id_curso = p.id_curso

        INNER JOIN usuarios u
            ON u.id_usuario = p.id_estudiante

        WHERE c.id_instructor = :idInstructor

        ORDER BY
            p.fecha_pago DESC,
            p.id_pago DESC

        LIMIT 10
    ";

    $stmt = $this->conexion->prepare($sql);

    $stmt->execute([
        'idInstructor' => $idInstructor
    ]);

    return $stmt->fetchAll();
}

/**
 * Obtiene los cinco cursos con más ventas completadas.
 */
public function obtenerRankingCursos(int $idInstructor): array
{
    $sql = "
        SELECT
            c.id_curso,
            c.nombre_curso,
            c.imagen_url,

            COUNT(p.id_pago) AS total_ventas,

            COALESCE(SUM(p.monto), 0) AS ingresos

        FROM cursos c

        INNER JOIN pagos p
            ON p.id_curso = c.id_curso

        WHERE c.id_instructor = :idInstructor
        AND p.estado_pago = 'Completado'

        GROUP BY
            c.id_curso,
            c.nombre_curso,
            c.imagen_url

        ORDER BY
            total_ventas DESC,
            ingresos DESC

        LIMIT 5
    ";

    $stmt = $this->conexion->prepare($sql);

    $stmt->execute([
        'idInstructor' => $idInstructor
    ]);

    return $stmt->fetchAll();
}

/**
 * Obtiene los ingresos por mes de los últimos 12 meses.
 */
public function obtenerIngresosUltimos12Meses(int $idInstructor): array
{
    $sql = "
        SELECT
            DATE_FORMAT(
                p.fecha_pago,
                '%Y-%m'
            ) AS periodo,

            COALESCE(SUM(p.monto), 0) AS ingresos

        FROM pagos p

        INNER JOIN cursos c
            ON c.id_curso = p.id_curso

        WHERE c.id_instructor = :idInstructor

        AND p.estado_pago = 'Completado'

        AND p.fecha_pago >= DATE_FORMAT(
            DATE_SUB(CURDATE(), INTERVAL 11 MONTH),
            '%Y-%m-01'
        )

        AND p.fecha_pago < DATE_FORMAT(
            DATE_ADD(CURDATE(), INTERVAL 1 MONTH),
            '%Y-%m-01'
        )

        GROUP BY DATE_FORMAT(
            p.fecha_pago,
            '%Y-%m'
        )

        ORDER BY periodo ASC
    ";

    $stmt = $this->conexion->prepare($sql);

    $stmt->execute([
        'idInstructor' => $idInstructor
    ]);

    return $stmt->fetchAll();
}

}
