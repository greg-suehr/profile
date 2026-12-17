// Edition rules v1. Keep the signal order canonical, even for replayed observations.
export function normalize({ width, height, ratio, platform = '', touches }) {
    const inputs = {};
    if (width > 0 && height > 0) {
        const scale = ratio > 0 ? ratio : 1;
        const sides = [width, height].map(n => Math.round(n * scale / 32) * 32);
        const density = !ratio ? '?' : ratio < 1.5 ? '1' : ratio < 2.5 ? '2' : '3+';
        inputs.display = sides.sort((a, b) => a - b).join('x') + '@' + density;
    }
    if (/iPhone|iPad|iPod/i.test(platform) || (/Mac/i.test(platform) && touches > 1)) inputs.os = 'ios';
    else if (/Mac/i.test(platform)) inputs.os = 'mac';
    else if (/Win/i.test(platform)) inputs.os = 'windows';
    else if (/Linux|Android/i.test(platform)) inputs.os = 'linux';
    if (Number.isFinite(touches)) inputs.touch = touches > 0;
    return inputs;
}

export function observe() {
    return normalize({
        width: screen.width, height: screen.height, ratio: window.devicePixelRatio,
        platform: navigator.platform, touches: navigator.maxTouchPoints,
    });
}

// FNV-1a with a final avalanche so adjacent integer IDs have unrelated scores.
export function hash(value) {
    let h = 2166136261;
    for (let i = 0; i < value.length; i++) h = Math.imul(h ^ value.charCodeAt(i), 16777619);
    h = Math.imul(h ^ (h >>> 16), 0x85ebca6b);
    h = Math.imul(h ^ (h >>> 13), 0xc2b2ae35);
    return (h ^ (h >>> 16)) >>> 0;
}

export function seed(edition, inputs) {
    return JSON.stringify([edition, Object.keys(inputs).sort().map(key => [key, inputs[key]])]);
}

export function byScore(a, b) {
    return b.score - a.score || a.id - b.id;
}

export function rank(ids, key) {
    return ids.map(id => ({ id, score: hash(key + ':' + id) / 2 ** 32 })).sort(byScore);
}

export function draw(pool, edition, inputs) {
    const key = seed(edition, inputs);
    const [winner] = rank(Object.keys(pool), key);
    const bytes = Uint8Array.from(atob(pool[winner.id]), c => c.charCodeAt(0));
    return {
        text: new TextDecoder('utf-8', { fatal: true }).decode(bytes),
        pattern: hash('rule:' + key) % 16,
    };
}
