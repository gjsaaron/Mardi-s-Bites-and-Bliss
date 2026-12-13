<?php
require_once dirname(__DIR__) . '/shared/config/config.php';
require_once MODULES_PATH . '/pages/contact-data.php';

$pageTitle = 'Contact & FAQs';
$currentPage = 'contact';
$extraCss = ['customer.css'];
$extraJs = ['customer.js'];

$contact = get_contact_details();
$faqs = get_contact_faqs();

require SHARED_PATH . '/components/head.php';
require SHARED_PATH . '/components/navbar.php';
?>

<main id="main-content" class="py-4 py-md-5">
    <div class="container">
        <header class="text-center mb-4 mb-md-5">
            <h1 class="display-5 mb-2">Contact &amp; FAQs</h1>
            <p class="text-muted-brand mb-0">
                Have a custom request, corporate inquiry, or dietary question? Send us a message anytime.
            </p>
        </header>

        <div class="row g-4 mb-5">
            <!-- Contact Details -->
            <div class="col-lg-5">
                <div class="card brand-card leaf-frame rounded-4 shadow-sm p-4 h-100">
                    <h2 class="h4 mb-3">Reach Us Directly</h2>
                    <ul class="list-unstyled d-flex flex-column gap-3 mb-4">
                        <li class="d-flex gap-3">
                            <i class="bi bi-telephone text-golden fs-5" aria-hidden="true"></i>
                            <div>
                                <div class="fw-semibold">Phone / Viber</div>
                                <div class="text-muted-brand"><?= e($contact['phone']) ?></div>
                            </div>
                        </li>
                        <li class="d-flex gap-3">
                            <i class="bi bi-envelope text-golden fs-5" aria-hidden="true"></i>
                            <div>
                                <div class="fw-semibold">Email</div>
                                <div class="text-muted-brand"><?= e($contact['email']) ?></div>
                            </div>
                        </li>
                        <li class="d-flex gap-3">
                            <i class="bi bi-geo-alt text-golden fs-5" aria-hidden="true"></i>
                            <div>
                                <div class="fw-semibold">Service Area</div>
                                <div class="text-muted-brand"><?= e($contact['location']) ?></div>
                            </div>
                        </li>
                        <li class="d-flex gap-3">
                            <i class="bi bi-clock text-golden fs-5" aria-hidden="true"></i>
                            <div>
                                <div class="fw-semibold">Inquiry Hours</div>
                                <div class="text-muted-brand"><?= e($contact['hours']) ?></div>
                            </div>
                        </li>
                    </ul>
                    <div class="card brand-card-warm rounded-4 p-3">
                        <div class="fw-semibold small mb-1">Ready to reserve a date?</div>
                        <p class="small text-muted-brand mb-3">
                            Use our 3-step booking flow to check available dates and get an instant price breakdown.
                        </p>
                        <a class="btn btn-brand btn-sm-touch w-100" href="<?= BASE_URL ?>/pages/book.php">Go to Booking Flow</a>
                    </div>
                </div>
            </div>

            <!-- Inquiry Form -->
            <div class="col-lg-7">
                <div class="card brand-card rounded-4 shadow-sm p-4">
                    <h2 class="h4 mb-3">Send an Inquiry</h2>
                    <form id="contactInquiryForm" class="row g-3" novalidate>
                        <div class="col-md-6">
                            <label for="inqName" class="form-label">Full Name</label>
                            <input type="text" id="inqName" name="name" class="form-control" placeholder="e.g. Bianca Cruz" required>
                            <div class="invalid-feedback">Please enter your name.</div>
                        </div>
                        <div class="col-md-6">
                            <label for="inqEmail" class="form-label">Email Address</label>
                            <input type="email" id="inqEmail" name="email" class="form-control" placeholder="bianca@example.com" required>
                            <div class="invalid-feedback">Please enter a valid email address.</div>
                        </div>
                        <div class="col-md-6">
                            <label for="inqPhone" class="form-label">Mobile Number</label>
                            <input type="tel" id="inqPhone" name="phone" class="form-control" placeholder="+63 917 000 0000" required>
                            <div class="invalid-feedback">Please enter your mobile number.</div>
                        </div>
                        <div class="col-md-6">
                            <label for="inqEventDate" class="form-label">Target Event Date</label>
                            <input type="date" id="inqEventDate" name="event_date" class="form-control" required>
                            <div class="invalid-feedback">Please choose a target event date.</div>
                        </div>
                        <div class="col-md-6">
                            <label for="inqEventType" class="form-label">Event Type</label>
                            <input type="text" id="inqEventType" name="event_type" class="form-control" placeholder="e.g. Birthday, Corporate, Wedding" required>
                            <div class="invalid-feedback">Please enter your event type.</div>
                        </div>
                        <div class="col-md-6">
                            <label for="inqLocation" class="form-label">Event Location</label>
                            <input type="text" id="inqLocation" name="event_location" class="form-control" placeholder="e.g. Makati City" required>
                            <div class="invalid-feedback">Please enter your event location.</div>
                        </div>
                        <div class="col-md-6">
                            <label for="inqPax" class="form-label">Estimated Guests</label>
                            <input type="text" id="inqPax" name="custom_pax_label" class="form-control" placeholder="e.g. 120 pax" value="Custom pax">
                        </div>
                        <div class="col-md-6">
                            <label for="inqPackageLabel" class="form-label">Package / Setup Interest</label>
                            <input type="text" id="inqPackageLabel" name="custom_package_label" class="form-control" placeholder="e.g. Custom Grazing Table" value="Custom Grazing Table">
                        </div>
                        <div class="col-12">
                            <label for="inqMessage" class="form-label">Message / Questions</label>
                            <textarea id="inqMessage" name="message" class="form-control" rows="4" placeholder="Tell us about your event, guest count, or custom menu requests..." required></textarea>
                            <div class="invalid-feedback">Please write a short message.</div>
                        </div>
                        <div class="col-12">
                            <button type="submit" class="btn btn-brand" id="contactInquirySubmitBtn">
                                <i class="bi bi-send" aria-hidden="true"></i>
                                <span>Request Custom Quote</span>
                            </button>
                            <div id="quoteReferenceResult" class="alert alert-success mt-3 mb-0 small d-none"></div>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Booking Reference Tracker & Receipt Upload -->
        <section id="booking-tracker" class="card brand-card leaf-frame rounded-4 shadow-sm p-4 mb-5" aria-labelledby="tracker-heading">
            <div class="row g-4 align-items-start">
                <div class="col-lg-5">
                    <h2 id="tracker-heading" class="h4 mb-2">Track Booking &amp; Upload Receipt</h2>
                    <p class="small text-muted-brand mb-3">
                        Enter your booking reference code and phone number or email to check your status and upload payment receipts.
                    </p>
                    <form id="bookingTrackerForm" class="d-flex flex-column gap-3" novalidate>
                        <div>
                            <label for="trackRefCode" class="form-label">Reference Code</label>
                            <input type="text" id="trackRefCode" class="form-control" placeholder="e.g. MBB-2026-0001" required>
                        </div>
                        <div>
                            <label for="trackContact" class="form-label">Phone Number or Email</label>
                            <input type="text" id="trackContact" class="form-control" placeholder="09171234567 or email@example.com" required>
                        </div>
                        <button type="submit" class="btn btn-brand" id="trackBookingBtn">
                            <i class="bi bi-search" aria-hidden="true"></i>
                            <span>Check Booking Status</span>
                        </button>
                    </form>
                </div>
                <div class="col-lg-7">
                    <div id="trackerEmptyState" class="card brand-card-warm rounded-4 p-4 text-center text-muted-brand small">
                        Your booking status, balance due, and receipt upload form will appear here.
                    </div>
                    <div id="trackerResultCard" class="card brand-card-warm rounded-4 p-4 d-none">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                            <div>
                                <div class="small text-muted-brand">Reference Code</div>
                                <strong class="fs-5" id="trackerResRef">—</strong>
                            </div>
                            <span class="badge rounded-pill text-bg-secondary" id="trackerResStatus">—</span>
                        </div>
                        <dl class="row small mb-3 g-1">
                            <dt class="col-sm-4 text-muted-brand">Event</dt>
                            <dd class="col-sm-8 mb-1" id="trackerResEvent">—</dd>
                            <dt class="col-sm-4 text-muted-brand">Total Price</dt>
                            <dd class="col-sm-8 mb-1 fw-semibold" id="trackerResTotal">₱0.00</dd>
                            <dt class="col-sm-4 text-muted-brand">Amount Paid</dt>
                            <dd class="col-sm-8 mb-1" id="trackerResPaid">₱0.00</dd>
                            <dt class="col-sm-4 text-muted-brand">Balance Due</dt>
                            <dd class="col-sm-8 mb-1 fw-bold text-chocolate" id="trackerResBalance">₱0.00</dd>
                        </dl>
                        <hr class="brand-divider my-3">
                        <h3 class="h6 mb-3">Upload Payment Receipt</h3>
                        <form id="uploadReceiptForm" class="row g-2" novalidate>
                            <div class="col-md-6">
                                <label for="receiptStage" class="form-label small">Payment Stage</label>
                                <select id="receiptStage" class="form-select form-select-sm" required>
                                    <option value="Down_Payment">50% Down Payment</option>
                                    <option value="Full_Balance">Remaining / Full Balance</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label for="receiptAmount" class="form-label small">Amount Claimed (₱)</label>
                                <input type="number" step="0.01" min="1" id="receiptAmount" class="form-control form-control-sm" placeholder="3000" required>
                            </div>
                            <div class="col-md-6">
                                <label for="receiptRefNum" class="form-label small">Payment Reference #</label>
                                <input type="text" id="receiptRefNum" class="form-control form-control-sm" placeholder="e.g. GCASH-123456" required>
                            </div>
                            <div class="col-md-6">
                                <label for="receiptFile" class="form-label small">Receipt Image (JPG/PNG/WEBP)</label>
                                <input type="file" id="receiptFile" class="form-control form-control-sm" accept="image/jpeg,image/png,image/webp" required>
                            </div>
                            <div class="col-12 mt-2">
                                <button type="submit" class="btn btn-brand btn-sm-touch" id="uploadReceiptBtn">
                                    <i class="bi bi-upload" aria-hidden="true"></i>
                                    <span>Submit Payment Receipt</span>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </section>

        <!-- FAQ Accordion -->
        <section aria-labelledby="faq-heading">
            <h2 id="faq-heading" class="h3 text-center mb-4">Frequently Asked Questions</h2>
            <div class="accordion brand-accordion mx-auto" id="faqAccordion">
                <?php foreach ($faqs as $index => $faq): ?>
                    <?php $isFirst = $index === 0; ?>
                    <div class="accordion-item">
                        <h3 class="accordion-header" id="heading-<?= e($faq['id']) ?>">
                            <button class="accordion-button <?= $isFirst ? '' : 'collapsed' ?>"
                                    type="button"
                                    data-bs-toggle="collapse"
                                    data-bs-target="#collapse-<?= e($faq['id']) ?>"
                                    aria-expanded="<?= $isFirst ? 'true' : 'false' ?>"
                                    aria-controls="collapse-<?= e($faq['id']) ?>">
                                <?= e($faq['question']) ?>
                            </button>
                        </h3>
                        <div id="collapse-<?= e($faq['id']) ?>"
                             class="accordion-collapse collapse <?= $isFirst ? 'show' : '' ?>"
                             aria-labelledby="heading-<?= e($faq['id']) ?>"
                             data-bs-parent="#faqAccordion">
                            <div class="accordion-body text-muted-brand">
                                <?= e($faq['answer']) ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>
    </div>
</main>

<?php require SHARED_PATH . '/components/footer.php'; ?>
