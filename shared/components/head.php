<?php
/**
 * Shared HTML <head> include: Bootstrap 5.3, Bootstrap Icons, Google Fonts, and modular CSS.
 *
 * Expected optional variables:
 * - $pageTitle (string): Page title prefix.
 * - $bodyClass (string): Optional classes for <body> (e.g. 'owner-body').
 * - $extraCss (array<string>): Additional stylesheet paths relative to ASSETS_URL . '/css/'.
 */
require_once SHARED_PATH . '/helpers/format.php';

$title = isset($pageTitle) && $pageTitle !== ''
    ? e($pageTitle) . ' | ' . APP_NAME
    : APP_NAME;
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

    <!-- Bootstrap 5.3.3 & Bootstrap Icons 1.11.3 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

    <!-- Design Tokens & Shared Component Styles -->
    <link href="<?= ASSETS_URL ?>/css/tokens.css" rel="stylesheet">
    <link href="<?= ASSETS_URL ?>/css/components.css" rel="stylesheet">
    <link href="<?= ASSETS_URL ?>/css/style.css" rel="stylesheet">

    <?php foreach ($additionalCss as $cssFile): ?>
        <link href="<?= ASSETS_URL ?>/css/<?= e($cssFile) ?>" rel="stylesheet">
    <?php endforeach; ?>
</head>

<body<?= $bodyClassAttr ?>>
