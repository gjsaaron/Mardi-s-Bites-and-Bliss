<?php
/**
 * Four Highlights Strip section.
 */
require_once MODULES_PATH . '/packages/data.php';
$highlights = $highlights ?? get_home_highlights();
?>
<section class="highlights-strip py-4 mb-5" aria-labelledby="highlights-heading">
    <h2 id="highlights-heading" class="visually-hidden">Why Choose Us</h2>
    <div class="container">
        <div class="row g-3 text-center">
            <?php foreach ($highlights as $highlight): ?>
                <div class="col-6 col-lg-3 highlight-strip-item py-2">
                    <i class="bi <?= e($highlight['icon']) ?> fs-3 text-olive d-block mb-2" aria-hidden="true"></i>
                    <h3 class="h6 fw-semibold mb-1"><?= e($highlight['title']) ?></h3>
                    <p class="small text-muted-brand mb-0 px-lg-2"><?= e($highlight['description']) ?></p>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
