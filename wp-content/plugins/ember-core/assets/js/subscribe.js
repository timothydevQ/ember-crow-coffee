/* One-time vs Subscribe & save toggle on the product page. */
(() => {
  document.querySelectorAll('[data-ec-purchase]').forEach((box) => {
    const interval = box.querySelector('.ec-purchase__interval');
    const sync = () => {
      const sub = box.querySelector('input[name="ec_purchase"]:checked')?.value === 'sub';
      interval.hidden = !sub;
      box.classList.toggle('is-sub', sub);
      const btn = box.closest('form')?.querySelector('.single_add_to_cart_button');
      if (btn) btn.textContent = sub ? 'Subscribe' : (btn.dataset.ecLabel ||= btn.textContent);
    };
    box.addEventListener('change', sync);
    sync();
  });
})();
