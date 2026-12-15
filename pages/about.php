<?php
require_once dirname(__DIR__) . '/shared/config/config.php';
require_once SHARED_PATH . '/components/cards.php';

$pageTitle = 'About Us';
$currentPage = 'about';
$extraCss = ['customer.css'];

require SHARED_PATH . '/components/head.php';
require SHARED_PATH . '/components/navbar.php';
?>

<main id="main-content" class="py-4 py-md-5">
    <div class="container">
        <!-- Brand Story -->
        <section class="card brand-card leaf-frame rounded-4 shadow-sm p-4 p-md-5 mb-5">
            <div class="row g-4 align-items-center">
                <div class="col-lg-6">
                    <span class="badge rounded-pill text-bg-light border text-dark mb-2">Our Story</span>
                    <h1 class="display-5 mb-3">Crafted With Warmth, Abundance &amp; Care</h1>
                    <p class="text-muted-brand mb-3">
                        <?= e(APP_NAME) ?> began with a simple joy: bringing people together around a table that feels both welcoming and unforgettable. What started as intimate weekend boards for family milestones in Real, Calamba, Laguna has grown into a full-service grazing table studio serving weddings, birthdays, and corporate gatherings across Laguna and nearby provinces.
                    </p>
                    <p class="text-muted-brand mb-4">
                        Every spread is styled fresh on-site using artisanal cheeses, quality cured meats, seasonal fruits, house-made dips, and botanical accents tailored to your celebration&rsquo;s theme and dietary preferences.
                    </p>
                    <div class="d-flex flex-wrap gap-3">
                        <a class="btn btn-brand" href="<?= BASE_URL ?>/pages/book.php">Book a Grazing Table</a>
                        <a class="btn btn-brand-outline" href="<?= BASE_URL ?>/pages/grazing-tables.php">Explore Packages</a>
                    </div>
                </div>
                <div class="col-lg-6">
                    <?= render_photo_placeholder(
                        'Mardi & Styling Team at Work',
                        'Brand Story Photo',
                        'hero',
                        ASSETS_URL . '/images/784816710_122184410456857549_268615103074710830_n.jpg'
                    ) ?>
                </div>
            </div>
        </section>

        <!-- Values -->
        <section aria-labelledby="values-heading">
            <h2 id="values-heading" class="h3 text-center mb-4">How We Style Every Table</h2>
            <div class="row g-4">
                <div class="col-md-4">
                    <?= render_highlight_card(
                        'bi-basket2',
                        'Thoughtful Sourcing',
                        'We prep ingredients 3 days ahead and source fresh fruits, cheeses, and breads right before event day.'
                    ) ?>
                </div>
                <div class="col-md-4">
                    <?= render_highlight_card(
                        'bi-flower2',
                        'Bespoke Styling',
                        'Wooden risers, warm linens, and botanical touches are arranged to match your venue and celebration mood.'
                    ) ?>
                </div>
                <div class="col-md-4">
                    <?= render_highlight_card(
                        'bi-shield-check',
                        'Food-Safe & Stress-Free',
                        'Hygienic preparation, chilled transport, and on-time setup 1.5–2 hours before your guests arrive.'
                    ) ?>
                </div>
            </div>
        </section>
    </div>
</main>

<?php require SHARED_PATH . '/components/footer.php'; ?>
