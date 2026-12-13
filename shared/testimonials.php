<?php
/**
 * Testimonials ("Loved by Hosts") section for the Home page.
 */
require_once MODULES_PATH . '/gallery/data.php';
$testimonials = $testimonials ?? get_customer_testimonials();
?>
<div class="container pb-5">
    <section class="mb-0" aria-labelledby="testimonials-heading">
        <div class="text-center mb-4">
            <h2 id="testimonials-heading" class="h2 section-heading-rule mb-2">Loved by Hosts</h2>
            <p class="text-muted-brand mb-0">Warm words from couples, families, and event organizers.</p>
        </div>
        <div class="row g-4">
            <?php foreach ($testimonials as $testimonial): ?>
                <div class="col-md-4">
                    <article class="card brand-card leaf-frame rounded-4 shadow-sm p-4 h-100 d-flex flex-column">
                        <span class="testimonial-quote-icon mb-2" aria-hidden="true">&ldquo;</span>
                        <p class="text-muted-brand flex-grow-1 mb-3"><?= e($testimonial['quote']) ?></p>
                        <div>
                            <div class="fw-semibold"><?= e($testimonial['name']) ?></div>
                            <div class="small text-muted-brand"><?= e($testimonial['event']) ?></div>
                        </div>
                    </article>
                </div>
            <?php endforeach; ?>
        </div>
    </section>
</div>
