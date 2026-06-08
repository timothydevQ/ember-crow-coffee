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

