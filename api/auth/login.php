<?php
/**
 * FR-06: POST /api/auth/login.php
 */

require_once dirname(__DIR__, 2) . '/shared/helpers/response.php';
require_once dirname(__DIR__, 2) . '/modules/auth/AuthService.php';

requireHttpMethod('POST');

try {
    $input = getJsonBody();
    $email = (string) ($input['email'] ?? '');
    $password = (string) ($input['password'] ?? '');

    $admin = AuthService::login($email, $password);
    if ($admin === null) {
        jsonError('Invalid email or password.', 401);
    }

    jsonSuccess(['admin' => $admin], 'Login successful.');
} catch (InvalidArgumentException $e) {
    jsonError($e->getMessage(), 422);
} catch (Throwable $e) {
    jsonError('Authentication failed.', 500);
}
