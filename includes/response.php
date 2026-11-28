<?php
declare(strict_types=1);

namespace PhoneApi;

class Response
{
    /**
     * Send standard JSON response with secure headers.
     *
     * @param array<string, mixed> $payload
     */
    public static function json(array $payload, int $statusCode = 200, array $headers = []): void
    {
        http_response_code($statusCode);

        // Security and caching headers
        header('Content-Type: application/json; charset=UTF-8');
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: DENY');
        header('X-XSS-Protection: 1; mode=block');
        header('Referrer-Policy: no-referrer');
        header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
        header('Access-Control-Allow-Origin: ' . Config::getCorsOrigin());
        header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type, Authorization, X-API-KEY');

        foreach ($headers as $name => $value) {
            header("{$name}: {$value}");
        }

        echo json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        exit;
    }

    /**
     * Send success JSON response.
     *
     * @param mixed $data
     * @param array<string, mixed> $meta
     */
    public static function success(mixed $data, array $meta = [], int $statusCode = 200): void
    {
        $response = ['success' => true];
        if (!empty($meta)) {
            $response['meta'] = $meta;
        }
        $response['data'] = $data;

        self::json($response, $statusCode);
    }

    /**
     * Send structured error JSON response.
     */
    public static function error(string $message, int $statusCode = 400, ?string $code = null, array $details = []): void
    {
        $response = [
            'success' => false,
            'error' => [
                'message' => $message,
                'code' => $code ?? (string)$statusCode,
            ]
        ];

        if (!empty($details)) {
            $response['error']['details'] = $details;
        }

        self::json($response, $statusCode);
    }
}
