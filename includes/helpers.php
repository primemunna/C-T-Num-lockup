<?php
declare(strict_types=1);

namespace PhoneApi;

class Helpers
{
    /**
     * Handle incoming CORS preflight OPTIONS requests.
     */
    public static function handleCors(): void
    {
        if (isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
            header('Access-Control-Allow-Origin: ' . Config::getCorsOrigin());
            header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
            header('Access-Control-Allow-Headers: Content-Type, Authorization, X-API-KEY');
            header('Access-Control-Max-Age: 86400');
            http_response_code(204);
            exit;
        }
    }

    /**
     * Assert incoming request method.
     */
    public static function enforceMethod(string $expectedMethod): void
    {
        self::handleCors();
        $currentMethod = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        if (strtoupper($currentMethod) !== strtoupper($expectedMethod)) {
            Response::error(
                "Method {$currentMethod} not allowed. Supported method: {$expectedMethod}.",
                405,
                'METHOD_NOT_ALLOWED'
            );
        }
    }

    /**
     * Safely obtain client IP address for rate limiting.
     */
    public static function getClientIp(): string
    {
        $headers = [
            'HTTP_CF_CONNECTING_IP',
            'HTTP_X_FORWARDED_FOR',
            'HTTP_X_REAL_IP',
            'REMOTE_ADDR'
        ];

        foreach ($headers as $header) {
            if (!empty($_SERVER[$header])) {
                $ips = explode(',', $_SERVER[$header]);
                $candidate = trim($ips[0]);
                if (filter_var($candidate, FILTER_VALIDATE_IP)) {
                    return $candidate;
                }
            }
        }

        return '127.0.0.1';
    }

    /**
     * Parse and validate incoming JSON body for POST requests.
     *
     * @return array<string, mixed>
     */
    public static function getJsonInput(): array
    {
        $raw = file_get_contents('php://input');
        if (empty($raw)) {
            Response::error('Empty JSON request body.', 400, 'EMPTY_REQUEST_BODY');
        }

        try {
            $data = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
            if (!is_array($data)) {
                Response::error('JSON payload must decode to an object.', 400, 'INVALID_JSON_STRUCTURE');
            }
            return $data;
        } catch (\JsonException $e) {
            Response::error('Malformed JSON payload: ' . $e->getMessage(), 400, 'INVALID_JSON');
        }
    }
}
