import { initOptions } from './options.js';
import { initCountdown } from './countdown.js';
import { initHeader } from './header.js';

const ready = (fn) => (document.readyState !== 'loading' ? fn() : document.addEventListener('DOMContentLoaded', fn));

ready(() => {
  initHeader();
  initOptions();
  initCountdown(window.EmberTheme || {});
});
