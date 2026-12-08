<?php
/**
 * Owner portal footer: closes <main>, .owner-main, and .owner-shell, and loads shared scripts.
 *
 * Optional variable:
 * - $extraJs (array<string>): Additional script paths relative to ASSETS_URL . '/js/'
 */
$additionalJs = isset($extraJs) && is_array($extraJs) ? $extraJs : [];
?>
        </main>
    </div>
</div>

<?php require SHARED_PATH . '/components/modals.php'; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
<?php if (!empty($includeChartJs)): ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<?php endif; ?>
<script src="<?= ASSETS_URL ?>/js/components.js"></script>
<script src="<?= ASSETS_URL ?>/js/main.js"></script>
<?php foreach ($additionalJs as $jsFile): ?>
    <script src="<?= ASSETS_URL ?>/js/<?= e($jsFile) ?>"></script>
<?php endforeach; ?>
</body>

</html>
