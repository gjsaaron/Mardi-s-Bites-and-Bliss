/**
 * Owner Calendar view switcher (Month / Week / Day).
 */

document.addEventListener('DOMContentLoaded', () => {
  const buttons = document.querySelectorAll('[data-cal-view]');
  const panels = document.querySelectorAll('[data-cal-panel]');
  if (buttons.length === 0) return;

  buttons.forEach((btn) => {
    btn.addEventListener('click', () => {
      const target = btn.getAttribute('data-cal-view');
      buttons.forEach((b) => {
        const isActive = b === btn;
        b.classList.toggle('btn-brand', isActive);
        b.classList.toggle('btn-brand-outline', !isActive);
        b.setAttribute('aria-pressed', String(isActive));
      });
      panels.forEach((panel) => {
        panel.classList.toggle('d-none', panel.getAttribute('data-cal-panel') !== target);
      });
    });
  });
});
