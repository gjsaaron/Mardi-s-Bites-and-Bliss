<?php
require_once dirname(__DIR__) . '/shared/config/config.php';
require_once SHARED_PATH . '/components/badges.php';
require_once SHARED_PATH . '/components/cards.php';
require_once MODULES_PATH . '/packages/data.php';
require_once MODULES_PATH . '/bookings/availability.php';

$pageTitle = 'Book a Grazing Table';
$currentPage = 'book';
$extraCss = ['customer.css', 'booking.css'];
$extraJs = ['customer.js', 'booking.js'];

$packages = get_live_catalog_packages();
$addons = get_live_catalog_addons();
$eventTypes = get_booking_event_types();
$unavailableDates = [];
$paymentChannels = get_payment_channels();
$siteSettings = SettingsService::getSettings();
$dpRate = (float) ($siteSettings['down_payment_rate'] ?? DOWN_PAYMENT_RATE);
$dpPct = (int) ($siteSettings['down_payment_percent'] ?? 50);
$balPct = max(0, 100 - $dpPct);
$prepLeadDays = (int) ($siteSettings['prep_lead_days'] ?? 3);
$leadOffsetDays = $prepLeadDays > 0 ? ($prepLeadDays + 1) : 0;
$earliestBookDate = date('M j, Y', strtotime("+{$leadOffsetDays} days"));

$preselectedPackage = trim((string) ($_GET['package'] ?? ''));
if ($preselectedPackage === '' && isset($packages[0])) {
    $preselectedPackage = $packages[0]['id'];
}

require SHARED_PATH . '/components/head.php';
require SHARED_PATH . '/components/navbar.php';
?>

