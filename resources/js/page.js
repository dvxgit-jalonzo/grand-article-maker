// Draws the newspaper page on a canvas. The preview and the downloaded image are this same drawing.
import { paragraphs, printedDate } from './text';

export const WIDTH = 1414;
export const HEIGHT = 2000;

const INK = '#000';
const PAPER = '#e4e8f3';
const TITLE = '"League Spartan Variable"';
const BODY = 'Arimo';
const BOTTOM = 1817;
const LEFT = { x: 44, w: 421, y: 728 };
const RIGHT = { x: 508, w: 839, y: 497 };
const PHOTO_GAP = 34;

export const loadFonts = () =>
    Promise.all([`800 90px ${TITLE}`, `400 30px ${BODY}`, `700 30px ${BODY}`, '400 30px Jost', '400 30px "Noto Serif"'].map((f) => document.fonts.load(f)));

/**
 * Returns { fits, frames }: fits is false when the article is too long for the page;
 * frames holds the place of each photo on the page, or null when it has none.
 * With guides, empty places say what goes there; the finished image is drawn without them.
 */
export function drawPage(ctx, { number, date, headline, body, articleBy, photoBy, photos, split, guides = false }) {
    ctx.save();
    ctx.fillStyle = PAPER;
    ctx.fillRect(0, 0, WIDTH, HEIGHT);
    drawMasthead(ctx, number, date);
    drawHeadline(ctx, headline.trim() || (guides ? 'Your headline here' : ''), !headline.trim());

    ctx.fillStyle = INK;
    ctx.fillRect(492, 487, 2, BOTTOM - 487);

    const layout = layOutArticle(ctx, paragraphs(body));
    ctx.fillStyle = INK;
    if (guides && !layout.left.length) drawArticleGuide(ctx);
    drawLines(ctx, layout.left, LEFT.x, LEFT.y, LEFT.w, layout.size);
    const rightTop = BOTTOM - layout.rightHeight;
    drawLines(ctx, layout.right, RIGHT.x, rightTop, RIGHT.w, layout.rightSize);
    const frames = drawPhotos(ctx, photos, split, layout.right.length ? rightTop - 22 : BOTTOM);

    dotted(ctx, 1852);
    ctx.fillStyle = INK;
    ctx.font = `700 19px ${BODY}`;
    ctx.letterSpacing = '4px';
    ctx.textAlign = 'left';
    fitText(ctx, `PHOTO BY: ${photoBy.trim().toUpperCase()}`, 107, 1892, 1200);
    fitText(ctx, `ARTICLE BY: ${articleBy.trim().toUpperCase()}`, 107, 1918, 1200);
    ctx.restore();
    return { fits: layout.fits, frames };
}

function drawMasthead(ctx, number, date) {
    ctx.fillStyle = INK;
    ctx.textBaseline = 'alphabetic';
    ctx.font = `400 29px ${BODY}`;
    ctx.textAlign = 'left';
    if (number.trim()) fitText(ctx, `Publication Number ${number.trim()}`, 101, 115, 430);
    ctx.textAlign = 'right';
    ctx.fillText(printedDate(date), 1313, 112);
    drawOrnament(ctx, 707, 106);
    ctx.fillRect(101, 141, 1212, 2);

    ctx.textAlign = 'center';
    ctx.save();
    ctx.shadowColor = 'rgb(0 0 0 / .3)';
    ctx.shadowOffsetX = 4;
    ctx.shadowOffsetY = 4;
    ctx.shadowBlur = 5;
    stretched(ctx, 'RP GRAND CITY', `800 112px ${TITLE}`, 236, 780);
    ctx.restore();
    ctx.letterSpacing = '4px';
    stretched(ctx, 'HEARD. HIGHLIGHTED. HONORED.', '400 39px Jost', 283, 676);
    ctx.letterSpacing = '0px';
    ctx.fillRect(101, 299, 1212, 2);
    ctx.fillRect(101, 306, 1212, 7);
    ctx.letterSpacing = '10px';
    stretched(ctx, 'MEDIA', '400 123px "Noto Serif"', 429, 392);
    ctx.letterSpacing = '0px';
    dotted(ctx, 465);
}

/** Centred text scaled sideways to an exact width, so the masthead always looks the same. */
function stretched(ctx, text, font, y, width) {
    ctx.save();
    ctx.font = font;
    ctx.translate(WIDTH / 2, y);
    ctx.scale(width / ctx.measureText(text).width, 1);
    ctx.fillText(text, 0, 0);
    ctx.restore();
}

