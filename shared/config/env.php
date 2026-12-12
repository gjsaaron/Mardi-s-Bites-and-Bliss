<?php
/**
 * Lightweight .env loader and environment accessor.
 */

if (!function_exists('loadEnv')) {
    /**
     * Load environment variables from a .env file into $_ENV, $_SERVER, and getenv().
     */
    function loadEnv(?string $envFile = null): void
    {
        static $loaded = false;
        if ($loaded && $envFile === null) {
            return;
        }

        $path = $envFile ?? dirname(__DIR__, 2) . '/.env';
        if ($envFile === null) {
            $loaded = true;
        }

        if (!is_file($path) || !is_readable($path)) {
            return;
        }

        $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if ($lines === false) {
            return;
        }

        foreach ($lines as $line) {
            $trimmed = trim($line);
            if ($trimmed === '' || str_starts_with($trimmed, '#')) {
                continue;
            }

            if (str_starts_with($trimmed, 'export ')) {
                $trimmed = trim(substr($trimmed, 7));
            }

            $eqPos = strpos($trimmed, '=');
            if ($eqPos === false) {
                continue;
            }

            $key = trim(substr($trimmed, 0, $eqPos));
            if ($key === '') {
                continue;
            }

            $rawValue = trim(substr($trimmed, $eqPos + 1));
            $value = parseEnvValue($rawValue);

            if (getenv($key) === false && !array_key_exists($key, $_ENV)) {
                putenv("{$key}={$value}");
                $_ENV[$key] = $value;
                $_SERVER[$key] = $value;
            }
        }
    }
}

if (!function_exists('parseEnvValue')) {
    /**
     * Parse quoted or unquoted .env values, stripping inline comments when unquoted.
     */
    function parseEnvValue(string $raw): string
    {
        $len = strlen($raw);
        if ($len >= 2) {
            $first = $raw[0];
            $last = $raw[$len - 1];
            if (($first === '"' && $last === '"') || ($first === "'" && $last === "'")) {
                $inner = substr($raw, 1, -1);
                if ($first === '"') {
                    $inner = str_replace(['\\n', '\\r', '\\t', '\\"', '\\\\'], ["\n", "\r", "\t", '"', '\\'], $inner);
                }
                return $inner;
            }
        }

        $commentPos = strpos($raw, ' #');
        if ($commentPos !== false) {
            $raw = substr($raw, 0, $commentPos);
        }

        return trim($raw);
    }
}

if (!function_exists('env')) {
    /**
     * Retrieve an environment variable with a default fallback.
     */
    function env(string $key, ?string $default = null): ?string
    {
        if (array_key_exists($key, $_ENV)) {
            return (string) $_ENV[$key];
        }
        if (array_key_exists($key, $_SERVER)) {
            return (string) $_SERVER[$key];
        }
        $val = getenv($key);
        if ($val !== false) {
            return (string) $val;
        }
        return $default;
    }
}

loadEnv();
