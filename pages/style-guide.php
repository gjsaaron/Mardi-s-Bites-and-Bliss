<?php
require_once dirname(__DIR__) . '/shared/config/config.php';
require_once SHARED_PATH . '/components/badges.php';
require_once SHARED_PATH . '/components/cards.php';
require_once SHARED_PATH . '/components/states.php';

$pageTitle = 'Style Guide & Shared Components';
$currentPage = 'style-guide';

$samplePackage = [
    'id' => 'classic-grazing',
    'name' => 'Classic Grazing Table',
    'category' => 'Signature',
    'price' => 8500,
    'min_guests' => 30,
    'max_guests' => 50,
    'summary' => 'Artisanal cheeses, cold cuts, seasonal fruits, crackers, dips, and botanical styling.',
    'image' => null,
];

$colorTokens = [
    ['name' => 'Cream', 'hex' => '#F8F3EA', 'use' => 'Page background', 'swatch' => 'swatch-cream'],
    ['name' => 'Warm Beige', 'hex' => '#E8D8C3', 'use' => 'Cards, dividers', 'swatch' => 'swatch-warm-beige'],
    ['name' => 'Chocolate Brown', 'hex' => '#70401F', 'use' => 'Primary buttons', 'swatch' => 'swatch-chocolate'],
    ['name' => 'Golden Brown', 'hex' => '#A66A2C', 'use' => 'Decorative details', 'swatch' => 'swatch-golden'],
    ['name' => 'Olive Green', 'hex' => '#737744', 'use' => 'Sidebar, secondary accents', 'swatch' => 'swatch-olive'],
    ['name' => 'Dark Brown', 'hex' => '#382719', 'use' => 'Headings, body text', 'swatch' => 'swatch-dark-brown'],
];

require SHARED_PATH . '/components/head.php';
require SHARED_PATH . '/components/navbar.php';
?>