<main id="main-content" class="py-4 py-md-5 booking-page-main">
    <div class="container">
        <header class="text-center mb-4">
            <h1 class="display-5 mb-2">Book Your Grazing Table</h1>
            <p class="text-muted-brand mb-0">
                No account needed. Complete the three steps below to request your date.
            </p>
        </header>

        <!-- 3-Step Booking Wizard -->
        <form id="bookingWizard"
              data-unavailable-dates="<?= e(json_encode($unavailableDates, JSON_THROW_ON_ERROR)) ?>"
              data-down-payment-rate="<?= e((string) $dpRate) ?>"
              data-prep-lead-days="<?= e((string) $prepLeadDays) ?>"
              novalidate>

            <!-- Progress Stepper -->
            <div class="booking-stepper" role="navigation" aria-label="Booking progress">
                <div class="stepper-item is-active" data-stepper-item="1">
                    <span class="stepper-circle">1</span>
                    <span class="stepper-label">Event Details</span>
                </div>
                <div class="stepper-item" data-stepper-item="2">
                    <span class="stepper-circle">2</span>
                    <span class="stepper-label">Menu &amp; Add-ons</span>
                </div>
                <div class="stepper-item" data-stepper-item="3">
                    <span class="stepper-circle">3</span>
                    <span class="stepper-label">Review &amp; Confirm</span>
                </div>
            </div>

            <div class="row g-4 align-items-start">
                <!-- Main Form Steps -->
                <div class="col-lg-8">
                    <!-- Step 1: Event Details -->
                    <section class="card brand-card leaf-frame rounded-4 shadow-sm p-4 p-md-5" data-step-panel="1" aria-labelledby="step1-heading">
                        <h2 id="step1-heading" class="h4 mb-1">1. Event Details</h2>
                        <p class="small text-muted-brand mb-4">Tell us when and where you are celebrating. Crossed-out dates are already fully booked.</p>

                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="eventType" class="form-label">Event Type</label>
                                <select id="eventType" name="event_type" class="form-select" required>
                                    <option value="">Select Event Type</option>
                                    <?php foreach ($eventTypes as $type): ?>
                                        <option value="<?= e($type) ?>"><?= e($type === 'Other' ? 'Other (Please specify)' : $type) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <div class="invalid-feedback">Please select your event type.</div>
                                <div id="eventTypeOtherWrap" class="mt-2 d-none">
                                    <label for="eventTypeOther" class="form-label small">Specify Event Type</label>
                                    <input type="text" id="eventTypeOther" name="event_type_other" class="form-control" placeholder="e.g. Housewarming, Gender Reveal">
                                    <div class="invalid-feedback">Please specify your event type.</div>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <label for="eventTime" class="form-label">Event Time</label>
                                <select id="eventTime" name="event_time" class="form-select" required>
                                    <option value="">Select Time</option>
                                    <option value="8:00 AM">8:00 AM</option>
                                    <option value="9:00 AM">9:00 AM</option>
                                    <option value="10:00 AM">10:00 AM</option>
                                    <option value="11:00 AM">11:00 AM</option>
                                    <option value="12:00 PM">12:00 PM</option>
                                    <option value="1:00 PM">1:00 PM</option>
                                    <option value="2:00 PM">2:00 PM</option>
                                    <option value="3:00 PM">3:00 PM</option>
                                    <option value="4:00 PM">4:00 PM</option>
                                    <option value="5:00 PM">5:00 PM</option>
                                    <option value="6:00 PM">6:00 PM</option>
                                    <option value="7:00 PM">7:00 PM</option>
                                    <option value="8:00 PM">8:00 PM</option>
                                </select>
                                <div class="invalid-feedback">Please select an event time.</div>
                            </div>

                            <!-- Interactive Date Picker with Visibly Disabled Unavailable Dates -->
                            <div class="col-12">
                                <label for="eventDate" class="form-label">
                                    Event Date
                                    <span class="fw-normal text-muted-brand ms-2">Selected: <strong id="selectedDateDisplay">Not selected</strong></span>
                                </label>
                                <div class="small text-muted-brand mb-2">
                                    <i class="bi bi-info-circle me-1 text-golden" aria-hidden="true"></i>
                                    Orders require at least <strong><?= e((string) $prepLeadDays) ?> days advance prep notice</strong> (earliest bookable date: <strong><?= e($earliestBookDate) ?></strong>).
                                </div>
                                <input type="hidden" id="eventDate" name="event_date" required>
                                <div class="booking-calendar-card">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <button type="button" class="btn btn-brand-outline btn-sm-touch" id="calendarPrevMonth" aria-label="Previous month">
                                            <i class="bi bi-chevron-left" aria-hidden="true"></i>
                                        </button>
                                        <strong id="calendarMonthLabel" class="font-heading fs-5">Month Year</strong>
                                        <button type="button" class="btn btn-brand-outline btn-sm-touch" id="calendarNextMonth" aria-label="Next month">
                                            <i class="bi bi-chevron-right" aria-hidden="true"></i>
                                        </button>
                                    </div>
                                    <div class="booking-calendar-grid mb-1" aria-hidden="true">
                                        <div class="calendar-weekday">Sun</div>
                                        <div class="calendar-weekday">Mon</div>
                                        <div class="calendar-weekday">Tue</div>
                                        <div class="calendar-weekday">Wed</div>
                                        <div class="calendar-weekday">Thu</div>
                                        <div class="calendar-weekday">Fri</div>
                                        <div class="calendar-weekday">Sat</div>
                                    </div>
                                    <div class="booking-calendar-grid" id="bookingCalendarGrid" role="group" aria-label="Available event dates"></div>
                                    <div class="d-flex flex-wrap gap-3 small text-muted-brand mt-3">
                                        <span><span class="calendar-legend-dot calendar-legend-dot--available me-1"></span>Available</span>
                                        <span><span class="calendar-legend-dot calendar-legend-dot--selected me-1"></span>Selected</span>
                                        <span><span class="calendar-legend-dot calendar-legend-dot--unavailable me-1"></span>Unavailable / Booked</span>
                                    </div>
                                </div>
                                <div class="invalid-feedback">Please pick an available date from the calendar.</div>
                            </div>

                            <div class="col-md-5">
                                <label for="guestCount" class="form-label">Estimated Guest Count</label>
                                <input type="number" id="guestCount" name="guest_count" class="form-control" min="15" max="300" value="35" placeholder="e.g. 40" required>
                                <div class="invalid-feedback">Minimum guest count is 15 guests.</div>
                            </div>

                            <div class="col-md-7">
                                <label for="eventVenue" class="form-label">Event Venue &amp; City</label>
                                <input type="text" id="eventVenue" name="venue" class="form-control" placeholder="e.g. Blue Leaf Cosmopolitan, Quezon City" required>
                                <div class="invalid-feedback">Please enter the event venue or city.</div>
                            </div>
                        </div>
                    </section>

                    <!-- Step 2: Menu & Add-ons -->
                    <section class="card brand-card leaf-frame rounded-4 shadow-sm p-4 p-md-5 d-none" data-step-panel="2" aria-labelledby="step2-heading">
                        <h2 id="step2-heading" class="h4 mb-1">2. Menu &amp; Add-ons</h2>
                        <p class="small text-muted-brand mb-4">Choose your grazing table package, optional add-ons, and any dietary notes.</p>

                        <h3 class="h6 mb-2">Select a Grazing Package</h3>
                        <div class="row g-3 mb-2" id="bookingPackagesContainer">
                            <?php foreach ($packages as $pkg): ?>
                                <?php
                                $isSelected = ($pkg['id'] === $preselectedPackage);
                                $tiers = $pkg['tiers'] ?? [];
                                $firstTier = $tiers[0] ?? null;
                                $displayPrice = $firstTier ? (float) $firstTier['price'] : (float) $pkg['price'];
                                ?>
                                <div class="col-md-6">
                                    <div class="package-select-card d-flex flex-column h-100 <?= $isSelected ? 'is-selected' : '' ?>">
                                        <label class="d-flex justify-content-between align-items-start gap-2 mb-1 cursor-pointer">
                                            <div class="form-check mb-0">
                                                <input class="form-check-input"
                                                       type="radio"
                                                       name="package_id"
                                                       value="<?= e($pkg['id']) ?>"
                                                       data-package-name="<?= e($pkg['name']) ?>"
                                                       <?= $isSelected ? 'checked' : '' ?>>
                                                <span class="fw-semibold ms-1"><?= e($pkg['name']) ?></span>
                                            </div>
                                            <span class="fw-bold text-chocolate" data-pkg-price-display><?= e(format_peso($displayPrice)) ?></span>
                                        </label>
                                        <p class="small text-muted-brand ps-4 mb-2 flex-grow-1"><?= e($pkg['summary']) ?></p>
                                        <?php if (!empty($tiers)): ?>
                                            <div class="ps-4">
                                                <select class="form-select form-select-sm package-pax-select" aria-label="Select pax for <?= e($pkg['name']) ?>">
                                                    <?php foreach ($tiers as $t): ?>
                                                        <option value="<?= e((string) $t['id']) ?>"
                                                                data-pax-count="<?= e((string) $t['pax_count']) ?>"
                                                                data-tier-price="<?= e((string) $t['price']) ?>">
                                                            <?= e((string) $t['pax_count']) ?> pax &mdash; <?= e(format_peso((float) $t['price'])) ?>
                                                        </option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <div id="packageSelectionFeedback" class="text-danger small mb-4 d-none">
                            Please choose a grazing package to continue.
                        </div>

                        <hr class="brand-divider">

                        <h3 class="h6 mb-3">Optional Add-ons</h3>
                        <div class="d-flex flex-column gap-2 mb-4" id="bookingAddonsContainer">
                            <?php foreach ($addons as $addon): ?>
                                <?php $addonTiers = !empty($addon['tiers']) ? $addon['tiers'] : [['id' => $addon['id'], 'pax_label' => '', 'price' => $addon['price']]]; ?>
                                <?php foreach ($addonTiers as $tier): ?>
                                    <?php $tierLabel = $tier['pax_label'] !== '' ? ($addon['name'] . ' (' . $tier['pax_label'] . ')') : $addon['name']; ?>
                                    <label class="addon-toggle-row d-flex justify-content-between align-items-center gap-3">
                                        <div class="form-check mb-0">
                                            <input class="form-check-input"
                                                   type="checkbox"
                                                   name="addons[]"
                                                   value="<?= e((string) $tier['id']) ?>"
                                                   data-addon-tier-id="<?= e((string) $tier['id']) ?>"
                                                   data-addon-name="<?= e($tierLabel) ?>"
                                                   data-addon-price="<?= e((string) $tier['price']) ?>">
                                            <span class="form-check-label">
                                                <span class="fw-semibold d-block"><?= e($tierLabel) ?></span>
                                                <span class="small text-muted-brand"><?= e($addon['description']) ?></span>
                                            </span>
                                        </div>
                                        <span class="fw-semibold text-chocolate text-nowrap">+<?= e(format_peso((float) $tier['price'])) ?></span>
                                    </label>
                                <?php endforeach; ?>
                            <?php endforeach; ?>
                        </div>

                        <div class="row g-3">
                            <div class="col-12">
                                <span class="form-label d-block">Dietary Preferences &amp; Allergies</span>
                                <div class="d-flex flex-wrap gap-3">
                                    <!-- Optional Down Payment Receipt Upload (P1-6 / FR-03) -->
                        <div class="card brand-card rounded-4 p-3 p-md-4 mb-4 border">
                            <h3 class="h6 mb-1">Already Paid 50% Down Payment? (Optional)</h3>
                            <p class="small text-muted-brand mb-3">
                                You may attach your GCash/Maya/BPI deposit screenshot now, or upload it later using the Reference Tracker.
                            </p>
                            <div class="row g-2">
                                <div class="col-md-5">
                                    <label for="bookingReceiptFile" class="form-label small mb-1">Receipt Image (JPG/PNG/WEBP)</label>
                                    <input type="file" id="bookingReceiptFile" class="form-control form-control-sm" accept="image/jpeg,image/png,image/webp">
                                </div>
                                <div class="col-md-3">
                                    <label for="bookingAmountClaimed" class="form-label small mb-1">Amount Paid (₱)</label>
                                    <input type="number" step="0.01" min="1" id="bookingAmountClaimed" class="form-control form-control-sm" placeholder="0.00">
                                </div>
                                <div class="col-md-4">
                                    <label for="bookingReceiptRef" class="form-label small mb-1">Payment Reference #</label>
                                    <input type="text" id="bookingReceiptRef" class="form-control form-control-sm" maxlength="120" placeholder="e.g. GCASH-123456">
                                </div>
                            </div>
                        </div>

                        <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="allergyPorkFree" name="allergies[]" value="Pork-free">
                                        <label class="form-check-label" for="allergyPorkFree">Pork-free</label>
                                    </div>
                                    <!-- Optional Down Payment Receipt Upload (P1-6 / FR-03) -->
                        <div class="card brand-card rounded-4 p-3 p-md-4 mb-4 border">
                            <h3 class="h6 mb-1">Already Paid 50% Down Payment? (Optional)</h3>
                            <p class="small text-muted-brand mb-3">
                                You may attach your GCash/Maya/BPI deposit screenshot now, or upload it later using the Reference Tracker.
                            </p>
                            <div class="row g-2">
                                <div class="col-md-5">
                                    <label for="bookingReceiptFile" class="form-label small mb-1">Receipt Image (JPG/PNG/WEBP)</label>
                                    <input type="file" id="bookingReceiptFile" class="form-control form-control-sm" accept="image/jpeg,image/png,image/webp">
                                </div>
                                <div class="col-md-3">
                                    <label for="bookingAmountClaimed" class="form-label small mb-1">Amount Paid (₱)</label>
                                    <input type="number" step="0.01" min="1" id="bookingAmountClaimed" class="form-control form-control-sm" placeholder="0.00">
                                </div>
                                <div class="col-md-4">
                                    <label for="bookingReceiptRef" class="form-label small mb-1">Payment Reference #</label>
                                    <input type="text" id="bookingReceiptRef" class="form-control form-control-sm" maxlength="120" placeholder="e.g. GCASH-123456">
                                </div>
                            </div>
                        </div>

                        <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="allergyNutFree" name="allergies[]" value="Nut-free">
                                        <label class="form-check-label" for="allergyNutFree">Nut-free</label>
                                    </div>
                                    <!-- Optional Down Payment Receipt Upload (P1-6 / FR-03) -->
                        <div class="card brand-card rounded-4 p-3 p-md-4 mb-4 border">
                            <h3 class="h6 mb-1">Already Paid 50% Down Payment? (Optional)</h3>
                            <p class="small text-muted-brand mb-3">
                                You may attach your GCash/Maya/BPI deposit screenshot now, or upload it later using the Reference Tracker.
                            </p>
                            <div class="row g-2">
                                <div class="col-md-5">
                                    <label for="bookingReceiptFile" class="form-label small mb-1">Receipt Image (JPG/PNG/WEBP)</label>
                                    <input type="file" id="bookingReceiptFile" class="form-control form-control-sm" accept="image/jpeg,image/png,image/webp">
                                </div>
                                <div class="col-md-3">
                                    <label for="bookingAmountClaimed" class="form-label small mb-1">Amount Paid (₱)</label>
                                    <input type="number" step="0.01" min="1" id="bookingAmountClaimed" class="form-control form-control-sm" placeholder="0.00">
                                </div>
                                <div class="col-md-4">
                                    <label for="bookingReceiptRef" class="form-label small mb-1">Payment Reference #</label>
                                    <input type="text" id="bookingReceiptRef" class="form-control form-control-sm" maxlength="120" placeholder="e.g. GCASH-123456">
                                </div>
                            </div>
                        </div>

                        <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="allergyVegetarian" name="allergies[]" value="Vegetarian-friendly">
                                        <label class="form-check-label" for="allergyVegetarian">Vegetarian-friendly</label>
                                    </div>
                                </div>
                            </div>
                            <div class="col-12">
                                <label for="specialRequests" class="form-label">Special Requests or Theme Notes</label>
                                <textarea id="specialRequests" name="special_requests" class="form-control" rows="3" placeholder="e.g. Garden cream &amp; olive motif, specific cheese preference, or gate pass details..."></textarea>
                            </div>
                        </div>
                    </section>

                    <!-- Step 3: Review & Confirm -->
                    <section class="card brand-card leaf-frame rounded-4 shadow-sm p-4 p-md-5 d-none" data-step-panel="3" aria-labelledby="step3-heading">
                        <h2 id="step3-heading" class="h4 mb-1">3. Review &amp; Confirm</h2>
                        <p class="small text-muted-brand mb-4">Enter your contact details and review your price breakdown before submitting.</p>

                        <div class="row g-3 mb-4">
                            <div class="col-md-6">
                                <label for="contactName" class="form-label">Full Name</label>
                                <input type="text" id="contactName" name="contact_name" class="form-control" placeholder="e.g. Camille Santos" required>
                                <div class="invalid-feedback">Please enter your full name.</div>
                            </div>
                            <div class="col-md-6">
                                <label for="contactPhone" class="form-label">Mobile Number</label>
                                <input type="tel" id="contactPhone" name="contact_phone" class="form-control" maxlength="16" placeholder="09171234567 or +639171234567" required>
                                <div class="invalid-feedback">Please enter a valid 11-digit Philippine mobile number.</div>
                            </div>
                            <div class="col-md-6">
                                <label for="contactEmail" class="form-label">Email Address</label>
                                <input type="email" id="contactEmail" name="contact_email" class="form-control" placeholder="camille@example.com" required>
                                <div class="invalid-feedback">Please enter a valid email address.</div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label d-block">Preferred Update Channel <span class="text-danger">*</span></label>
                                <div id="preferredChannelGroup" class="d-flex flex-wrap gap-3 pt-1">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="preferred_channels[]" id="channelSms" value="SMS / Viber">
                                        <label class="form-check-label" for="channelSms">SMS / Viber</label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="preferred_channels[]" id="channelEmail" value="Email" checked>
                                        <label class="form-check-label" for="channelEmail">Email</label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="preferred_channels[]" id="channelMessenger" value="Messenger">
                                        <label class="form-check-label" for="channelMessenger">Facebook Messenger</label>
                                    </div>
                                </div>
                                <div id="preferredChannelFeedback" class="invalid-feedback d-none">Please select at least one preferred update channel.</div>
                            </div>
                        </div>

                        <!-- Price & Event Breakdown -->
                        <div class="card brand-card-warm rounded-4 p-3 p-md-4 mb-4">
                            <h3 class="h6 mb-3">Booking Summary</h3>
                            <dl class="row mb-0 small g-2">
                                <dt class="col-sm-4 text-muted-brand">Event</dt>
                                <dd class="col-sm-8 mb-1 fw-semibold" id="reviewEventSummary">—</dd>
                                <dt class="col-sm-4 text-muted-brand">Venue</dt>
                                <dd class="col-sm-8 mb-1" id="reviewVenueSummary">—</dd>
                                <dt class="col-sm-4 text-muted-brand">Package</dt>
                                <dd class="col-sm-8 mb-1" id="reviewPackageLine">—</dd>
                                <dt class="col-sm-4 text-muted-brand">Add-ons</dt>
                                <dd class="col-sm-8 mb-1" id="reviewAddonsLine">None</dd>
                            </dl>
                            <hr class="brand-divider my-3">
                            <div class="d-flex justify-content-between fw-bold mb-1">
                                <span>Total Estimated Amount</span>
                                <span id="reviewTotal">₱0</span>
                            </div>
                            <div class="d-flex justify-content-between text-chocolate fw-semibold small mb-1">
                                <span><?= e((string) $dpPct) ?>% Down Payment (to reserve date)</span>
                                <span id="reviewDownPayment">₱0</span>
                            </div>
                            <div class="d-flex justify-content-between text-muted-brand small">
                                <span><?= e((string) $balPct) ?>% Balance (due on event day)</span>
                                <span id="reviewBalance">₱0</span>
                            </div>
                        </div>

                        <!-- Optional Down Payment Receipt Upload (P1-6 / FR-03) -->
                        <div class="card brand-card rounded-4 p-3 p-md-4 mb-4 border">
                            <h3 class="h6 mb-1">Already Paid <?= e((string) $dpPct) ?>% Down Payment? (Optional)</h3>
                            <p class="small text-muted-brand mb-3">
                                Scan the QR code or transfer to our official account below, then attach your deposit screenshot (or upload it later using the Reference Tracker).
                            </p>
                            <div class="row g-3 align-items-start">
                                <div class="col-md-5">
                                    <div class="p-3 rounded-3 bg-white border text-center">
                                        <img src="<?= e(ASSETS_URL) ?>/images/payment-qr-placeholder.svg"
                                             alt="GCash / Maya QR Code Placeholder"
                                             class="img-fluid rounded border bg-white p-1 mb-2"
                                             style="max-width: 140px;">
                                        <ul class="list-unstyled small text-start d-flex flex-column gap-1 mb-0">
                                            <?php foreach ($paymentChannels as $channel): ?>
                                                <li class="p-2 rounded bg-light border">
                                                    <div class="fw-semibold"><?= e($channel['method']) ?></div>
                                                    <div class="text-muted-brand"><?= e($channel['account_name']) ?> &middot; <?= e($channel['account_number']) ?></div>
                                                </li>
                                            <?php endforeach; ?>
                                        </ul>
                                    </div>
                                </div>
                                <div class="col-md-7">
                                    <div class="row g-2">
                                        <div class="col-12">
                                            <label for="bookingReceiptFile" class="form-label small mb-1">Receipt Image (JPG/PNG/WEBP)</label>
                                            <input type="file" id="bookingReceiptFile" class="form-control form-control-sm" accept="image/jpeg,image/png,image/webp">
                                        </div>
                                        <div class="col-sm-6">
                                            <label for="bookingAmountClaimed" class="form-label small mb-1">Amount Paid (₱)</label>
                                            <input type="number" step="0.01" min="1" id="bookingAmountClaimed" class="form-control form-control-sm" placeholder="0.00">
                                        </div>
                                        <div class="col-sm-6">
                                            <label for="bookingReceiptRef" class="form-label small mb-1">Payment Reference #</label>
                                            <input type="text" id="bookingReceiptRef" class="form-control form-control-sm" maxlength="120" placeholder="e.g. GCASH-123456">
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="termsConsent" required>
                            <label class="form-check-label" for="termsConsent">
                                I understand that a <?= e((string) $dpPct) ?>% down payment is required to confirm my booking date, and I agree to the booking terms.
                            </label>
                            <div class="invalid-feedback">Please agree to the booking terms before submitting.</div>
                        </div>
                    </section>

                    <!-- Navigation Controls -->
                    <div class="d-flex justify-content-between align-items-center gap-3 mt-4">
                        <button type="button" class="btn btn-brand-outline d-none" id="bookingPrevBtn">
                            <i class="bi bi-arrow-left" aria-hidden="true"></i>
                            <span>Previous</span>
                        </button>
                        <button type="button" class="btn btn-brand ms-auto" id="bookingNextBtn">
                            <span>Continue</span>
                            <i class="bi bi-arrow-right" aria-hidden="true"></i>
                        </button>
                        <button type="submit" class="btn btn-brand ms-auto d-none" id="bookingSubmitBtn">
                            <i class="bi bi-check2-circle" aria-hidden="true"></i>
                            <span>Confirm Booking Request</span>
                        </button>
                    </div>
                </div>

                <!-- Desktop Sticky Running Total Panel -->
                <aside class="col-lg-4 d-none d-lg-block" aria-label="Running total summary">
                    <div class="card brand-card rounded-4 shadow-sm p-4 booking-summary-card">
                        <h2 class="h5 mb-3">Running Total</h2>
                        <dl class="row small mb-3 g-2">
                            <dt class="col-5 text-muted-brand">Event Type</dt>
                            <dd class="col-7 text-end mb-0" id="summaryEventType">Not selected</dd>
                            <dt class="col-5 text-muted-brand">Date</dt>
                            <dd class="col-7 text-end mb-0" id="summaryEventDate">Not selected</dd>
                            <dt class="col-5 text-muted-brand">Time</dt>
                            <dd class="col-7 text-end mb-0" id="summaryEventTime">Not selected</dd>
                            <dt class="col-5 text-muted-brand">Guests</dt>
                            <dd class="col-7 text-end mb-0" id="summaryGuests">—</dd>
                        </dl>
                        <hr class="brand-divider my-3">
                        <div class="d-flex justify-content-between small mb-2">
                            <span id="summaryPackageName" class="text-muted-brand">Package</span>
                            <span id="summaryPackagePrice" class="fw-semibold">₱0</span>
                        </div>
                        <div class="d-flex justify-content-between small mb-3">
                            <span class="text-muted-brand">Add-ons</span>
                            <span id="summaryAddonsPrice" class="fw-semibold">₱0</span>
                        </div>
                        <div class="card brand-card-warm rounded-4 p-3">
                            <div class="d-flex justify-content-between fw-bold fs-5 mb-1">
                                <span>Total</span>
                                <span id="summaryTotal" class="text-chocolate">₱0</span>
                            </div>
                            <div class="d-flex justify-content-between small fw-semibold mb-1">
                                <span><?= e((string) $dpPct) ?>% Down Payment</span>
                                <span id="summaryDownPayment">₱0</span>
                            </div>
                            <div class="d-flex justify-content-between small text-muted-brand">
                                <span><?= e((string) $balPct) ?>% Balance</span>
                                <span id="summaryBalance">₱0</span>
                            </div>
                        </div>
                    </div>
                </aside>
            </div>
        </form>

        <!-- Mobile Sticky Bottom Running Total Bar -->
        <div class="mobile-total-bar d-lg-none" id="mobileTotalBar">
            <div class="container d-flex justify-content-between align-items-center">
                <div>
                    <div class="small text-muted-brand">Estimated Total</div>
                    <div class="fw-bold fs-5 text-chocolate" id="mobileRunningTotal">₱0</div>
                </div>
                <div class="text-end">
                    <div class="small text-muted-brand"><?= e((string) $dpPct) ?>% Down Payment</div>
                    <div class="fw-semibold" id="mobileDownPayment">₱0</div>
                </div>
            </div>
        </div>

        <!-- Confirmation Screen (Hidden until Step 3 submit) -->
        <section id="bookingConfirmation" class="card brand-card leaf-frame rounded-4 shadow-sm p-4 p-md-5 mx-auto d-none" aria-labelledby="confirm-heading">
            <div class="text-center mb-4">
                <div class="state-panel-icon mx-auto mb-3">
                    <i class="bi bi-check2-circle" aria-hidden="true"></i>
                </div>
                <h2 id="confirm-heading" class="h2 mb-2">Booking Request Received!</h2>
                <p class="text-muted-brand mb-3" id="confirmEventSummary">Your grazing table request has been logged.</p>
                <div class="d-inline-flex flex-wrap align-items-center justify-content-center gap-2">
                    <span class="badge rounded-pill text-bg-light border text-dark fs-6 px-3 py-2">
                        Reference: <strong id="confirmRefNumber">#MB-2026-0000</strong>
                    </span>
                    <?= render_status_badge('awaiting-payment') ?>
                </div>
            </div>

            <div class="row g-4 mb-4">
                <div class="col-md-6">
                    <div class="card brand-card-warm rounded-4 p-4 h-100">
                        <h3 class="h5 mb-2">Payment Instructions</h3>
                        <p class="small text-muted-brand mb-3">
                            To lock in your date, please send your <strong><?= e((string) $dpPct) ?>% down payment (<span id="confirmDownPayment">₱0</span>)</strong> via any of the channels below:
                        </p>
                        <div class="row g-3 align-items-center">
                            <div class="col-sm-7">
                                <ul class="list-unstyled small d-flex flex-column gap-2 mb-0">
                                    <?php foreach ($paymentChannels as $channel): ?>
                                        <li class="p-2 rounded bg-white border">
                                            <div class="fw-semibold"><?= e($channel['method']) ?></div>
                                            <div class="text-muted-brand"><?= e($channel['account_name']) ?> &middot; <?= e($channel['account_number']) ?></div>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                            <div class="col-sm-5 text-center">
                                <img src="<?= e(ASSETS_URL) ?>/images/payment-qr-placeholder.svg"
                                     alt="GCash / Maya QR Code Placeholder"
                                     class="img-fluid rounded border bg-white p-1"
                                     style="max-width: 130px;">
                                <div class="small text-muted-brand mt-1">Scan to Pay via GCash / Maya</div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="card brand-card rounded-4 shadow-sm p-4 h-100">
                        <h3 class="h5 mb-2">What Happens Next</h3>
                        <ol class="small text-muted-brand d-flex flex-column gap-2 ps-3 mb-0">
                            <li>We sent a copy of your booking summary to <strong id="confirmCustomerEmail">your email</strong>.</li>
                            <li>Reply with your payment screenshot so our team can mark your booking <strong>Confirmed</strong>.</li>
                            <li>Ingredient sourcing and prep begin <strong>3 days before</strong> your event.</li>
                            <li>You will receive a final setup &amp; arrival reminder <strong>2 days before</strong> your celebration.</li>
                        </ol>
                    </div>
                </div>
            </div>

            <div class="d-flex flex-wrap justify-content-center gap-3">
                <a class="btn btn-brand" href="<?= BASE_URL ?>/pages/track.php">Track Booking &amp; Upload Receipt</a>
                <a class="btn btn-brand-outline" href="<?= BASE_URL ?>/index.php">Back to Home</a>
                <a class="btn btn-brand-outline" href="<?= BASE_URL ?>/pages/book.php">Book Another Event</a>
            </div>
        </section>
    </div>
</main>

<?php require SHARED_PATH . '/components/footer.php'; ?>
