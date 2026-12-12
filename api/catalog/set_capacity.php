<?php
/**
 * FR-07: POST /api/catalog/set_capacity.php
 */

require_once dirname(__DIR__, 2) . '/shared/helpers/response.php';
require_once dirname(__DIR__, 2) . '/shared/helpers/auth_guard.php';
require_once dirname(__DIR__, 2) . '/modules/bookings/CalendarService.php';

requireHttpMethod('POST');
$admin = requireAdminAuth();

try {
    $input = getJsonBody();
    $date = (string) ($input['calendar_date'] ?? '');
    $maxEvents = $input['max_events'] ?? null;
    $note = isset($input['note']) ? (string) $input['note'] : null;

    $result = CalendarService::setDailyCapacity($date, $maxEvents, $note, $admin['id']);
    jsonSuccess($result, 'Daily capacity updated.');
} catch (InvalidArgumentException $e) {
    jsonError($e->getMessage(), 422);
} catch (RuntimeException $e) {
    jsonError($e->getMessage(), 409);
} catch (Throwable $e) {
    jsonError('Failed to update daily capacity.', 500);
}
