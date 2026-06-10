<?php


class ApiGateway {
    // Mapa de servicio → URL base
    private array $routes = [
        'users'    => 'http://user-service/api',
        'orders'   => 'http://order-service/api',
        'payments' => 'http://payment-service/api',
    ];

    private array $log = [];

    /**
     * Enruta la petición al servicio correspondiente.
     *
     * @param string $service  'users' | 'orders' | 'payments'
     * @param string $method   'GET' | 'POST' | 'PUT' | 'DELETE'
     * @param string $path     Ej: '/users/42'
     * @param array  $body     Cuerpo JSON (para POST/PUT)
     * @return array           Respuesta del servicio o error estándar
     */
    public function route(string $service, string $method, string $path, array $body = []): array {
        if (!isset($this->routes[$service])) {
            return $this->errorResponse("Servicio '$service' no registrado.", 404);
        }

        $url   = $this->routes[$service] . $path;
        $start = microtime(true);

        $response = $this->sendRequest($method, $url, $body);

        $elapsed = round((microtime(true) - $start) * 1000, 2); // ms
        $this->writeLog($method, $service, $elapsed, $response['status']);

        return $response;
    }

    // Simula la llamada HTTP con timeout de 3 segundos
    private function sendRequest(string $method, string $url, array $body): array {
        $context = stream_context_create([
            'http' => [
                'method'        => $method,
                'timeout'       => 3,
                'header'        => "Content-Type: application/json\r\n",
                'content'       => json_encode($body),
                'ignore_errors' => true,
            ],
        ]);

        $raw = @file_get_contents($url, false, $context);

        if ($raw === false) {
            return $this->errorResponse('Servicio no disponible o timeout.', 503);
        }

        return ['status' => 200, 'data' => json_decode($raw, true)];
    }

    private function errorResponse(string $message, int $status): array {
        return ['status' => $status, 'error' => $message, 'data' => null];
    }

    // Registra cada petición: método, servicio, tiempo de respuesta, código HTTP
    private function writeLog(string $method, string $service, float $ms, int $status): void {
        $entry = sprintf(
            "[%s] %s → %s | %s ms | HTTP %d",
            date('Y-m-d H:i:s'),
            $method,
            $service,
            $ms,
            $status
        );
        $this->log[] = $entry;
        echo $entry . "\n";
    }

    public function getLogs(): array {
        return $this->log;
    }
}

// Uso
$gateway = new ApiGateway();
$gateway->route('users',     'GET',  '/users/1');
$gateway->route('orders',    'POST', '/orders', ['user_id' => 1, 'items' => []]);
$gateway->route('payments',  'GET',  '/payments/status/order_abc');
$gateway->route('inventory', 'GET',  '/items'); // servicio no registrado → error 404
