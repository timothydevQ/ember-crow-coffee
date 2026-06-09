/**
 * Mobile navigation toggle. The menu is a plain list in the header; below the desktop
 * breakpoint the toggle opens it as a full-width panel. Escape and outside clicks close it.
 */
export function initHeader() {
  const header = document.querySelector('[data-ec-header]');
  const toggle = header?.querySelector('[data-ec-menu-toggle]');
  if (!toggle) return;

  const setOpen = (open) => {
    header.classList.toggle('is-menu-open', open);
    toggle.setAttribute('aria-expanded', String(open));
  };

  toggle.addEventListener('click', () => setOpen(toggle.getAttribute('aria-expanded') !== 'true'));
  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape' && header.classList.contains('is-menu-open')) {
      setOpen(false);
      toggle.focus();
    }
  });
  document.addEventListener('click', (e) => {
    if (!header.contains(e.target)) setOpen(false);
  });
  window.matchMedia('(min-width: 1080px)').addEventListener('change', () => setOpen(false));
}
