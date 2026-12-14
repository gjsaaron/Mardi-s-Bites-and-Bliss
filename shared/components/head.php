<?php
/**
 * Shared HTML <head> include: Bootstrap 5.3.8, Bootstrap Icons, Google Fonts, and modular CSS.
 *
 * Expected optional variables:
 * - $pageTitle (string): Page title prefix.
 * - $bodyClass (string): Optional classes for <body> (e.g. 'owner-body').
 * - $extraCss (array<string>): Additional stylesheet paths relative to ASSETS_URL . '/css/'.
 */
require_once SHARED_PATH . '/helpers/format.php';
require_once MODULES_PATH . '/settings/SettingsService.php';

$siteSettings = SettingsService::getSettings();
$brandBusinessName = (string) ($siteSettings['business_name'] ?? APP_NAME);

$title = isset($pageTitle) && $pageTitle !== ''
    ? e($pageTitle) . ' | ' . e($brandBusinessName)
    : e($brandBusinessName);
$bodyClassAttr = isset($bodyClass) && $bodyClass !== '' ? ' class="' . e($bodyClass) . '"' : '';
$additionalCss = isset($extraCss) && is_array($extraCss) ? $extraCss : [];
?>
<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $title ?></title>

    <!-- Google Fonts: Playfair Display (headings) & Inter (body) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Playfair+Display:ital,wght@0,600;0,700;1,600&display=swap" rel="stylesheet">

    <!-- Bootstrap 5.3.8 & Bootstrap Icons 1.11.3 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

    <!-- Design Tokens & Shared Component Styles -->
    <link href="<?= ASSETS_URL ?>/css/tokens.css?v=<?= @filemtime(ROOT_PATH . '/assets/css/tokens.css') ?: 1 ?>" rel="stylesheet">
    <link href="<?= ASSETS_URL ?>/css/components.css?v=<?= @filemtime(ROOT_PATH . '/assets/css/components.css') ?: 1 ?>" rel="stylesheet">
    <link href="<?= ASSETS_URL ?>/css/style.css?v=<?= @filemtime(ROOT_PATH . '/assets/css/style.css') ?: 1 ?>" rel="stylesheet">

    <?php foreach ($additionalCss as $cssFile): ?>
        <link href="<?= ASSETS_URL ?>/css/<?= e($cssFile) ?>?v=<?= @filemtime(ROOT_PATH . '/assets/css/' . $cssFile) ?: 1 ?>" rel="stylesheet">
    <?php endforeach; ?>
    <script>window.BASE_URL = <?= json_encode(BASE_URL, JSON_UNESCAPED_SLASHES) ?>;</script>
</head>

<body data-bs-theme="light"<?= $bodyClassAttr ?>>
