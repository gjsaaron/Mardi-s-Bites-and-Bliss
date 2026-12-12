<?php
/**
 * Admin session authentication guard.
 */

require_once __DIR__ . '/response.php';

if (!function_exists('startAdminSession')) {
    /**
     * Initialize secure session settings for admin authentication.
     */
    function startAdminSession(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (isset($_SERVER['SERVER_PORT']) && (int) $_SERVER['SERVER_PORT'] === 443);

        session_name('MBB_ADMIN_SESS');
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'domain'   => '',
            'secure'   => $isHttps,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
    }
}

if (!function_exists('loginAdminSession')) {
    /**
     * Establish an authenticated admin session and regenerate the session ID.
     *
     * @param array{id:int|string, name:string, email:string} $admin
     */
    function loginAdminSession(array $admin): void
    {
        startAdminSession();
        session_regenerate_id(true);
        $_SESSION['admin'] = [
            'id'    => (int) $admin['id'],
            'name'  => (string) $admin['name'],
            'email' => (string) $admin['email'],
        ];
    }
}

if (!function_exists('logoutAdminSession')) {
    /**
     * Destroy the current admin session and expire its cookie.
     */
    function logoutAdminSession(): void
    {
        startAdminSession();
        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                $params['secure'],
                $params['httponly']
            );
        }

        session_destroy();
    }
}

if (!function_exists('getAuthenticatedAdmin')) {
    /**
     * Return the currently authenticated admin profile or null.
     *
     * @return array{id:int, name:string, email:string}|null
     */
    function getAuthenticatedAdmin(): ?array
    {
        startAdminSession();
        if (!isset($_SESSION['admin']) || !is_array($_SESSION['admin']) || empty($_SESSION['admin']['id'])) {
            return null;
        }

        return [
            'id'    => (int) $_SESSION['admin']['id'],
            'name'  => (string) ($_SESSION['admin']['name'] ?? ''),
            'email' => (string) ($_SESSION['admin']['email'] ?? ''),
        ];
    }
}

if (!function_exists('requireAdminAuth')) {
    /**
     * Require an authenticated admin session or respond with 401 Unauthorized.
     *
     * @return array{id:int, name:string, email:string}
     */
    function requireAdminAuth(): array
    {
        $admin = getAuthenticatedAdmin();
        if ($admin === null) {
            jsonError('Authentication required.', 401);
        }

        return $admin;
    }
}
