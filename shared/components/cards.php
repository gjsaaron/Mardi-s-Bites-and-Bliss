<?php
/**
 * Reusable card and labeled image placeholder components.
 */

function get_live_catalog_packages(): array
{
    require_once MODULES_PATH . '/catalog/CatalogService.php';
    require_once MODULES_PATH . '/packages/data.php';

    try {
        $catalog = CatalogService::getCatalog();
        $dbPackages = $catalog['packages'] ?? [];
        if (empty($dbPackages)) {
            return get_grazing_packages();
        }

        $fallbackImages = [
            ASSETS_URL . '/images/757665902_122180908688857549_5880551058234479526_n.jpg',
            ASSETS_URL . '/images/784351570_122184498842857549_8262113574241140221_n.jpg',
            ASSETS_URL . '/images/785080722_122184498818857549_540331355982003667_n.jpg',
            ASSETS_URL . '/images/778972730_122184408254857549_8574675546209530012_n.jpg',
        ];

        $mapped = [];
        foreach ($dbPackages as $idx => $pkg) {
            $tiers = $pkg['tiers'] ?? [];
            $paxValues = array_column($tiers, 'pax_count');
            $prices = array_column($tiers, 'price');
            $minGuests = !empty($paxValues) ? (int) min($paxValues) : 30;
            $maxGuests = !empty($paxValues) ? (int) max($paxValues) : 100;
            $startingPrice = !empty($prices) ? (float) min($prices) : 0.0;
            $inclusionsRaw = trim((string) ($pkg['inclusions_text'] ?? ''));
            $inclusions = $inclusionsRaw !== ''
                ? array_values(array_filter(array_map('trim', preg_split('/[\r\n,;]+/', $inclusionsRaw))))
                : ['Curated artisanal grazing spread', 'Table styling & serving utensils'];

            $pkgName = (string) $pkg['name'];
            $lowerName = strtolower($pkgName);
            if (str_contains($lowerName, 'street') || str_contains($lowerName, 'kakanin')) {
                $derivedCategory = 'Filipino Favorites';
            } elseif (str_contains($lowerName, 'charcuterie') || str_contains($lowerName, 'cheese')) {
                $derivedCategory = 'Charcuterie';
            } else {
                $derivedCategory = 'Signature Grazing Sets';
            }

            $mapped[] = [
                'id'           => (string) $pkg['id'],
                'name'         => $pkgName,
                'category'     => $derivedCategory,
                'price'        => $startingPrice,
                'min_guests'   => $minGuests,
                'max_guests'   => $maxGuests,
                'setup_length' => 'Custom table setup',
                'summary'      => (string) ($pkg['description'] ?? ''),
                'inclusions'   => $inclusions,
                'image'        => $fallbackImages[$idx % count($fallbackImages)],
                'featured'     => $idx < 3,
                'tiers'        => $tiers,
            ];
        }
        return $mapped;
    } catch (Throwable $e) {
        return get_grazing_packages();
    }
}

function get_live_catalog_addons(): array
{
    require_once MODULES_PATH . '/catalog/CatalogService.php';
    require_once MODULES_PATH . '/packages/data.php';

    try {
        $catalog = CatalogService::getCatalog();
        $dbAddons = $catalog['addons'] ?? [];
        if (empty($dbAddons)) {
            return get_grazing_addons();
        }
        $mapped = [];
        foreach ($dbAddons as $addon) {
            $tiers = $addon['tiers'] ?? [];
            $prices = array_column($tiers, 'price');
            $mapped[] = [
                'id'          => (string) $addon['id'],
                'name'        => (string) $addon['name'],
                'price'       => !empty($prices) ? (float) min($prices) : 0.0,
                'description' => (string) ($addon['description'] ?? ''),
                'tiers'       => $tiers,
            ];
        }
        return $mapped;
    } catch (Throwable $e) {
        return get_grazing_addons();
    }
}

/**
 * Render a labeled image placeholder (or real <img> if $imageSrc is provided).
 */
