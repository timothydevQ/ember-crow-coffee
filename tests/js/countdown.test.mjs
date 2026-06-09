// node --test tests/js — keeps the browser countdown in lock-step with RoastSchedule (PHP).
import { test } from 'node:test';
import assert from 'node:assert/strict';
import { nextRoast } from '../../wp-content/themes/ember-elementor/src/js/countdown.js';

const cfg = { roastDays: [1, 4], cutoffHour: 20, closed: [], timezone: 'America/Detroit' };
const fmt = (r) => `${r.day.y}-${String(r.day.m).padStart(2, '0')}-${String(r.day.d).padStart(2, '0')}`;

for (const [label, now, day, cutoff] of [
  ['before Sunday cutoff → Monday roast', '2026-12-07T00:59:00Z', '2026-12-07', '2026-12-07T01:00:00.000Z'],
  ['at Sunday cutoff → Thursday roast', '2026-12-07T01:00:00Z', '2026-12-10', '2026-12-10T01:00:00.000Z'],
  ['Monday morning → Thursday roast', '2026-12-07T13:00:00Z', '2026-12-10', '2026-12-10T01:00:00.000Z'],
  ['DST start day keeps 8pm local cutoff', '2026-03-08T12:00:00Z', '2026-03-09', '2026-03-09T00:00:00.000Z'],
]) {
  test(label, () => {
    const r = nextRoast(new Date(now), cfg);
    assert.equal(fmt(r), day);
    assert.equal(new Date(r.cutoff).toISOString(), cutoff);
  });
}

test('closed dates are skipped', () => {
  assert.equal(fmt(nextRoast(new Date('2026-12-22T15:00:00Z'), { ...cfg, closed: ['2026-12-24'] })), '2026-12-28');
});
