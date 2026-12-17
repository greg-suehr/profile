import { draw, observe } from './draw.mjs';
import { compare } from './methods.mjs';

const panel = document.querySelector('#poem-comparison');
const { pool, edition } = document.querySelector('.haiku').dataset;
const ids = Object.keys(JSON.parse(pool));

async function run() {
    const inputs = observe();
    const trials = { baseline: inputs };
    for (const key of Object.keys(inputs)) {
        const reduced = { ...inputs };
        delete reduced[key];
        trials['without ' + key] = reduced;
    }
    const cores = navigator.hardwareConcurrency;
    if (cores) trials['with cpu'] = { ...inputs, cpu: cores <= 4 ? '1–4' : cores <= 8 ? '5–8' : '9+' };
    try {
        const adapter = await navigator.gpu?.requestAdapter();
        const graphics = adapter?.info?.vendor;
        if (graphics) trials['with graphics'] = { ...inputs, graphics };
    } catch { /* optional, no canvas probe */ }

    const lines = [];
    for (const [label, signals] of Object.entries(trials)) {
        lines.push(label + ' ' + JSON.stringify(signals));
        for (const [method, rows] of Object.entries(compare(ids, edition, signals))) {
            const margin = rows[0].score - rows[1].score;
            lines.push(`${method} #${rows[0].id} (+${margin.toFixed(4)})`,
                rows.map(r => r.id + '=' + r.score.toFixed(3)).join(' '));
        }
        lines.push('');
    }
    panel.querySelector('pre').textContent = lines.join('\n');
}

function preview(longest) {
    const samples = Object.entries(JSON.parse(pool)).map(([id, encoded]) => {
        const { text } = draw({ [id]: encoded }, edition, {});
        const width = Math.max(...text.split('\n').map(line => [...line].length));
        return { text, width };
    });
    samples.sort((a, b) => a.width - b.width);
    document.querySelector('.haiku-text').textContent = samples[longest ? samples.length - 1 : 0].text;
    document.querySelector('.haiku').scrollIntoView();
}

panel.querySelector('[data-shortest]').addEventListener('click', () => preview(false));
panel.querySelector('[data-longest]').addEventListener('click', () => preview(true));
panel.querySelector('button').addEventListener('click', () => {
    document.querySelector('.haiku-text').textContent = draw(JSON.parse(pool), edition, observe()).text;
    run();
});
run();
