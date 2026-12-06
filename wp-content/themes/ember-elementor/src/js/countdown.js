/**
 * Live "next roast" countdown computed in the browser from the roast calendar
 * (roast weekdays, cutoff hour the night before, closed dates, roastery timezone).
 * Mirrors Ember\Core\Roasting\RoastSchedule so cached pages never show a stale deadline.
 */

/** Wall-clock parts of `date` in `timeZone`. */
function partsIn(date, timeZone) {
  const p = Object.fromEntries(
    new Intl.DateTimeFormat('en-US', { timeZone, year: 'numeric', month: '2-digit', day: '2-digit', hour: '2-digit', minute: '2-digit', hour12: false, weekday: 'short' })
      .formatToParts(date).map((x) => [x.type, x.value])
  );
  const isoDow = { Mon: 1, Tue: 2, Wed: 3, Thu: 4, Fri: 5, Sat: 6, Sun: 7 }[p.weekday];
  return { y: +p.year, m: +p.month, d: +p.day, h: +p.hour % 24, dow: isoDow };
}

const ymd = (y, m, d) => `${y}-${String(m).padStart(2, '0')}-${String(d).padStart(2, '0')}`;

/** Calendar math on a UTC "date-only" so DST never shifts a day. */
function addDays({ y, m, d }, n) {
  const t = new Date(Date.UTC(y, m - 1, d + n));
  return { y: t.getUTCFullYear(), m: t.getUTCMonth() + 1, d: t.getUTCDate(), dow: ((t.getUTCDay() + 6) % 7) + 1 };
}

/** Epoch ms of a wall-clock time in `timeZone` (iterative offset correction). */
function zonedToEpoch({ y, m, d }, hour, timeZone) {
  let guess = Date.UTC(y, m - 1, d, hour);
  for (let i = 0; i < 2; i++) {
    const p = partsIn(new Date(guess), timeZone);
    const asUtc = Date.UTC(p.y, p.m - 1, p.d, p.h);
    guess += Date.UTC(y, m - 1, d, hour) - asUtc;
  }
  return guess;
}

export function nextRoast(now, { roastDays, cutoffHour, closed = [], timezone }) {
  const local = partsIn(now, timezone);
  let day = addDays(local, local.h < cutoffHour ? 1 : 2);
  for (let i = 0; i < 30; i++) {
    if (roastDays.includes(day.dow) && !closed.includes(ymd(day.y, day.m, day.d))) {
      const before = addDays(day, -1);
      return { day, cutoff: zonedToEpoch(before, cutoffHour, timezone) };
    }
    day = addDays(day, 1);
  }
  return null;
}

export function initCountdown(cfg) {
  const targets = document.querySelectorAll('[data-ec-countdown]');
  if (!targets.length || !cfg.roastDays || !cfg.timezone) return;

  const weekday = (day, style = 'long') =>
    new Date(Date.UTC(day.y, day.m - 1, day.d, 12)).toLocaleDateString(undefined, { weekday: style, timeZone: 'UTC' });
  const cutoffLabel = (epoch) =>
    new Date(epoch).toLocaleString(undefined, { weekday: 'long', hour: 'numeric', timeZone: cfg.timezone });

  // Fill whichever slots a target provides: full sentence, compact header form, day, clock, deadline.
  const render = () => {
    const r = nextRoast(new Date(), cfg);
    if (!r) return;
    const left = r.cutoff - Date.now();
    const h = Math.floor(left / 3.6e6);
    const m = Math.floor((left % 3.6e6) / 6e4);
    const when = h >= 24 ? `${Math.floor(h / 24)}d ${h % 24}h` : `${h}h ${m}m`;
    const unit = (n, word) => `${n} ${word}${n === 1 ? '' : 's'}`;
    const whenLong = h >= 24 ? `${unit(Math.floor(h / 24), 'day')} ${unit(h % 24, 'hour')}` : `${unit(h, 'hour')} ${unit(m, 'minute')}`;
    const slots = {
      text: `Next roast is ${weekday(r.day)}. Order within ${whenLong} to make the batch.`,
      short: `Next roast ${weekday(r.day)} · order within ${when}`,
      day: weekday(r.day),
      clock: when,
      deadline: `Order by ${cutoffLabel(r.cutoff)}`,
    };
    targets.forEach((t) => {
      for (const [slot, value] of Object.entries(slots)) {
        const el = t.querySelector(`[data-ec-countdown-${slot}]`);
        if (el) el.textContent = value;
      }
    });
  };
  render();
  setInterval(render, 30000);
}
