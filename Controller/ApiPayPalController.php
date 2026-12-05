<?php

require_once __DIR__ . '/../Model/ENV.php';
require_once __DIR__ . '/../Model/Curso.php';
require_once __DIR__ . '/../Model/Pago.php';
require_once __DIR__ . '/../Model/Usuario.php';
require_once __DIR__ . '/../Model/PayPalService.php';

class ApiPayPalController
{
    private Curso $cursoModel;
    private Pago $pagoModel;
    private Usuario $usuarioModel;
    private PayPalService $paypal;
    private string $baseUrl;

    public function __construct(PDO $conexion)
    {
        Env::cargar(__DIR__ . '/../.env');

        $this->cursoModel = new Curso($conexion);
        $this->pagoModel = new Pago($conexion);
        $this->usuarioModel = new Usuario($conexion);

        $clientId = $_ENV['PAYPAL_CLIENT_ID'] ?? '';
        $clientSecret = $_ENV['PAYPAL_CLIENT_SECRET'] ?? '';
        $mode = $_ENV['PAYPAL_MODE'] ?? 'sandbox';
        $this->baseUrl = rtrim(
            $_ENV['APP_BASE_URL'] ?? '',
            '/'
        );

        if ($this->baseUrl === '') {
            throw new RuntimeException(
                'La URL base de la aplicación no está configurada.'
            );
        }

        $this->paypal = new PayPalService(
            $clientId,
            $clientSecret,
            $mode
        );
    }

    public function crearOrden(
        int $idEstudiante,
        int $idCurso
    ): array {
        if ($idEstudiante <= 0 || $idCurso <= 0) {
            throw new InvalidArgumentException(
                'Los identificadores no son válidos.'
            );
        }

        $usuario = $this->usuarioModel->obtenerPorId(
            $idEstudiante
        );

        if (
            !$usuario
            || $usuario['estatus'] !== 'Activo'
        ) {
            throw new RuntimeException(
                'El usuario no está disponible para realizar compras.'
            );
        }

        $curso = $this->cursoModel->obtenerParaCompra(
            $idCurso
        );

        if (!$curso) {
            throw new RuntimeException(
                'El curso no existe o no está disponible.'
            );
        }

        if (
            $this->cursoModel->estudianteInscrito(
                $idEstudiante,
                $idCurso
            )
        ) {
            throw new RuntimeException(
                'Ya estás inscrito en este curso.'
            );
        }

        $precio = (float) $curso['precio_curso'];

        if ($precio <= 0 || !is_finite($precio)) {
            throw new RuntimeException(
                'El precio del curso no es válido.'
            );
        }

        $returnUrl = $this->baseUrl
            . '/Controller/PayPalRetornoController.php';

        $cancelUrl = $this->baseUrl
            . '/View/Public/CursoPreambulo.php?id='
            . $idCurso
            . '&pago=cancelado';

        $orden = $this->paypal->crearOrden(
            $idCurso,
            $idEstudiante,
            $curso['nombre_curso'],
            $precio,
            $returnUrl,
            $cancelUrl
        );

        // Registrar la orden antes de enviar al estudiante
        // a PayPal. Así podremos comprobar su propietario
        // cuando PayPal lo devuelva a nuestra aplicación.
        $this->pagoModel->crearPendientePayPal(
            $idEstudiante,
            $idCurso,
            $precio,
            $orden['id']
        );

        return [
            'success' => true,
            'approval_url' => $orden['approval_url'],
            'order_id' => $orden['id']
        ];
    }
}