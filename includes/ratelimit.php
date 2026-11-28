<?php
declare(strict_types=1);

namespace PhoneApi;

class RateLimit
{
    private static string $storageFile = __DIR__ . '/../storage/rate_limits.json';

    /**
     * Check and enforce rate limiting per client IP.
     */
    public static function check(): void
    {
        $maxRequests = Config::getRateLimitRequests();
        $windowSeconds = Config::getRateLimitWindow();

        if ($maxRequests <= 0 || $windowSeconds <= 0) {
            return;
        }

        $clientIp = Helpers::getClientIp();
        $ipHash = hash('sha256', $clientIp);
        $currentTime = time();

        $storageDir = dirname(self::$storageFile);
        if (!is_dir($storageDir)) {
            @mkdir($storageDir, 0775, true);
        }

        $lockFile = fopen(self::$storageFile . '.lock', 'c+');
        if (!$lockFile || !flock($lockFile, LOCK_EX)) {
            return; // Fallback safely if locking fails
        }

        $data = [];
        if (file_exists(self::$storageFile)) {
            $content = @file_get_contents(self::$storageFile);
            if ($content !== false) {
                $data = json_decode($content, true) ?: [];
            }
        }

        // Prune expired buckets
        foreach ($data as $ip => $record) {
            if ($currentTime - $record['start_time'] > $windowSeconds) {
                unset($data[$ip]);
            }
        }

        if (!isset($data[$ipHash])) {
            $data[$ipHash] = [
                'count' => 1,
                'start_time' => $currentTime
            ];
            $currentCount = 1;
            $timeRemaining = $windowSeconds;
        } else {
            $elapsed = $currentTime - $data[$ipHash]['start_time'];
            if ($elapsed > $windowSeconds) {
                $data[$ipHash] = [
                    'count' => 1,
                    'start_time' => $currentTime
                ];
                $currentCount = 1;
                $timeRemaining = $windowSeconds;
            } else {
                $data[$ipHash]['count']++;
                $currentCount = $data[$ipHash]['count'];
                $timeRemaining = $windowSeconds - $elapsed;
            }
        }

        @file_put_contents(self::$storageFile, json_encode($data));
        flock($lockFile, LOCK_UN);
        fclose($lockFile);

        header("X-RateLimit-Limit: {$maxRequests}");
        header("X-RateLimit-Remaining: " . max(0, $maxRequests - $currentCount));
        header("X-RateLimit-Reset: " . ($currentTime + $timeRemaining));

        if ($currentCount > $maxRequests) {
            Response::error(
                "Rate limit exceeded. Maximum {$maxRequests} requests per {$windowSeconds} seconds allowed.",
                429,
                'RATE_LIMIT_EXCEEDED',
                ['retry_after_seconds' => $timeRemaining]
            );
        }
    }
}
