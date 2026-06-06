/* Brew ratio calculator: edit coffee OR water, the other follows. Ratios come from PHP (BrewRatio). */
(() => {
  const { methods } = window.EmberBrew || {};
  if (!methods) return;

  document.querySelectorAll('[data-ec-brew]').forEach((form) => {
    const method = form.elements.method;
    const coffee = form.elements.coffee;
    const water = form.elements.water;
    const out = form.querySelector('.ec-brew__ratio');

    const describe = () => {
      const m = methods[method.value];
      const c = Number(coffee.value);
      const w = Number(water.value);
      const unit = method.value === 'espresso' ? 'g out' : 'g water';
      out.textContent = `1:${m.ratio} — ${c} g coffee → ${w} ${unit}`;
    };
    const fromCoffee = () => { water.value = Math.round(Number(coffee.value) * methods[method.value].ratio); describe(); };
    const fromWater = () => { coffee.value = (Number(water.value) / methods[method.value].ratio).toFixed(1); describe(); };
    const reset = () => { coffee.value = methods[method.value].dose; fromCoffee(); };

    coffee.addEventListener('input', fromCoffee);
    water.addEventListener('input', fromWater);
    method.addEventListener('change', reset);
    reset();
  });
})();
