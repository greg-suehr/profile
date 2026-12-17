import { byScore, rank, seed } from './draw.mjs';

function weighted(ids, edition, inputs) {
    const weights = { display: 4, os: 3, touch: 2, cpu: 1, graphics: 1 };
    const totals = new Map(ids.map(id => [id, 0]));
    for (const [name, weight] of Object.entries(weights)) {
        if (!(name in inputs)) continue;
        for (const { id, score } of rank(ids, seed(edition, { [name]: inputs[name] }))) {
            totals.set(id, totals.get(id) + weight * (score - 0.5));
        }
    }
    return ids.map(id => ({ id, score: totals.get(id) })).sort(byScore);
}

export function compare(ids, edition, inputs) {
    const stable = {}, rest = {};
    for (const [key, value] of Object.entries(inputs)) {
        const group = ['os', 'touch'].includes(key) ? stable : rest;
        group[key] = value;
    }
    const candidates = rank(ids, seed(edition, stable)).slice(0, 5).map(row => row.id);
    return {
        rendezvous: rank(ids, seed(edition, inputs)),
        weighted: weighted(ids, edition, inputs),
        shortlist: rank(candidates, seed(edition, rest)),
    };
}
