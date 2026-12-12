<?php
/**
 * FR-06: POST /api/auth/logout.php
 */

require_once dirname(__DIR__, 2) . '/shared/helpers/response.php';
require_once dirname(__DIR__, 2) . '/modules/auth/AuthService.php';

requireHttpMethod('POST');

AuthService::logout();
jsonSuccess(['logged_out' => true], 'Logged out.');
