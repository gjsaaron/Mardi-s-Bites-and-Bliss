<?php
/**
 * Shared HTML <head> + <body> opening include for legacy/subpages.
 */
require_once SHARED_PATH . '/helpers/format.php';
$bodyClassAttr = isset($bodyClass) && $bodyClass !== '' ? ' class="' . e($bodyClass) . '"' : '';
?>
<!doctype html>
<html lang="en">

<?php include __DIR__ . '/../head.php'; ?>

<body data-bs-theme="light"<?= $bodyClassAttr ?>>
