<?php
declare(strict_types=1);

namespace PhoneApi;

class Config
{
    /**
     * Retrieve configuration settings loaded from environment variables.
     */
    public static function get(string $key, mixed $default = null): mixed
    {
        $value = getenv($key);
        if ($value === false) {
            return $default;
        }

        return match (strtolower((string)$value)) {
            'true', '(true)' => true,
            'false', '(false)' => false,
            'null', '(null)' => null,
            'empty', '(empty)' => '',
            default => $value,
        };
    }

    /**
     * Get list of authorized API keys.
     *
     * @return array<int, string>
     */
    public static function getApiKeys(): array
    {
        $keys = self::get('API_KEYS', '');
        if (empty($keys)) {
            return [];
        }

        $parsed = array_map('trim', explode(',', (string)$keys));
        return array_values(array_filter($parsed, fn($k) => !empty($k)));
    }

    /**
     * Check if API key authentication is strictly required.
     */
    public static function isAuthRequired(): bool
    {
        return (bool)self::get('APP_KEY_REQUIRED', true);
    }

    /**
     * Get rate limit max requests per window.
     */
    public static function getRateLimitRequests(): int
    {
        return (int)self::get('RATE_LIMIT_REQUESTS', 60);
    }

    /**
     * Get rate limit window duration in seconds.
     */
    public static function getRateLimitWindow(): int
    {
        return (int)self::get('RATE_LIMIT_WINDOW', 60);
    }

    /**
     * Get allowed CORS origin.
     */
    public static function getCorsOrigin(): string
    {
        return (string)self::get('ALLOWED_CORS_ORIGIN', '*');
    }
}
