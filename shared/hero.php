<?php
/**
 * Home Hero section with 4-second photo slideshow.
 */
?>
<!-- Full-Bleed Photo Hero -->
<section class="hero-banner" aria-labelledby="hero-heading">
    <div class="hero-bg-slideshow" aria-hidden="true">
        <div class="hero-bg-slide is-active" style="background-image: url('<?= ASSETS_URL ?>/images/810485538_122186980874857549_5039151431941602299_n.jpg');"></div>
        <div class="hero-bg-slide" style="background-image: url('<?= ASSETS_URL ?>/images/784351570_122184498842857549_8262113574241140221_n.jpg');"></div>
        <div class="hero-bg-slide" style="background-image: url('<?= ASSETS_URL ?>/images/785080722_122184498818857549_540331355982003667_n.jpg');"></div>
        <div class="hero-bg-slide" style="background-image: url('<?= ASSETS_URL ?>/images/778972730_122184408254857549_8574675546209530012_n.jpg');"></div>
        <div class="hero-bg-slide" style="background-image: url('<?= ASSETS_URL ?>/images/786898999_122184498866857549_3169844674580341687_n.jpg');"></div>
        <div class="hero-bg-overlay"></div>
    </div>
    <div class="hero-leaf-art" aria-hidden="true"></div>
    <div class="container">
        <div class="hero-banner-content">
            <h1 id="hero-heading" class="hero-banner-title">
                Mardi&rsquo;s<br>Bites and Bliss
            </h1>
            <p class="hero-banner-subtitle">
                Elevate your celebration with a custom grazing table &mdash; perfect for weddings, birthdays, corporate events, or intimate gatherings.
            </p>
            <a class="btn btn-hero" href="<?= BASE_URL ?>/pages/book.php">
                <span>Book a Grazing Table</span>
                <i class="bi bi-arrow-right" aria-hidden="true"></i>
            </a>
        </div>
    </div>
</section>
