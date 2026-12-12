<?php
/**
 * Admin Master Calendar & Daily Capacity Service.
 * Uses mardis_admin_role ('admin') ONLY.
 */

require_once dirname(__DIR__, 2) . '/shared/config/database.php';
require_once dirname(__DIR__, 2) . '/shared/helpers/validator.php';

class CalendarService
{
    /**
     * Fetch full month calendar with capacity overrides and non-cancelled events.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function getAdminCalendar(int $year, int $month): array
    {
        if ($year < 2000 || $year > 2100) {
            throw new InvalidArgumentException('Year must be between 2000 and 2100.');
        }
        if ($month < 1 || $month > 12) {
            throw new InvalidArgumentException('Month must be between 1 and 12.');
        }

        $rows = dbFetchAll('SELECT * FROM fn_get_admin_calendar($1, $2)', [$year, $month], 'admin');
        if ($rows === false) {
            throw new RuntimeException(getDbError() ?: 'Failed to load admin calendar.');
        }

        return array_map(static function (array $row): array {
            $events = json_decode((string) ($row['events'] ?? '[]'), true);
            return [
                'date'            => (string) $row['calendar_date'],
                'max_events'      => (int) $row['max_events'],
                'capacity_note'   => $row['capacity_note'] !== null ? (string) $row['capacity_note'] : null,
                'confirmed_count' => (int) $row['confirmed_count'],
                'pending_count'   => (int) $row['pending_count'],
                'events'          => is_array($events) ? $events : [],
            ];
        }, $rows);
    }

    /**
     * Set or override daily event capacity (0 = blocked date).
     *
     * @return array{calendar_date:string, max_events:int, note:?string}
     */
    public static function setDailyCapacity(string $calendarDate, mixed $maxEvents, ?string $note, int $adminId): array
    {
        $validDate = validateDate($calendarDate, 'Calendar date');
        if (is_bool($maxEvents) || is_array($maxEvents) || filter_var($maxEvents, FILTER_VALIDATE_INT) === false) {
            throw new InvalidArgumentException('max_events must be an integer >= 0.');
        }
        $maxInt = (int) $maxEvents;
        if ($maxInt < 0) {
            throw new InvalidArgumentException('max_events must be 0 or greater.');
        }

        $cleanNote = $note !== null && trim($note) !== '' ? trim($note) : null;

        $res = dbCallProcedure(
            'CALL sp_set_daily_capacity($1, $2, $3, $4)',
            [$validDate, $maxInt, $cleanNote, $adminId],
            'admin'
        );

        if ($res === false) {
            throw new RuntimeException(getDbError() ?: 'Failed to update daily capacity.');
        }

        return [
            'calendar_date' => $validDate,
            'max_events'    => $maxInt,
            'note'          => $cleanNote,
        ];
    }
}
