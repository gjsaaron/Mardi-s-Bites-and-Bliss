<?php
/**
 * Reusable data state components: loading skeleton, empty state, and error state.
 */

/**
 * Render a loading skeleton card.
 */
function render_loading_state(string $label = 'Loading records...'): string
{
    return sprintf(
        '<div class="card brand-card rounded-4 shadow-sm p-4" role="status" aria-label="%s">
            <div class="d-flex align-items-center gap-2 text-muted-brand small mb-3">
                <span class="spinner-border spinner-border-sm" aria-hidden="true"></span>
                <span>%s</span>
            </div>
            <div class="skeleton-block skeleton-w-40 mb-3"></div>
            <div class="skeleton-block skeleton-w-100 mb-2"></div>
            <div class="skeleton-block skeleton-w-80 mb-2"></div>
            <div class="skeleton-block skeleton-w-60"></div>
        </div>',
        e($label),
        e($label)
    );
}

/**
 * Render an empty state panel with optional CTA button.
 */
function render_empty_state(
    string $title,
    string $message,
    string $icon = 'bi-inbox',
    ?string $ctaLabel = null,
    ?string $ctaHref = null
): string {
    $ctaHtml = '';
    if ($ctaLabel !== null && $ctaHref !== null) {
        $ctaHtml = sprintf(
            '<a class="btn btn-brand mt-3" href="%s">%s</a>',
            e($ctaHref),
            e($ctaLabel)
        );
    }

    return sprintf(
        '<div class="state-panel">
            <div class="state-panel-icon"><i class="bi %s" aria-hidden="true"></i></div>
            <h3 class="h5 mb-2">%s</h3>
            <p class="text-muted-brand mb-0 state-panel-message">%s</p>
            %s
        </div>',
        e($icon),
        e($title),
        e($message),
        $ctaHtml
    );
}

/**
 * Render an error state panel with optional retry button.
 */
function render_error_state(
    string $title = 'Something went wrong',
    string $message = 'We could not load this section right now. Please try again.',
    string $retryActionAttr = ''
): string {
    $retryBtn = $retryActionAttr !== ''
        ? sprintf('<button type="button" class="btn btn-brand-outline mt-3" %s><i class="bi bi-arrow-clockwise" aria-hidden="true"></i><span>Try Again</span></button>', $retryActionAttr)
        : '';

    return sprintf(
        '<div class="state-panel state-panel--error" role="alert">
            <div class="state-panel-icon"><i class="bi bi-exclamation-octagon" aria-hidden="true"></i></div>
            <h3 class="h5 mb-2">%s</h3>
            <p class="text-muted-brand mb-0 state-panel-message">%s</p>
            %s
        </div>',
        e($title),
        e($message),
        $retryBtn
    );
}
