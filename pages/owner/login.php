<?php
require_once dirname(__DIR__, 2) . '/shared/config/config.php';

$pageTitle = 'Owner Log In';
$extraCss = ['owner.css'];

require SHARED_PATH . '/components/head.php';
?>

<main id="main-content" class="min-vh-100 d-flex align-items-center py-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-sm-10 col-md-7 col-lg-5">
                <div class="card brand-card leaf-frame rounded-4 shadow-sm p-4 p-md-5">
                    <div class="text-center mb-4">
                        <a href="<?= BASE_URL ?>/index.php" class="d-inline-block mb-3">
                            <img src="<?= ASSETS_URL ?>/images/logo.jpg" alt="<?= e(APP_NAME) ?>" class="brand-logo-img mx-auto">
                        </a>
                        <h1 class="h3 mb-1">Owner Portal</h1>
                        <p class="small text-muted-brand mb-0">Sign in to manage bookings, prep schedules, and inventory.</p>
                    </div>

                    <form action="<?= BASE_URL ?>/pages/owner/dashboard.php" method="get" class="d-flex flex-column gap-3">
                        <div>
                            <label for="ownerEmail" class="form-label">Email Address</label>
                            <input type="email" id="ownerEmail" class="form-control" value="mardi@mardisbites.ph" required>
                        </div>
                        <div>
                            <label for="ownerPassword" class="form-label">Password</label>
                            <input type="password" id="ownerPassword" class="form-control" value="••••••••" required>
                        </div>
                        <button type="submit" class="btn btn-brand w-100 mt-2">
                            <span>Log In to Dashboard</span>
                            <i class="bi bi-arrow-right" aria-hidden="true"></i>
                        </button>
                    </form>

                    <div class="text-center mt-4">
                        <a class="small text-muted-brand" href="<?= BASE_URL ?>/index.php">
                            <i class="bi bi-arrow-left me-1" aria-hidden="true"></i>Back to Customer Website
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<?php require SHARED_PATH . '/components/modals.php'; ?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js" integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI" crossorigin="anonymous"></script>
<script src="<?= ASSETS_URL ?>/js/components.js"></script>
</body>

</html>
