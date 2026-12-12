<?php
/**
 * Standard JSON API response and request helpers.
 */

if (!function_exists('jsonSuccess')) {
    /**
     * Emit a standard success JSON envelope and terminate execution.
     */
    function jsonSuccess(mixed $data = null, string $message = '', int $statusCode = 200): never
    {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
        header('X-Content-Type-Options: nosniff');

        echo json_encode([
            'success' => true,
            'data'    => $data,
            'message' => $message,
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }
}

if (!function_exists('jsonError')) {
    /**
     * Emit a standard error JSON envelope and terminate execution.
     */
    function jsonError(string $error, int $statusCode = 400, ?array $details = null): never
    {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
        header('X-Content-Type-Options: nosniff');

        $payload = [
            'success' => false,
            'error'   => $error,
        ];
        if ($details !== null) {
            $payload['details'] = $details;
        }

        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }
}

if (!function_exists('requireHttpMethod')) {
    /**
     * Enforce allowed HTTP method(s) or respond with 405 Method Not Allowed.
     *
     * @param string|array<int, string> $allowedMethods
     */
    function requireHttpMethod(string|array $allowedMethods): void
    {
        $methods = is_array($allowedMethods) ? $allowedMethods : [$allowedMethods];
        $methods = array_map('strtoupper', $methods);
        $current = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');

        if (!in_array($current, $methods, true)) {
            header('Allow: ' . implode(', ', $methods));
            jsonError('Method not allowed.', 405);
        }
    }
}

if (!function_exists('getJsonBody')) {
    /**
     * Decode the JSON request body into an associative array.
     *
     * @return array<string, mixed>
     */
    function getJsonBody(): array
    {
        $raw = file_get_contents('php://input');
        if ($raw === false || trim($raw) === '') {
            return [];
        }

        $decoded = json_decode($raw, true);
        if (json_last_error() !== JSON_ERROR_NONE || !is_array($decoded)) {
            jsonError('Invalid JSON request body.', 400);
        }

        return $decoded;
    }
}
