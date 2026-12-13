<?php
require_once dirname(__DIR__, 2) . '/shared/config/config.php';
require_once SHARED_PATH . '/helpers/auth_guard.php';
if (getAuthenticatedAdmin() === null) {
    header('Location: ' . BASE_URL . '/pages/owner/login.php');
    exit;
}
require_once SHARED_PATH . '/components/badges.php';

$pageTitle = 'Customers';
$ownerPageHeading = 'Customers';
$currentPage = 'customers';
$bodyClass = 'owner-body';
$extraCss = ['owner.css'];
$extraJs = ['owner-operations.js'];

require SHARED_PATH . '/components/head.php';
require SHARED_PATH . '/components/sidebar.php';
?>

<p class="text-muted-brand mb-4">Customer directory with booking counts and repeat-customer recognition.</p>

<div class="row g-4" id="customersGrid">
    <div class="col-12">
        <p class="small text-muted-brand mb-0">Loading customers...</p>
    </div>
</div>

<?php require SHARED_PATH . '/components/owner-footer.php'; ?>
