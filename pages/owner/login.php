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
                            <img src="<?= ASSETS_URL ?>/images/logo.png" alt="<?= e(APP_NAME) ?>" class="brand-logo-img mx-auto">
                        </a>
                        <h1 class="h3 mb-1">Owner Portal</h1>
                        <p class="small text-muted-brand mb-0">Sign in to manage bookings, prep schedules, and inventory.</p>
                    </div>

                    <div id="ownerLoginError" class="alert alert-danger py-2 px-3 small d-none" role="alert"></div>

                    <noscript>
                        <div class="alert alert-warning py-2 px-3 small" role="alert">
                            JavaScript is required to sign in to the Owner Portal.
                        </div>
                    </noscript>
                    <form id="ownerLoginForm" action="" method="post" class="d-flex flex-column gap-3">
                        <div>
                            <label for="ownerEmail" class="form-label">Email Address</label>
                            <input type="email" id="ownerEmail" name="email" class="form-control" placeholder="admin@mardisbites.com" autocomplete="username" required>
                        </div>
                        <div>
                            <label for="ownerPassword" class="form-label">Password</label>
                            <input type="password" id="ownerPassword" name="password" class="form-control" placeholder="Enter admin password" autocomplete="current-password" required>
                        </div>
                        <button type="submit" id="ownerLoginBtn" class="btn btn-brand w-100 mt-2">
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
<script src="<?= ASSETS_URL ?>/js/components.js?v=<?= @filemtime(ROOT_PATH . '/assets/js/components.js') ?: 1 ?>"></script>
<script src="<?= ASSETS_URL ?>/js/main.js?v=<?= @filemtime(ROOT_PATH . '/assets/js/main.js') ?: 1 ?>"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
  const form = document.getElementById('ownerLoginForm');
  const errorBox = document.getElementById('ownerLoginError');
  const submitBtn = document.getElementById('ownerLoginBtn');
  if (!form) return;

  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    errorBox.classList.add('d-none');
    errorBox.textContent = '';

    const email = document.getElementById('ownerEmail').value.trim();
    const password = document.getElementById('ownerPassword').value;

    submitBtn.disabled = true;
    try {
      await window.apiFetch('/api/auth/login.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ email, password }),
      });
      window.location.href = `${window.BASE_URL || '/Mardi-s-Bites-and-Bliss'}/pages/owner/dashboard.php`;
    } catch (err) {
      errorBox.textContent = err.message || 'Invalid email or password.';
      errorBox.classList.remove('d-none');
      if (window.MardiUI && window.MardiUI.showToast) {
        window.MardiUI.showToast(errorBox.textContent, 'error');
      }
    } finally {
      submitBtn.disabled = false;
    }
  });
});
</script>
</body>

</html>
