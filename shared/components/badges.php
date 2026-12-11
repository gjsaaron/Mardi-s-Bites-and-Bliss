<?php
/**
 * Reusable status badge helper.
 * Always renders visible text alongside a descriptive icon.
 */

/**
 * Return metadata for all 9 supported status badges.
 *
 * @return array<string, array{label: string, class: string, icon: string}>
 */
function get_status_badge_map(): array
{
    return [
        'pending' => ['label' => 'Pending', 'class' => 'status-badge--pending', 'icon' => 'bi-hourglass-split'],
        'awaiting-payment' => ['label' => 'Awaiting Payment', 'class' => 'status-badge--awaiting-payment', 'icon' => 'bi-wallet2'],
        'confirmed' => ['label' => 'Confirmed', 'class' => 'status-badge--confirmed', 'icon' => 'bi-check-circle'],
        'for-follow-up' => ['label' => 'For Follow-up', 'class' => 'status-badge--for-follow-up', 'icon' => 'bi-chat-dots'],
        'rescheduled' => ['label' => 'Rescheduled', 'class' => 'status-badge--rescheduled', 'icon' => 'bi-calendar-event'],
        'cancelled' => ['label' => 'Cancelled', 'class' => 'status-badge--cancelled', 'icon' => 'bi-x-circle'],
        'completed' => ['label' => 'Completed', 'class' => 'status-badge--completed', 'icon' => 'bi-award'],
        'low-stock' => ['label' => 'Low Stock', 'class' => 'status-badge--low-stock', 'icon' => 'bi-exclamation-triangle'],
        'out-of-stock' => ['label' => 'Out of Stock', 'class' => 'status-badge--out-of-stock', 'icon' => 'bi-slash-circle'],
    ];
}

/**
 * Render a status badge pill with icon and text.
 */
function render_status_badge(string $status): string
{
    $normalized = strtolower(str_replace([' ', '_'], '-', trim($status)));
    $map = get_status_badge_map();
    $meta = $map[$normalized] ?? [
        'label' => ucfirst($status),
        'class' => 'status-badge--completed',
        'icon' => 'bi-tag',
    ];

    return sprintf(
        '<span class="badge rounded-pill status-badge %s"><i class="bi %s" aria-hidden="true"></i><span>%s</span></span>',
        e($meta['class']),
        e($meta['icon']),
        e($meta['label'])
    );
}
