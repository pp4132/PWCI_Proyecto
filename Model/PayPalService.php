<?php

class PayPalService
{
    private string $clientId;
    private string $clientSecret;
    private string $baseUrl;

    public function __construct(
        string $clientId,
        string $clientSecret,
        string $mode = 'sandbox'
    ) {
        if ($clientId === '' || $clientSecret === '') {
            throw new RuntimeException(
                'Las credenciales de PayPal no están configuradas.'
            );
        }

        if (!in_array($mode, ['sandbox', 'live'], true)) {
            throw new InvalidArgumentException(
                'El modo de PayPal no es válido.'
            );
        }

        if (!extension_loaded('curl')) {
            throw new RuntimeException(
                'La extensión cURL no está habilitada.'
            );
        }

        $this->clientId = $clientId;
        $this->clientSecret = $clientSecret;

        $this->baseUrl = $mode === 'live'
            ? 'https://api-m.paypal.com'
            : 'https://api-m.sandbox.paypal.com';
    }

    private function obtenerToken(): string
    {
        $ch = curl_init(
            $this->baseUrl . '/v1/oauth2/token'
        );

        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => 'grant_type=client_credentials',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_USERPWD =>
                $this->clientId . ':' . $this->clientSecret,
            CURLOPT_HTTPAUTH => CURLAUTH_BASIC,
            CURLOPT_HTTPHEADER => [
                'Accept: application/json',
                'Accept-Language: es_MX',
                'Content-Type: application/x-www-form-urlencoded'
            ],
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2
        ]);

        $respuesta = curl_exec($ch);
        $codigo = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);

        curl_close($ch);

        if ($respuesta === false) {
            error_log('PayPal OAuth cURL: ' . $error);

            throw new RuntimeException(
                'No fue posible conectar con PayPal.'
            );
        }

        $datos = json_decode($respuesta, true);

        if (
            $codigo < 200
            || $codigo >= 300
            || !is_array($datos)
            || empty($datos['access_token'])
        ) {
            error_log('PayPal OAuth: ' . $respuesta);

            throw new RuntimeException(
                'No fue posible autenticar con PayPal.'
            );
        }

        return $datos['access_token'];
    }

    private function solicitud(
        string $metodo,
        string $endpoint,
        ?array $datos = null,
        ?string $token = null
    ): array {
        $token = $token ?? $this->obtenerToken();

        $headers = [
            'Authorization: Bearer ' . $token,
            'Accept: application/json'
        ];

        if ($datos !== null) {
            $headers[] = 'Content-Type: application/json';
        }

        $ch = curl_init(
            $this->baseUrl . $endpoint
        );

        $opciones = [
            CURLOPT_CUSTOMREQUEST => $metodo,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2
        ];

        if ($datos !== null) {
            $opciones[CURLOPT_POSTFIELDS] = json_encode(
                $datos,
                JSON_THROW_ON_ERROR
            );
        }

        curl_setopt_array($ch, $opciones);

        $respuesta = curl_exec($ch);
        $codigo = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);

        curl_close($ch);

        if ($respuesta === false) {
            error_log('PayPal cURL: ' . $error);

            throw new RuntimeException(
                'No fue posible comunicarse con PayPal.'
            );
        }

        $resultado = json_decode($respuesta, true);

        if (
            $codigo < 200
            || $codigo >= 300
            || !is_array($resultado)
        ) {
            error_log(
                'PayPal HTTP ' . $codigo . ': ' . $respuesta
            );

            throw new RuntimeException(
                'PayPal no pudo procesar la operación.'
            );
        }

        return $resultado;
    }

    public function crearOrden(
        int $idCurso,
        int $idEstudiante,
        string $nombreCurso,
        float $precio,
        string $returnUrl,
        string $cancelUrl
    ): array {
        if (
            $idCurso <= 0
            || $idEstudiante <= 0
            || trim($nombreCurso) === ''
            || $precio <= 0
            || !is_finite($precio)
            || !filter_var($returnUrl, FILTER_VALIDATE_URL)
            || !filter_var($cancelUrl, FILTER_VALIDATE_URL)
        ) {
            throw new InvalidArgumentException(
                'Los datos de la orden no son válidos.'
            );
        }

        $importe = number_format($precio, 2, '.', '');

        $datos = [
            'intent' => 'CAPTURE',

            'purchase_units' => [[
                'reference_id' => (string) $idCurso,
                'custom_id' => (string) $idEstudiante,

                'description' => $nombreCurso,

                'amount' => [
                    'currency_code' => 'MXN',
                    'value' => $importe
                ]
            ]],

            'application_context' => [
                'brand_name' => 'Plataforma de Cursos',
                'locale' => 'es-MX',
                'user_action' => 'PAY_NOW',
                'return_url' => $returnUrl,
                'cancel_url' => $cancelUrl
            ]
        ];

        $orden = $this->solicitud(
            'POST',
            '/v2/checkout/orders',
            $datos
        );

        if (empty($orden['id']) || empty($orden['links'])) {
            throw new RuntimeException(
                'PayPal devolvió una orden inválida.'
            );
        }

        foreach ($orden['links'] as $link) {
            if (($link['rel'] ?? '') === 'approve') {
                $orden['approval_url'] = $link['href'];
                return $orden;
            }
        }

        throw new RuntimeException(
            'PayPal no devolvió la URL de aprobación.'
        );
    }

    public function capturarOrden(string $orderId): array
    {
        if (trim($orderId) === '') {
            throw new InvalidArgumentException(
                'El identificador de orden no es válido.'
            );
        }

        return $this->solicitud(
            'POST',
            '/v2/checkout/orders/'
                . rawurlencode($orderId)
                . '/capture'
        );
    }

    public function obtenerOrden(string $orderId): array
    {
        if (trim($orderId) === '') {
            throw new InvalidArgumentException(
                'El identificador de orden no es válido.'
            );
        }

        return $this->solicitud(
            'GET',
            '/v2/checkout/orders/' . rawurlencode($orderId)
        );
    }

    public function verificarWebhook(
        array $headers,
        array $evento,
        string $webhookId
    ): bool {
        if (trim($webhookId) === '') {
            throw new RuntimeException(
                'El identificador del webhook no está configurado.'
            );
        }

        $campos = [
            'transmission_id',
            'transmission_time',
            'cert_url',
            'auth_algo',
            'transmission_sig'
        ];

        foreach ($campos as $campo) {
            if (
                !isset($headers[$campo])
                || trim((string) $headers[$campo]) === ''
            ) {
                return false;
            }
        }

        $datos = [
            'transmission_id' => $headers['transmission_id'],
            'transmission_time' => $headers['transmission_time'],
            'cert_url' => $headers['cert_url'],
            'auth_algo' => $headers['auth_algo'],
            'transmission_sig' => $headers['transmission_sig'],
            'webhook_id' => $webhookId,
            'webhook_event' => $evento
        ];

        $resultado = $this->solicitud(
            'POST',
            '/v1/notifications/verify-webhook-signature',
            $datos
        );

        return (
            ($resultado['verification_status'] ?? '') === 'SUCCESS'
        );
    }
}