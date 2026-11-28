<?php
declare(strict_types=1);

namespace PhoneApi;

class Auth
{
    /**
     * Authenticate request using X-API-KEY header or Bearer Token.
     */
    public static function authenticate(): void
    {
        if (!Config::isAuthRequired()) {
            return;
        }

        $allowedKeys = Config::getApiKeys();
        if (empty($allowedKeys)) {
            // If authentication is required but no keys are configured, lock down
            Response::error('Server authentication is not configured.', 500, 'AUTH_CONFIG_ERROR');
        }

        $providedKey = self::extractApiKey();

        if (empty($providedKey)) {
            Response::error(
                'Missing API Key. Provide it via X-API-KEY header or Authorization: Bearer <key>',
                401,
                'UNAUTHORIZED'
            );
        }

        $isValid = false;
        foreach ($allowedKeys as $validKey) {
            if (hash_equals($validKey, $providedKey)) {
                $isValid = true;
                break;
            }
        }

        if (!$isValid) {
            Response::error('Invalid API Key provided.', 403, 'FORBIDDEN');
        }
    }

    /**
     * Extract key from headers or query fallback.
     */
    private static function extractApiKey(): ?string
    {
        // 1. Check custom Header X-API-KEY
        if (!empty($_SERVER['HTTP_X_API_KEY'])) {
            return trim($_SERVER['HTTP_X_API_KEY']);
        }

        // 2. Check Authorization Bearer header
        $authHeader = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';
        if (preg_match('/Bearer\s+(\S+)/i', $authHeader, $matches)) {
            return trim($matches[1]);
        }

        // 3. Fallback: check query parameter ?api_key=
        if (!empty($_GET['api_key']) && is_string($_GET['api_key'])) {
            return trim($_GET['api_key']);
        }

        return null;
    }
}
