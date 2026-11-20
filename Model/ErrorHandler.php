
<?php

class ErrorHandler
{
    /**
     * Manejo centralizado de errores.
     */
    public static function handle(
        Throwable $e,
        string $operacion = 'Operación no identificada',
        bool $json = false
    ): void {

        // Registrar error completo en el log
        error_log(
            "[" . date('Y-m-d H:i:s') . "] " .
            "OPERACIÓN: {$operacion} | " .
            "ERROR: {$e->getMessage()} | " .
            "ARCHIVO: {$e->getFile()} | " .
            "LÍNEA: {$e->getLine()}"
        );
        

        // Detectar si es un error PDO
        $codigo = $e instanceof PDOException
            ? $e->getCode()
            : $e->getCode();

        $mensaje = $e->getMessage();

        if ($json) {
            http_response_code(500);
            echo json_encode([
                'success' => false,
                'error' => true,
                'operacion' => $operacion,
                'message' => 'Ocurrió un error al procesar la solicitud.',
                'detalle' => $mensaje,
                'codigo' => $codigo,
                'archivo' => basename($e->getFile()),
                'linea' => $e->getLine()
            ], JSON_UNESCAPED_UNICODE);

            exit;
        }

        // Mostrar plantilla visual
        http_response_code(500);

        ?>
        <!DOCTYPE html>
        <html lang="es">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>Error del sistema</title>

            <style>
                body {
                    font-family: Arial, sans-serif;
                    background: #f4f6f9;
                    padding: 40px;
                }

                .error-container {
                    max-width: 700px;
                    margin: auto;
                    background: white;
                    padding: 30px;
                    border-radius: 12px;
                    box-shadow: 0 4px 15px rgba(0,0,0,.08);
                }

                h2 { color: #dc3545; }

                .detail {
                    background: #f8f9fa;
                    padding: 15px;
                    border-radius: 8px;
                    margin-top: 15px;
                    overflow-wrap: anywhere;
                }

                .label {
                    font-weight: bold;
                    color: #333;
                }

                pre {
                    white-space: pre-wrap;
                    overflow-wrap: anywhere;
                }
            </style>
        </head>

        <body>

        <div class="error-container">

            <h2>¡Ocurrió un error!</h2>

            <p>No fue posible completar la operación solicitada.</p>

            <div class="detail">
                <p><span class="label">Operación:</span>
                    <?= htmlspecialchars($operacion) ?></p>

                <p><span class="label">Error:</span>
                    <?= htmlspecialchars($mensaje) ?></p>

                <p><span class="label">Código:</span>
                    <?= htmlspecialchars((string)$codigo) ?></p>

                <p><span class="label">Archivo:</span>
                    <?= htmlspecialchars($e->getFile()) ?></p>

                <p><span class="label">Línea:</span>
                    <?= $e->getLine() ?></p>
            </div>

        </div>

        </body>
        </html>
        <?php

        exit;
    }
}
