<?php
/**
 * Per-set (package) photo resolver.
 *
 * Drop photos into:  assets/images/packages/<package-slug>/
 *   - A file named hero.(jpg|jpeg|png|webp) is used as the main photo.
 *   - Every other image in the folder (sorted by name) becomes a gallery photo.
 * Slug = lowercase package name with non-alphanumerics turned into dashes,
 * e.g. "Set A" -> set-a, "Street Foods" -> street-foods.
 *
 * When a folder has no photos yet, shared fallback photos are used so pages never break.
 */

function get_package_slug(string $name): string
{
    $slug = strtolower(trim($name));
    $slug = preg_replace('/[^a-z0-9]+/', '-', $slug) ?? '';
    return trim($slug, '-');
}

/**
 * @return array<int, string> Shared fallback photo URLs (used until set photos are provided).
 */
function get_package_fallback_images(): array
{
    return [
        ASSETS_URL . '/images/757665902_122180908688857549_5880551058234479526_n.jpg',
        ASSETS_URL . '/images/784351570_122184498842857549_8262113574241140221_n.jpg',
        ASSETS_URL . '/images/785080722_122184498818857549_540331355982003667_n.jpg',
        ASSETS_URL . '/images/778972730_122184408254857549_8574675546209530012_n.jpg',
    ];
}

/**
 * Resolve hero + gallery photos for a package.
 *
 * @return array{hero: string, gallery: array<int, string>, has_custom: bool}
 */
function get_package_images(string $packageName, int $index = 0): array
{
    $slug = get_package_slug($packageName);
    $dir = ROOT_PATH . '/assets/images/packages/' . $slug;
    $custom = [];

    if ($slug !== '' && is_dir($dir)) {
        $files = glob($dir . '/*.{jpg,jpeg,png,webp,JPG,JPEG,PNG,WEBP}', GLOB_BRACE) ?: [];
        natcasesort($files);
        $heroFile = null;
        $others = [];
        foreach ($files as $file) {
            $base = pathinfo($file, PATHINFO_FILENAME);
            $url = ASSETS_URL . '/images/packages/' . $slug . '/' . rawurlencode(basename($file));
            if ($heroFile === null && strtolower($base) === 'hero') {
                $heroFile = $url;
            } else {
                $others[] = $url;
            }
        }
        $custom = $heroFile !== null ? array_merge([$heroFile], $others) : $others;
    }

    if (!empty($custom)) {
        return [
            'hero'       => $custom[0],
            'gallery'    => array_slice($custom, 1),
            'has_custom' => true,
        ];
    }

    $pool = get_package_fallback_images();
    $count = count($pool);
    $hero = $pool[$index % $count];
    $gallery = [];
    for ($i = 1; $i <= 3; $i++) {
        $gallery[] = $pool[($index + $i) % $count];
    }

    return [
        'hero'       => $hero,
        'gallery'    => $gallery,
        'has_custom' => false,
    ];
}
