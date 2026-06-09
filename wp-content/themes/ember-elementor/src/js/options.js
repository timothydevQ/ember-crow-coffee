/**
 * Size / grind buttons ↔ WooCommerce's native variation <select> (which stays the source of truth).
 */
export function initOptions() {
  document.querySelectorAll('.ec-options').forEach((group) => {
    const select = group.nextElementSibling?.querySelector('select');
    if (!select) return;
    const buttons = [...group.querySelectorAll('.ec-option')];

    const sync = () => {
      const enabled = new Set([...select.options].filter((o) => o.value && !o.disabled).map((o) => o.value));
      buttons.forEach((b) => {
        b.setAttribute('aria-pressed', String(b.dataset.value === select.value));
        b.disabled = enabled.size > 0 && !enabled.has(b.dataset.value);
      });
    };

    buttons.forEach((b) =>
      b.addEventListener('click', () => {
        select.value = b.dataset.value;
        select.dispatchEvent(new Event('change', { bubbles: true }));
        window.jQuery?.(select).trigger('change');
        sync();
      })
    );
    select.addEventListener('change', sync);
    window.jQuery?.(select.form).on('woocommerce_update_variation_values reset_data', sync);
    sync();
  });
}