function render_photo_placeholder(
    string $label,
    string $sublabel = 'Photo Placeholder — Replace in /assets/images/',
    string $variant = '',
    ?string $imageSrc = null
): string {
    if ($imageSrc !== null && $imageSrc !== '') {
        return sprintf(
            '<img src="%s" alt="%s" class="img-fluid rounded-3 w-100 object-fit-cover">',
            e($imageSrc),
            e($label)
        );
    }

    $variantClass = $variant !== '' ? ' photo-placeholder--' . e($variant) : '';
    return sprintf(
        '<div class="photo-placeholder%s" role="img" aria-label="%s">
            <i class="bi bi-image" aria-hidden="true"></i>
            <span class="photo-placeholder-label">%s</span>
            <span class="photo-placeholder-sub">%s</span>
        </div>',
        $variantClass,
        e($label),
        e($label),
        e($sublabel)
    );
}

/**
 * Render a reusable highlight card (used on Home & Style Guide).
 */
function render_highlight_card(string $iconClass, string $title, string $description): string
{
    return sprintf(
        '<div class="card brand-card rounded-4 shadow-sm h-100 p-4 text-center">
            <div class="state-panel-icon mx-auto mb-3"><i class="bi %s" aria-hidden="true"></i></div>
            <h3 class="h5 mb-2">%s</h3>
            <p class="text-muted-brand mb-0 small">%s</p>
        </div>',
        e($iconClass),
        e($title),
        e($description)
    );
}

/**
 * Render a full-bleed photo overlay grazing package card.
 *
 * @param array{id: string, name: string, category: string, price: float|int, min_guests: int, max_guests: int, summary: string, image?: ?string} $package
 */
function render_package_card(array $package, string $detailUrl, string $bookUrl): string
{
    $hasImage = !empty($package['image']);
    $mediaHtml = $hasImage
        ? sprintf('<img src="%s" alt="%s">', e($package['image']), e($package['name']))
        : '';
    $placeholderTag = $hasImage
        ? ''
        : '<span class="overlay-card-placeholder-tag"><i class="bi bi-image" aria-hidden="true"></i><span>Photo Placeholder</span></span>';

    return sprintf(
        '<article class="card overlay-card rounded-4 shadow-sm h-100">
            <div class="overlay-card-media">%s</div>
            <div class="overlay-card-scrim" aria-hidden="true"></div>
            %s
            <div class="overlay-card-body">
                <h3 class="overlay-card-title h4">%s</h3>
                <p class="overlay-card-desc">%s</p>
                <div class="d-flex flex-wrap gap-2 mb-3">
                    <span class="overlay-pill overlay-pill--accent">%s</span>
                    <span class="overlay-pill">%s</span>
                    <span class="overlay-pill">%s</span>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <a class="btn-overlay-outline flex-grow-1" href="%s">View Details</a>
                    <a class="btn-overlay-brand flex-grow-1" href="%s">Book Now</a>
                </div>
            </div>
        </article>',
        $mediaHtml,
        $placeholderTag,
        e($package['name']),
        e($package['summary']),
        e(format_peso($package['price'])),
        e(format_guest_range((int) $package['min_guests'], (int) $package['max_guests'])),
        e($package['category']),
        e($detailUrl),
        e($bookUrl)
    );
}

/**
 * Render a full-bleed photo overlay gallery card (used in Home preview & Gallery).
 *
 * @param array{id: string, title: string, category: string, guests: string, caption: string, image?: ?string} $item
 */
function render_overlay_gallery_card(array $item, bool $compact = false): string
{
    $hasImage = !empty($item['image']);
    $mediaHtml = $hasImage
        ? sprintf('<img src="%s" alt="%s">', e($item['image']), e($item['title']))
        : '';
    $placeholderTag = $hasImage
        ? ''
        : '<span class="overlay-card-placeholder-tag"><i class="bi bi-image" aria-hidden="true"></i><span>Photo Placeholder</span></span>';
    $compactClass = $compact ? ' overlay-card--compact' : '';

    return sprintf(
        '<article class="card overlay-card%s rounded-4 shadow-sm h-100">
            <div class="overlay-card-media">%s</div>
            <div class="overlay-card-scrim" aria-hidden="true"></div>
            %s
            <div class="overlay-card-body">
                <h3 class="overlay-card-title h5">%s</h3>
                <p class="overlay-card-desc">%s</p>
                <div class="d-flex flex-wrap gap-2">
                    <span class="overlay-pill overlay-pill--accent">%s</span>
                    <span class="overlay-pill">%s</span>
                </div>
            </div>
        </article>',
        $compactClass,
        $mediaHtml,
        $placeholderTag,
        e($item['title']),
        e($item['caption']),
        e($item['category']),
        e($item['guests'])
    );
}
