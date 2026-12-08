/**
 * Customer-facing interactions:
 * - Category filtering on Our Grazing Tables & Gallery
 * - Gallery Lightbox modal
 * - Contact Inquiry form validation + toast feedback
 */

document.addEventListener('DOMContentLoaded', () => {
  initFallingLeaves();
  initCategoryFilters();
  initGalleryLightbox();
  initContactInquiryForm();
});

function initFallingLeaves() {
  if (document.body.classList.contains('owner-body')) return;
  if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;

  const layer = document.createElement('div');
  layer.className = 'falling-leaves-layer';
  layer.setAttribute('aria-hidden', 'true');

  const leafCount = 12;
  for (let i = 0; i < leafCount; i += 1) {
    const leaf = document.createElement('span');
    leaf.className = i % 3 === 0 ? 'falling-leaf falling-leaf--golden' : 'falling-leaf';
    const leftPct = Math.round(((i + 0.5) / leafCount) * 96) + (i % 2 === 0 ? 1 : -1);
    const duration = 14 + (i % 5) * 2.5;
    const delay = -((i * 1.9) % 14);
    const size = 20 + (i % 4) * 5;

    leaf.style.setProperty('--leaf-left', `${Math.max(2, Math.min(96, leftPct))}%`);
    leaf.style.setProperty('--leaf-duration', `${duration}s`);
    leaf.style.setProperty('--leaf-delay', `${delay}s`);
    leaf.style.setProperty('--leaf-size', `${size}px`);
    layer.appendChild(leaf);
  }

  document.body.prepend(layer);
}

function initCategoryFilters() {
  const filterGroups = document.querySelectorAll('[data-filter-group]');
  filterGroups.forEach((group) => {
    const targetSelector = group.getAttribute('data-filter-target');
    const emptyEl = document.querySelector(group.getAttribute('data-filter-empty') || '');
    const buttons = group.querySelectorAll('[data-filter-value]');

    buttons.forEach((btn) => {
      btn.addEventListener('click', () => {
        const selected = btn.getAttribute('data-filter-value');
        buttons.forEach((b) => {
          b.classList.remove('active');
          b.setAttribute('aria-pressed', 'false');
        });
        btn.classList.add('active');
        btn.setAttribute('aria-pressed', 'true');

        const items = document.querySelectorAll(targetSelector);
        let visibleCount = 0;

        items.forEach((item) => {
          const itemCategory = item.getAttribute('data-category');
          const matches = selected === 'all' || itemCategory === selected;
          item.classList.toggle('d-none', !matches);
          if (matches) visibleCount += 1;
        });

        if (emptyEl) {
          emptyEl.classList.toggle('d-none', visibleCount > 0);
        }
      });
    });
  });
}

function initGalleryLightbox() {
  const modalEl = document.getElementById('galleryLightboxModal');
  if (!modalEl || typeof bootstrap === 'undefined') return;

  const modal = new bootstrap.Modal(modalEl);
  const titleEl = document.getElementById('lightboxTitle');
  const metaEl = document.getElementById('lightboxMeta');
  const captionEl = document.getElementById('lightboxCaption');
  const photoLabelEl = document.getElementById('lightboxPhotoLabel');
  const imageEl = document.getElementById('lightboxImage');
  const placeholderEl = document.getElementById('lightboxPlaceholder');

  document.querySelectorAll('[data-lightbox-title]').forEach((trigger) => {
    trigger.addEventListener('click', () => {
      const title = trigger.getAttribute('data-lightbox-title') || '';
      const category = trigger.getAttribute('data-lightbox-category') || '';
      const guests = trigger.getAttribute('data-lightbox-guests') || '';
      const caption = trigger.getAttribute('data-lightbox-caption') || '';
      const imageUrl = trigger.getAttribute('data-lightbox-image') || '';

      titleEl.textContent = title;
      metaEl.textContent = `${category} · ${guests}`;
      captionEl.textContent = caption;
      if (photoLabelEl) {
        photoLabelEl.textContent = title;
      }

      if (imageEl && placeholderEl) {
        if (imageUrl) {
          imageEl.src = imageUrl;
          imageEl.alt = title;
          imageEl.classList.remove('d-none');
          placeholderEl.classList.add('d-none');
        } else {
          imageEl.classList.add('d-none');
          placeholderEl.classList.remove('d-none');
        }
      }

      modal.show();
    });
  });
}

function initContactInquiryForm() {
  const form = document.getElementById('contactInquiryForm');
  if (!form) return;

  form.addEventListener('submit', (event) => {
    event.preventDefault();
    let isValid = true;

    const requiredFields = form.querySelectorAll('[required]');
    requiredFields.forEach((field) => {
      const value = field.value.trim();
      let fieldValid = value !== '';

      if (fieldValid && field.type === 'email') {
        fieldValid = /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value);
      }

      field.classList.toggle('is-invalid', !fieldValid);
      field.classList.toggle('is-valid', fieldValid);
      if (!fieldValid) isValid = false;
    });

    if (!isValid) {
      if (window.MardiUI) {
        window.MardiUI.showToast('Please complete the highlighted fields before sending.', 'error');
      }
      return;
    }

    form.reset();
    requiredFields.forEach((field) => field.classList.remove('is-valid', 'is-invalid'));

    if (window.MardiUI) {
      window.MardiUI.showToast('Thank you! Your inquiry has been received. We will reply within 24 hours.', 'success');
    }
  });
}