<main id="main-content" class="py-4 py-md-5">
    <div class="container">
        <!-- Header -->
        <section class="card brand-card leaf-frame rounded-4 shadow-sm p-4 p-md-5 mb-5">
            <span class="status-badge status-badge--confirmed mb-3">
                <i class="bi bi-palette" aria-hidden="true"></i>
                <span>Stage 1 Deliverable</span>
            </span>
            <h1 class="display-5 mb-2">Style Guide &amp; Shared Components</h1>
            <p class="text-muted-brand mb-0">
                Design system, WCAG AA-accessible status badges, reusable cards, forms, tables, modals, toasts, and data states for <?= e(APP_NAME) ?>.
            </p>
        </section>

        <!-- 1. Color Palette -->
        <section class="mb-5" aria-labelledby="sg-colors">
            <h2 id="sg-colors" class="h3 mb-3">1. Color Palette</h2>
            <div class="row g-3">
                <?php foreach ($colorTokens as $token): ?>
                    <div class="col-6 col-md-4 col-lg-2">
                        <div class="card brand-card rounded-4 shadow-sm p-2 h-100">
                            <div class="swatch-chip <?= e($token['swatch']) ?> mb-2"></div>
                            <div class="fw-semibold small"><?= e($token['name']) ?></div>
                            <div class="small text-muted-brand"><?= e($token['hex']) ?></div>
                            <div class="small text-muted-brand"><?= e($token['use']) ?></div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>

        <!-- 2. Typography -->
        <section class="mb-5" aria-labelledby="sg-typography">
            <h2 id="sg-typography" class="h3 mb-3">2. Typography</h2>
            <div class="card brand-card rounded-4 shadow-sm p-4">
                <p class="small text-muted-brand mb-1">Headings — Playfair Display</p>
                <h1 class="mb-2">Elevate Your Celebration With a Curated Grazing Table</h1>
                <h2 class="h4 mb-3">Fresh, Artisanal Ingredients Styled for Any Occasion</h2>
                <hr class="brand-divider">
                <p class="small text-muted-brand mb-1">Body — Inter (minimum 16px on mobile)</p>
                <p class="mb-0">
                    Our spreads are thoughtfully styled for weddings, birthdays, corporate gatherings, and intimate celebrations. All prices are displayed in Philippine Pesos (<?= format_peso(8500) ?>).
                </p>
            </div>
        </section>

        <!-- 3. Buttons & Interactive States -->
        <section class="mb-5" aria-labelledby="sg-buttons">
            <h2 id="sg-buttons" class="h3 mb-3">3. Buttons &amp; States</h2>
            <div class="card brand-card rounded-4 shadow-sm p-4">
                <div class="d-flex flex-wrap gap-3 align-items-center mb-3">
                    <button type="button" class="btn btn-brand">Book a Grazing Table <i class="bi bi-arrow-right" aria-hidden="true"></i></button>
                    <button type="button" class="btn btn-brand-outline">View Details</button>
                    <button type="button" class="btn btn-brand-olive">Save Changes</button>
                    <button type="button" class="btn btn-brand-danger"
                            data-confirm-record="Santos Wedding (#MB-1042)"
                            data-confirm-message="Are you sure you want to cancel this booking?"
                            data-confirm-toast="Santos Wedding (#MB-1042) marked as Cancelled.">
                        Cancel Booking
                    </button>
                    <button type="button" class="btn btn-brand" disabled>Disabled Primary</button>
                </div>
                <p class="small text-muted-brand mb-0">
                    All buttons use pill corners, <code>&ge; 44px</code> touch targets, visible keyboard focus rings, and distinct hover/active/disabled states.
                </p>
            </div>
        </section>

        <!-- 4. Status Badges (All 9) -->
        <section class="mb-5" aria-labelledby="sg-badges">
            <h2 id="sg-badges" class="h3 mb-3">4. Status Badges (Text + Icon)</h2>
            <div class="card brand-card rounded-4 shadow-sm p-4">
                <div class="d-flex flex-wrap gap-2">
                    <?php foreach (array_keys(get_status_badge_map()) as $statusKey): ?>
                        <?= render_status_badge($statusKey) ?>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>

        <!-- 5. Reusable Cards & Placeholders -->
        <section class="mb-5" aria-labelledby="sg-cards">
            <h2 id="sg-cards" class="h3 mb-3">5. Cards &amp; Labeled Placeholders</h2>
            <div class="row g-4">
                <div class="col-md-4">
                    <?= render_package_card(
                        $samplePackage,
                        BASE_URL . '/pages/style-guide.php#sg-cards',
                        BASE_URL . '/pages/style-guide.php#sg-cards'
                    ) ?>
                </div>
                <div class="col-md-4">
                    <?= render_highlight_card(
                        'bi-gem',
                        'Fresh & Quality Ingredients',
                        'Curated artisanal cheeses, cured meats, seasonal fruits, and local accompaniments.'
                    ) ?>
                </div>
                <div class="col-md-4">
                    <div class="card brand-card leaf-frame rounded-4 shadow-sm p-4 h-100">
                        <h3 class="h5 mb-2">Botanical Leaf Frame</h3>
                        <p class="text-muted-brand small mb-3">
                            Subtle leaf line art frames featured cards without competing with food photography or the brand logo.
                        </p>
                        <?= render_photo_placeholder('Hero Grazing Spread', 'Photo Placeholder (16:9)', 'thumb') ?>
                    </div>
                </div>
            </div>
        </section>

        <!-- 6. Forms & Validation -->
        <section class="mb-5" aria-labelledby="sg-forms">
            <h2 id="sg-forms" class="h3 mb-3">6. Forms &amp; Field Validation</h2>
            <div class="card brand-card rounded-4 shadow-sm p-4">
                <form class="row g-3" novalidate>
                    <div class="col-md-6">
                        <label for="sgEventType" class="form-label">Event Type</label>
                        <select id="sgEventType" class="form-select">
                            <option value="">Select Event Type</option>
                            <option selected>Wedding Reception</option>
                            <option>Birthday Celebration</option>
                            <option>Corporate Gathering</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label for="sgGuestCount" class="form-label">Number of Guests</label>
                        <input type="number" id="sgGuestCount" class="form-control is-invalid" value="10" min="15" aria-describedby="sgGuestError">
                        <div id="sgGuestError" class="invalid-feedback">
                            Minimum guest count for a grazing table is 15 guests.
                        </div>
                    </div>
                    <div class="col-md-6">
                        <label for="sgDisabledDate" class="form-label">Fully Booked Date (Disabled Example)</label>
                        <input type="text" id="sgDisabledDate" class="form-control" value="Dec 24, 2026 — Unavailable" disabled>
                    </div>
                    <div class="col-md-6 d-flex align-items-end">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="sgTermsCheck" checked>
                            <label class="form-check-label" for="sgTermsCheck">
                                I agree to the 50% down payment and booking terms.
                            </label>
                        </div>
                    </div>
                </form>
            </div>
        </section>

        <!-- 7. Responsive Table -->
        <section class="mb-5" aria-labelledby="sg-table">
            <h2 id="sg-table" class="h3 mb-3">7. Responsive Table</h2>
            <div class="brand-table-wrap">
                <table class="table table-striped brand-table">
                    <thead>
                        <tr>
                            <th>Reference</th>
                            <th>Event</th>
                            <th>Date</th>
                            <th>Guests</th>
                            <th>Total</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td class="fw-semibold">#MB-1042</td>
                            <td>Santos Wedding</td>
                            <td><?= format_date('2026-12-18') ?></td>
                            <td>50</td>
                            <td><?= format_peso(14500) ?></td>
                            <td><?= render_status_badge('confirmed') ?></td>
                            <td>
                                <button type="button" class="btn btn-brand-danger btn-sm-touch"
                                        data-confirm-record="Santos Wedding (#MB-1042)"
                                        data-confirm-message="Cancel this sample booking?"
                                        data-confirm-toast="Cancelled Santos Wedding (#MB-1042).">
                                    Cancel
                                </button>
                            </td>
                        </tr>
                        <tr>
                            <td class="fw-semibold">#MB-1043</td>
                            <td>Reyes Corporate Mixer</td>
                            <td><?= format_date('2026-12-20') ?></td>
                            <td>35</td>
                            <td><?= format_peso(9500) ?></td>
                            <td><?= render_status_badge('awaiting-payment') ?></td>
                            <td>
                                <button type="button" class="btn btn-brand-outline btn-sm-touch"
                                        data-demo-toast="success"
                                        data-demo-message="Payment reminder queued for Reyes Corporate Mixer.">
                                    Remind
                                </button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>

        <!-- 8. Modals & Toasts -->
        <section class="mb-5" aria-labelledby="sg-feedback">
            <h2 id="sg-feedback" class="h3 mb-3">8. Modals &amp; Toasts</h2>
            <div class="brand-card p-4 d-flex flex-wrap gap-3">
                <button type="button" class="btn btn-brand"
                        data-demo-toast="success"
                        data-demo-message="Package details saved successfully.">
                    Trigger Success Toast
                </button>
                <button type="button" class="btn btn-brand-outline"
                        data-demo-toast="error"
                        data-demo-message="Could not save changes. Please check required fields.">
                    Trigger Error Toast
                </button>
                <button type="button" class="btn btn-brand-danger"
                        data-confirm-record="Brie Wheel (Inventory Item)"
                        data-confirm-message="Are you sure you want to delete this item?"
                        data-confirm-toast="Removed Brie Wheel from sample list.">
                    Open Confirmation Modal
                </button>
            </div>
        </section>

        <!-- 9. Loading, Empty & Error States -->
        <section class="mb-5" aria-labelledby="sg-states">
            <h2 id="sg-states" class="h3 mb-3">9. Loading, Empty &amp; Error States</h2>
            <div class="row g-4">
                <div class="col-lg-4">
                    <?= render_loading_state('Loading sample bookings...') ?>
                </div>
                <div class="col-lg-4">
                    <?= render_empty_state(
                        'No Bookings Yet',
                        'When customers submit grazing table requests, they will appear here.',
                        'bi-calendar2-x',
                        'Create Sample Booking',
                        BASE_URL . '/pages/style-guide.php#sg-forms'
                    ) ?>
                </div>
                <div class="col-lg-4">
                    <?= render_error_state(
                        'Unable to Load Data',
                        'Sample connection error preview. Please try again in a moment.',
                        'data-demo-toast="success" data-demo-message="Retried loading data."'
                    ) ?>
                </div>
            </div>
        </section>
    </div>
</main>

<?php require SHARED_PATH . '/components/footer.php'; ?>
