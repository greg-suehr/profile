import { draw, observe } from './draw.mjs';

function showPoem(figure) {
    const inputs = observe();
    if (!Object.keys(inputs).length) return;
    const { text, pattern } = draw(JSON.parse(figure.dataset.pool), figure.dataset.edition, inputs);
    const verse = figure.querySelector('blockquote');
    const arrow = figure.querySelector('.haiku-again');
    const dialog = figure.querySelector('dialog');

    if (arrow && typeof dialog.showModal === 'function') {
        arrow.addEventListener('click', () => dialog.showModal());
        dialog.addEventListener('close', () => arrow.focus());
        // Close is the sole tab stop. Keep Tab from moving into browser chrome.
        dialog.addEventListener('keydown', event => {
            if (event.key === 'Tab') {
                event.preventDefault();
                dialog.querySelector('button').focus();
            }
        });
        const gaps = [12 + (pattern & 3) * 5, 61 + (pattern >> 2) * 6];
        const stops = gaps.map(x => `black ${x}%, transparent ${x}% calc(${x}% + 1px), black calc(${x}% + 1px)`);
        figure.querySelector('.haiku-mark').style.maskImage = `linear-gradient(to right, ${stops.join(', ')})`;
        arrow.hidden = false;
    }
    verse.textContent = text;
    verse.hidden = false;
}

try {
    showPoem(document.querySelector('.poems-page .haiku'));
} catch {
    // Leave the server fallback visible. Never report device or poem data.
}