function dotted(ctx, y) {
    ctx.save();
    ctx.strokeStyle = INK;
    ctx.lineWidth = 2;
    ctx.setLineDash([2, 2]);
    ctx.beginPath();
    ctx.moveTo(101, y);
    ctx.lineTo(1313, y);
    ctx.stroke();
    ctx.restore();
}

/** A scroll ornament: one half, drawn twice, around a small centre leaf. */
function drawOrnament(ctx, x, y) {
    const half = new Path2D(
        'M8 18 C26 22 40 12 36 -2 C33 -13 18 -12 18 -2 C18 5 27 6 28 0 M36 4 C44 20 66 22 74 8 C80 -4 70 -16 60 -11 C51 -6 56 5 63 1 ' +
        'M40 -8 C50 -24 72 -26 84 -14 C92 -6 92 6 84 12 M70 16 C84 24 100 14 103 0 C105 -12 92 -16 89 -8 C87 -2 93 1 96 -3 M8 -10 C14 -22 26 -24 34 -17',
    );
    const tail = new Path2D('M98 14 C114 21 130 20 157 20 C136 25 112 25 92 18 Z');
    const leaf = new Path2D('M0 -27 C9 -14 8 -4 0 4 C-8 -4 -9 -14 0 -27 Z M0 8 C6 12 6 18 0 24 C-6 18 -6 12 0 8 Z');
    ctx.save();
    ctx.translate(x, y);
    ctx.strokeStyle = INK;
    ctx.lineWidth = 3;
    ctx.lineCap = 'round';
    for (const side of [1, -1]) {
        ctx.save();
        ctx.scale(side, 1);
        ctx.stroke(half);
        ctx.fill(tail);
        ctx.restore();
    }
    ctx.fill(leaf);
    ctx.restore();
}

/** Grey bars where the article will be. */
function drawArticleGuide(ctx) {
    ctx.save();
    ctx.fillStyle = '#c6cddd';
    for (let i = 0; i < 27; i++) if (i % 7 !== 6) ctx.fillRect(LEFT.x, LEFT.y + 14 + i * 40, i % 7 === 5 ? LEFT.w * 0.6 : LEFT.w, 16);
    ctx.restore();
}

function drawHeadline(ctx, headline, isGuide) {
    const box = { x: 37, y: 487, w: 442, h: 218 };
    ctx.fillStyle = '#222';
    ctx.fillRect(box.x, box.y, box.w, box.h);
    const text = headline.trim().toUpperCase();
    if (!text) return;

    const width = box.w - 28;
    const set = (size) => {
        ctx.font = `700 ${size}px ${TITLE}`;
        const lines = wrap(ctx, text, width);
        const last = ctx.measureText(lines.at(-1).words.join(' ')).width;
        return { size, lines, fits: lines.length * size * 0.9 <= box.h - 40, lonely: lines.length > 2 && last < width * 0.3 };
    };
    const options = [];
    for (let s = 60; s >= 16; s -= 2) options.push(set(s));
    const largest = options.find((o) => o.fits) ?? options.at(-1);
    // Go a little smaller when that avoids one short word alone on the last line.
    const tidy = options.find((o) => o.fits && !o.lonely && o.size >= largest.size * 0.8);
    const { size, lines } = tidy ?? largest;
    ctx.font = `700 ${size}px ${TITLE}`;

    const lineHeight = size * 0.9;
    // Capitals are about 0.7 of the font size tall: centre those, not the full line box.
    const first = box.y + box.h / 2 - ((lines.length - 1) * lineHeight) / 2 + size * 0.35;
    ctx.fillStyle = isGuide ? '#9aa1b3' : '#fff';
    ctx.textAlign = 'center';
    lines.forEach((l, i) => ctx.fillText(l.words.join(' '), box.x + box.w / 2, first + i * lineHeight));
}

/**
 * Finds the largest readable text. When the left column is not enough, the last one or two
 * paragraphs go under the photos, as in the printed issues.
 */
