<?php
/**
 * FR-06: GET /api/auth/me.php
 */

require_once dirname(__DIR__, 2) . '/shared/helpers/response.php';
require_once dirname(__DIR__, 2) . '/shared/helpers/auth_guard.php';

requireHttpMethod('GET');

$admin = requireAdminAuth();
jsonSuccess(['admin' => $admin], 'Authenticated.');
