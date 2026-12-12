<?php
/**
 * Admin Authentication Service.
 * Uses mardis_admin_role ('admin') and fn_get_admin_by_email() ONLY.
 */

require_once dirname(__DIR__, 2) . '/shared/config/database.php';
require_once dirname(__DIR__, 2) . '/shared/helpers/auth_guard.php';
require_once dirname(__DIR__, 2) . '/shared/helpers/validator.php';

class AuthService
{
    /**
     * Authenticate an admin using email + bcrypt password and establish session.
     *
     * @return array{id:int, name:string, email:string}|null
     */
    public static function login(string $email, string $password): ?array
    {
        $cleanEmail = validateEmail($email, true);
        if (trim($password) === '') {
            throw new InvalidArgumentException('Password is required.');
        }

        $row = dbFetchOne('SELECT * FROM fn_get_admin_by_email($1)', [$cleanEmail], 'admin');
        if ($row === false) {
            throw new RuntimeException(getDbError() ?: 'Authentication lookup failed.');
        }

        if ($row === null || !password_verify($password, (string) $row['password_hash'])) {
            return null;
        }

        $admin = [
            'id'    => (int) $row['id'],
            'name'  => (string) $row['name'],
            'email' => (string) $row['email'],
        ];

        loginAdminSession($admin);
        return $admin;
    }

    /**
     * Terminate the current admin session.
     */
    public static function logout(): void
    {
        logoutAdminSession();
    }

    /**
     * Return the currently authenticated admin or null.
     *
     * @return array{id:int, name:string, email:string}|null
     */
    public static function me(): ?array
    {
        return getAuthenticatedAdmin();
    }
}
