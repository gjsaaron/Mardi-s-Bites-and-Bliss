<?php
/**
 * Reusable formatting and UI helper functions.
 */

/**
 * Escape HTML entities safely for output.
 */
function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

/**
 * Format a numeric amount in Philippine Pesos (₱).
 */
function format_peso(float|int $amount, int $decimals = 0): string
{
    return CURRENCY_SYMBOL . number_format((float) $amount, $decimals, '.', ',');
}

/**
 * Format a date string into a friendly readable format (e.g., Dec 12, 2026).
 */
function format_date(string $dateString, string $format = 'M j, Y'): string
{
    $timestamp = strtotime($dateString);
    if ($timestamp === false) {
        return e($dateString);
    }

    return date($format, $timestamp);
}

/**
 * Format a 24h or time string into 12-hour format (e.g., 5:00 PM).
 */
function format_time(string $timeString): string
{
    $timestamp = strtotime($timeString);
    if ($timestamp === false) {
        return e($timeString);
    }

    return date('g:i A', $timestamp);
}

/**
 * Format a guest count range (e.g., "Serves 30–50 guests").
 */
function format_guest_range(int $minGuests, int $maxGuests): string
{
    return sprintf('Serves %d–%d guests', $minGuests, $maxGuests);
}

/**
 * Return 'active' if the current page key matches, for navigation links.
 */
function nav_active(string $currentPage, string $targetPage): string
{
    return $currentPage === $targetPage ? 'active' : '';
}

/**
 * Return aria-current="page" if the current page key matches.
 */
function nav_aria_current(string $currentPage, string $targetPage): string
{
    return $currentPage === $targetPage ? 'aria-current="page"' : '';
}