function layOutArticle(ctx, paras) {
    const attempts = [];
    const range = (from, to, moved) => {
        for (let size = from; size >= to; size--) attempts.push([size, moved]);
    };
    range(29, 25, 0);
    range(29, 24, 1);
    range(29, 24, 2);
    for (let size = 23; size >= 18; size--) attempts.push([size, 0], [size, 1], [size, 2]);

    const measure = ([size, moved]) => {
        const keep = Math.max(paras.length - moved, 1);
        const rightSize = moved ? Math.min(size + 4, 30) : size;
        const left = setParagraphs(ctx, paras.slice(0, keep), size, LEFT.w);
        const right = setParagraphs(ctx, paras.slice(keep), rightSize, RIGHT.w);
        const rightHeight = right.length * rightSize * 1.38;
        const fits = LEFT.y + left.length * size * 1.38 <= BOTTOM + 6 && rightHeight <= 420;
        return { size, rightSize, left, right, rightHeight, fits };
    };
    for (const attempt of attempts) {
        const result = measure(attempt);
        if (result.fits) return result;
    }
    return measure(attempts.at(-1));
}

function setParagraphs(ctx, paras, size, width) {
    ctx.font = `400 ${size}px ${BODY}`;
    return paras.flatMap((p, i) => [...(i ? [{ words: [] }] : []), ...wrap(ctx, p, width)]);
}

function wrap(ctx, text, width) {
    const lines = [];
    let words = [];
    for (const word of text.split(/\s+/).flatMap((w) => breakLongWord(ctx, w, width))) {
        if (words.length && ctx.measureText([...words, word].join(' ')).width > width) {
            lines.push({ words });
            words = [];
        }
        words.push(word);
    }
    if (words.length) lines.push({ words, last: true });
    return lines;
}

function breakLongWord(ctx, word, width) {
    const parts = [];
    let part = '';
    for (const char of word) {
        if (part && ctx.measureText(part + char).width > width) {
            parts.push(part);
            part = '';
        }
        part += char;
    }
    return [...parts, part];
}

/** Justified text; the last line of a paragraph keeps normal spaces. */
function drawLines(ctx, lines, x, y, width, size) {
    ctx.font = `400 ${size}px ${BODY}`;
    ctx.textAlign = 'left';
    lines.forEach(({ words, last }, i) => {
        const baseline = y + i * size * 1.38 + size;
        if (last || words.length < 2) {
            ctx.fillText(words.join(' '), x, baseline);
            return;
        }
        const used = words.reduce((sum, w) => sum + ctx.measureText(w).width, 0);
        const gap = (width - used) / (words.length - 1);
        let at = x;
        for (const word of words) {
            ctx.fillText(word, at, baseline);
            at += ctx.measureText(word).width + gap;
        }
    });
}

function fitText(ctx, text, x, y, width) {
    ctx.fillText(text, x, y, width);
}

function drawPhotos(ctx, photos, split, bottom) {
    const shown = photos.filter((p) => p.image);
    const slots = shown.length === 1 ? shown : photos;
    const space = bottom - RIGHT.y - (slots.length - 1) * PHOTO_GAP;
    const frames = photos.map(() => null);
    let y = RIGHT.y;
    slots.forEach((photo, i) => {
        const h = slots.length === 1 ? space : Math.round(space * (i ? 1 - split : split));
        if (photo.image) drawCover(ctx, photo, RIGHT.x, y, RIGHT.w, h);
        else drawEmptySlot(ctx, i + 1, RIGHT.x, y, RIGHT.w, h);
        frames[photos.indexOf(photo)] = { x: RIGHT.x, y, w: RIGHT.w, h };
        y += h + PHOTO_GAP;
    });
    return frames;
}

/** Fills the frame without distortion. x and y (0 to 1) choose which part stays visible. */
export function drawCover(ctx, { image, zoom, x: px, y: py }, x, y, w, h) {
    const scale = Math.max(w / image.width, h / image.height) * zoom;
    const sw = w / scale;
    const sh = h / scale;
    ctx.imageSmoothingQuality = 'high';
    ctx.drawImage(image, (image.width - sw) * px, (image.height - sh) * py, sw, sh, x, y, w, h);
}

function drawEmptySlot(ctx, n, x, y, w, h) {
    ctx.fillStyle = '#c6cddd';
    ctx.fillRect(x, y, w, h);
    ctx.fillStyle = '#48506a';
    ctx.font = `400 34px ${BODY}`;
    ctx.textAlign = 'center';
    ctx.fillText(n === 1 ? 'Top picture' : 'Bottom picture', x + w / 2, y + h / 2 + 12);
}
