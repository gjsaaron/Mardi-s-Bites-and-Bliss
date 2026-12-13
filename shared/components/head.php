<?php
/**
 * Shared HTML <head> + <body> opening include for legacy/subpages.
 *
 * Expected optional variables:
 * - $pageTitle (string): Page title prefix.
 * - $bodyClass (string): Optional classes for <body> (e.g. 'owner-body').
 * - $extraCss (array<string>): Additional stylesheet paths relative to ASSETS_URL . '/css/'.
 */
require_once SHARED_PATH . '/helpers/format.php';
$bodyClassAttr = isset($bodyClass) && $bodyClass !== '' ? ' class="' . e($bodyClass) . '"' : '';
?>
<!doctype html>
<html lang="en">

<?php include __DIR__ . '/../head.php'; ?>

<body data-bs-theme="light"<?= $bodyClassAttr ?>>
