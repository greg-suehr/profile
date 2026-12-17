import { test } from 'node:test';
import assert from 'node:assert/strict';
import { byScore, draw, normalize, seed } from '../../../assets/poems/draw.mjs';
import { compare } from '../../../assets/poems/methods.mjs';

const edition = '2026-12';
const ids = Array.from({ length: 30 }, (_, i) => String(i + 1));
const desktop = { width: 1440, height: 900, ratio: 2, platform: 'MacIntel', touches: 0 };
const inputs = normalize(desktop);

test('rotation, compensated zoom, missing signals and canonical order', () => {
    assert.deepEqual(inputs, normalize({ ...desktop, width: 900, height: 1440 }));
    assert.deepEqual(inputs, normalize({ ...desktop, width: 1600, height: 1000, ratio: 1.8 }));
    assert.deepEqual(normalize({}), {});
    assert.equal(seed(edition, inputs), seed(edition, { touch: false, os: 'mac', display: inputs.display }));
    assert.notEqual(seed(edition, inputs), seed('2027-03', inputs));
});

test('decode only the winner, preserve Unicode, leave the mark independent of the pool', () => {
    const winner = compare(ids, edition, inputs).rendezvous[0].id;
    const body = '雪\n<verse>';
    const pool = Object.fromEntries(ids.map(id => [id, id === winner ? Buffer.from(body).toString('base64') : '!']));
    const result = draw(pool, edition, inputs);
    assert.equal(result.text, body);
    assert.equal(draw({ 99: 'YQ==' }, edition, inputs).pattern, result.pattern);
    assert.ok(result.pattern >= 0 && result.pattern < 16);
});

test('compare on the same synthetic observations with stable numeric ties', () => {
    assert.ok(byScore({ id: '2', score: 1 }, { id: '10', score: 1 }) < 0);
    const observations = [inputs, { ...inputs, cpu: '5–8' }, { ...inputs, graphics: 'apple' },
        normalize({ width: 390, height: 844, ratio: 3, platform: 'iPhone', touches: 5 }), {}];
    for (const observation of observations) {
        const results = compare(ids, edition, observation);
        assert.deepEqual(results, compare([...ids].reverse(), edition, observation));
        assert.equal(results.shortlist.length, 5);
        for (const rows of Object.values(results)) assert.ok(rows[0].score >= rows[1].score);
    }
});
