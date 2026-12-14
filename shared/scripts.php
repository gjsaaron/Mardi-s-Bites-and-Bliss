<?php
/**
 * Shared modals & JavaScript includes for modular pages.
 *
 * Optional variable:
 * - $extraJs (array<string>): Additional script paths relative to ASSETS_URL . '/js/'
 */
$additionalJs = isset($extraJs) && is_array($extraJs)
    ? $extraJs
    : ((($pageName ?? '') === 'Home') ? ['customer.js'] : []);
require SHARED_PATH . '/components/modals.php';
?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js" integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI" crossorigin="anonymous"></script>
<script src="<?= ASSETS_URL ?>/js/components.js?v=<?= @filemtime(ROOT_PATH . '/assets/js/components.js') ?: 1 ?>"></script>
<script src="<?= ASSETS_URL ?>/js/main.js?v=<?= @filemtime(ROOT_PATH . '/assets/js/main.js') ?: 1 ?>"></script>
<?php foreach ($additionalJs as $jsFile): ?>
    <script src="<?= ASSETS_URL ?>/js/<?= e($jsFile) ?>?v=<?= @filemtime(ROOT_PATH . '/assets/js/' . $jsFile) ?: 1 ?>"></script>
<?php endforeach; ?>
