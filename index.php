<!doctype html>
<html lang="en">

<?php
$pageName = "Home";
$extraCss = ['customer.css'];
$extraJs = ['customer.js'];
?>
<?php include("shared/head.php") ?>

<body data-bs-theme="light">
  <?php include("shared/topnav.php") ?>
  <main id="main-content">
    <?php include("shared/hero.php") ?>
    <?php include("shared/highlights.php") ?>
    <?php include("shared/featured-packages.php") ?>
    <?php include("shared/gallery-preview.php") ?>
    <?php include("shared/testimonials.php") ?>
  </main>
  <?php include("shared/footer.php") ?>
  <?php include("shared/scripts.php") ?>
</body>

</html>
