import '@fontsource-variable/league-spartan';
import '@fontsource/arimo/400.css';
import '@fontsource/arimo/700.css';
import '@fontsource/jost/400.css';
import '@fontsource/jost/500.css';
import '@fontsource/jost/600.css';
import '@fontsource/noto-serif/400.css';
import './music';
import { drawCover, drawPage, HEIGHT, loadFonts, WIDTH } from './page';
import { loadPhoto, loadText, savePhoto, saveText } from './draft';
import { addPage, deletePage, listPages, thumbnail } from './pages';
import { bestSplit, clampSplit, moveView } from './view';
import { buildCaption, buildPrompt, isoDate, parseReply } from './text';

const $ = (id) => document.getElementById(id);
const FIELDS = ['number', 'date', 'details', 'reply', 'headline', 'body', 'article-by', 'photo-by', 'split'];
const VIEW = ['zoom', 'x', 'y'];
const VIEW_DEFAULTS = { zoom: '1', x: '0.5', y: '0.5' };
const photos = [1, 2].map((slot) => ({ slot, image: null, blob: null }));
const canvas = $('page');
const ctx = canvas.getContext('2d');

// ---- Page ----

const article = () => ({
    number: $('number').value,
    date: $('date').value,
    headline: $('headline').value,
    body: $('body').value,
    articleBy: $('article-by').value,
    photoBy: $('photo-by').value,
});

const viewOf = (slot) => Object.fromEntries(VIEW.map((v) => [v, Number($(`${v}-${slot}`).value)]));

let frames = [null, null];
let fits = true;

function render({ guides = true } = {}) {
    ({ fits, frames } = drawPage(ctx, {
        ...article(),
        guides,
        split: Number($('split').value),
        photos: photos.map(({ slot, image }) => ({ image, ...viewOf(slot) })),
    }));
    photos.forEach(({ slot, image }, i) => {
        const card = $(`photo-${slot}`);
        card.querySelector('[data-view]').hidden = !image;
        card.querySelector('[data-empty]').hidden = Boolean(image);
        if (image) drawCrop(card.querySelector('canvas'), { image, ...viewOf(slot) }, frames[i]);
    });
    drawEditor();
    $('swap').hidden = !photos.every((p) => p.image);
    $('edit').hidden = !photos.some((p) => p.image);
    $('too-long').hidden = fits;
    showProgress();
}

/** The same cut of the picture as on the page, in the same shape. */
function drawCrop(crop, photo, { w, h }) {
    const height = Math.round((crop.width * h) / w);
    if (crop.height !== height) crop.height = height;
    drawCover(crop.getContext('2d'), photo, 0, 0, crop.width, height);
}

// ---- Steps ----

const LAST = 4;
const STEP_NAMES = ['Pictures', 'Story', 'Details', 'Finish'];
let step = 1;
let mode = 'ai';

/** What is still missing, as [step, text]. */
function missing() {
    const filled = (id) => $(id).value.trim();
    return [
        !photos.every((p) => p.image) && [1, photos.some((p) => p.image) ? 'Add the second picture' : 'Add the pictures'],
        !filled('headline') && [2, 'Write the headline'],
        !filled('body') && [2, 'Write the article'],
        !fits && [2, 'Shorten the article'],
        !filled('number') && [3, 'Add the publication number'],
        !filled('date') && [3, 'Add the date'],
        !filled('article-by') && [3, 'Add who wrote the article'],
        !filled('photo-by') && [3, 'Add who took the photos'],
    ].filter(Boolean);
}

function showProgress() {
    const todo = missing();
    for (const button of document.querySelectorAll('nav [data-go]')) {
        const n = Number(button.dataset.go);
        button.classList.toggle('done', n < LAST && !todo.some(([at]) => at === n));
    }
    $('missing').hidden = !todo.length;
    $('finish-title').textContent = todo.length ? 'Almost ready' : 'Your page is ready';
    $('missing-list').replaceChildren(...todo.map(([at, text]) => {
        const item = document.createElement('li');
        const button = Object.assign(document.createElement('button'), { type: 'button', className: 'btn-text -ml-2 text-left', textContent: text });
        button.addEventListener('click', () => goTo(at));
        item.append(button);
        return item;
    }));
    const words = $('body').value.trim().split(/\s+/).filter(Boolean).length;
    $('count').textContent = words ? `${words} ${words === 1 ? 'word' : 'words'}${fits ? ', fits the page' : ''}` : 'About 130 to 170 words looks best.';
    $('caption').textContent = $('body').value.trim() ? buildCaption(article()) : 'The caption appears here once the article is written.';
    // Never hide the box the user is clearing to write it again.
    $('written').hidden = mode === 'ai' && !$('body').value && !$('headline').value && !$('written').contains(document.activeElement);
}

function showPreview(on) {
    document.body.classList.toggle('previewing', on);
    $('preview').textContent = on ? 'Edit' : 'Preview';
    $('preview').setAttribute('aria-pressed', on);
    scrollTo(0, 0);
}

function goTo(n, { focus = true } = {}) {
    step = Math.min(Math.max(n, 1), LAST);
    document.body.dataset.step = step;
    for (const button of document.querySelectorAll('nav [data-go]')) {
        if (Number(button.dataset.go) === step) button.setAttribute('aria-current', 'step');
        else button.removeAttribute('aria-current');
    }
    $('back').disabled = step === 1;
    $('next').hidden = step === LAST;
    $('next-name').textContent = STEP_NAMES[step] ?? '';
    $('download').hidden = step !== LAST;
    $('message').classList.add('opacity-0');
    showPreview(false);
    document.querySelector('main').scrollTop = 0;
    if (focus) document.querySelector(`[data-panel="${step}"] h2`).focus({ preventScroll: true });
    save();
}

function setMode(value) {
    mode = value;
    for (const button of document.querySelectorAll('[data-mode]')) button.setAttribute('aria-pressed', button.dataset.mode === mode);
    $('ai').hidden = mode !== 'ai';
    $('written-title').hidden = mode !== 'ai';
    showProgress();
}

for (const button of document.querySelectorAll('nav [data-go]')) button.addEventListener('click', () => goTo(Number(button.dataset.go)));
$('back').addEventListener('click', () => goTo(step - 1));
$('next').addEventListener('click', () => goTo(step + 1));
$('preview').addEventListener('click', () => showPreview(!document.body.classList.contains('previewing')));
for (const button of document.querySelectorAll('[data-mode]')) {
    button.addEventListener('click', () => {
        setMode(button.dataset.mode);
        save();
    });
}

// A click on the preview opens the place where that part is edited.
canvas.addEventListener('click', (e) => {
    const box = canvas.getBoundingClientRect();
    const x = ((e.clientX - box.left) / box.width) * WIDTH;
    const y = ((e.clientY - box.top) / box.height) * HEIGHT;
    const photo = frames.findIndex((f) => f && x >= f.x && x <= f.x + f.w && y >= f.y && y <= f.y + f.h);
    if (photo >= 0) {
        goTo(1);
        if (photos[photo].image) openEditor();
        else $(`file-${photos[photo].slot}`).click();
    } else goTo(y < 470 || y > 1845 ? 3 : 2);
});

let queued = false;
function changed() {
    if (queued) return;
    queued = true;
    requestAnimationFrame(() => {
        queued = false;
        render();
        save();
    });
}

function save() {
    const values = Object.fromEntries(FIELDS.map((id) => [id, $(id).value]));
    for (const { slot } of photos) for (const v of VIEW) values[`${v}-${slot}`] = $(`${v}-${slot}`).value;
    saveText({ ...values, step, mode, savedOn: isoDate() });
}

// ---- Photos ----

async function setPhoto(photo, blob, { keep = true } = {}) {
    let image = null;
    if (blob) {
        try {
            image = await createImageBitmap(blob);
        } catch {
            say('That file could not be opened as a picture. Use a JPG or PNG screenshot.', true);
            return;
        }
    }
    photo.image?.close();
    Object.assign(photo, { image, blob });
    if (keep) await savePhoto(photo.slot, blob);
    changed();
}

function resetView(slot) {
    for (const v of VIEW) $(`${v}-${slot}`).value = VIEW_DEFAULTS[v];
}

/** Fills the chosen slot first, then the other one when two files were picked together. */
async function addFiles(files, from) {
    const pictures = [...files].filter((f) => f.type.startsWith('image/'));
    if (!pictures.length) return say('Choose a picture: a JPG or PNG screenshot.', true);
    const hadBoth = photos.every((p) => p.image);
    const order = [photos[from], photos[1 - from]];
    for (const [i, file] of pictures.slice(0, 2).entries()) {
        resetView(order[i].slot);
        await setPhoto(order[i], file);
    }
    if (!hadBoth && photos.every((p) => p.image)) {
        $('split').value = bestSplit(photos[0].image, photos[1].image);
        changed();
    }
}

photos.forEach((photo, i) => {
    const card = $(`photo-${photo.slot}`);
    const input = $(`file-${photo.slot}`);
    for (const button of card.querySelectorAll('[data-add]')) button.addEventListener('click', () => input.click());
    input.addEventListener('change', async () => {
        if (input.files.length) await addFiles(input.files, i);
        input.value = '';
    });
    card.querySelector('[data-remove]').addEventListener('click', () => {
        resetView(photo.slot);
        setPhoto(photo, null);
    });
    card.addEventListener('dragover', (e) => {
        e.preventDefault();
        card.classList.add('over');
    });
    card.addEventListener('dragleave', () => card.classList.remove('over'));
    card.addEventListener('drop', (e) => {
        e.preventDefault();
        card.classList.remove('over');
        addFiles(e.dataTransfer.files, i);
    });
    card.querySelector('[data-edit]').addEventListener('click', openEditor);
});

// ---- Picture editor ----

const editor = $('editor');
const stage = $('stage');
const bothPhotos = () => photos.every((p) => p.image);
let beforeEdit;

const setView = (slot, view) => VIEW.forEach((v) => ($(`${v}-${slot}`).value = view[v]));
const editValues = () => ({ split: $('split').value, views: photos.map(({ slot }) => viewOf(slot)) });

function openEditor() {
    if (!photos.some((p) => p.image)) return;
    beforeEdit = editValues();
    editor.showModal();
    render();
}

/** Shows the pictures as large as the screen allows, in the shapes they have on the page. */
function drawEditor() {
    if (!editor.open) return;
    const shown = photos.map((photo, i) => ({ ...photo, frame: frames[i] })).filter((p) => p.image);
    const gap = shown.length > 1 ? shown[1].frame.y - shown[0].frame.y - shown[0].frame.h : 0;
    const height = shown.reduce((sum, p) => sum + p.frame.h, gap);
    const area = $('stage-area');
    const style = getComputedStyle(area);
    const room = area.clientWidth - parseFloat(style.paddingLeft) - parseFloat(style.paddingRight);
    const scale = Math.min(room / shown[0].frame.w, area.clientHeight / height);
    stage.style.width = `${shown[0].frame.w * scale}px`;
    stage.style.height = `${height * scale}px`;
    for (const crop of stage.querySelectorAll('canvas')) {
        const photo = shown.find((p) => p.slot === Number(crop.dataset.slot));
        crop.hidden = !photo;
        if (photo) drawCrop(crop, { image: photo.image, ...viewOf(photo.slot) }, photo.frame);
    }
    const divided = shown.length > 1;
    $('divider').hidden = $('divider-hint').hidden = !divided;
    if (divided) {
        $('divider').style.top = `${(shown[0].frame.h + gap / 2) * scale}px`;
        $('divider').setAttribute('aria-valuenow', Math.round(Number($('split').value) * 100));
    }
}

for (const crop of stage.querySelectorAll('canvas')) {
    const photo = photos.find((p) => p.slot === Number(crop.dataset.slot));
    const ratio = () => crop.width / crop.clientWidth;
    const change = (by) => {
        setView(photo.slot, moveView(photo.image, { w: crop.width, h: crop.height }, viewOf(photo.slot), by));
        changed();
    };
    const point = (e) => {
        const box = crop.getBoundingClientRect();
        return [(e.clientX - box.left) * ratio(), (e.clientY - box.top) * ratio()];
    };

    const fingers = new Map();
    /** The middle of the fingers, and how far apart they are. */
    const grip = () => {
        const [a, b = a] = [...fingers.values()];
        return { at: [(a[0] + b[0]) / 2, (a[1] + b[1]) / 2], apart: Math.hypot(a[0] - b[0], a[1] - b[1]) };
    };
    crop.addEventListener('pointerdown', (e) => {
        if (fingers.size === 2) return;
        crop.setPointerCapture(e.pointerId);
        fingers.set(e.pointerId, point(e));
    });
    crop.addEventListener('pointermove', (e) => {
        if (!fingers.has(e.pointerId)) return;
        const before = grip();
        fingers.set(e.pointerId, point(e));
        const after = grip();
        change({
            dx: after.at[0] - before.at[0],
            dy: after.at[1] - before.at[1],
            factor: before.apart > 1 ? after.apart / before.apart : 1,
            at: before.at,
        });
    });
    for (const end of ['pointerup', 'pointercancel']) crop.addEventListener(end, (e) => fingers.delete(e.pointerId));
    crop.addEventListener('wheel', (e) => {
        e.preventDefault();
        change({ factor: Math.exp(-e.deltaY * (e.deltaMode ? 0.05 : 0.0015)), at: point(e) });
    }, { passive: false });
    crop.addEventListener('keydown', (e) => {
        const by = {
            ArrowLeft: { dx: -25 }, ArrowRight: { dx: 25 }, ArrowUp: { dy: -25 }, ArrowDown: { dy: 25 },
            '+': { factor: 1.1 }, '=': { factor: 1.1 }, '-': { factor: 1 / 1.1 },
        }[e.key];
        if (!by) return;
        e.preventDefault();
        change(by);
    });
}

function setSplit(value) {
    $('split').value = clampSplit(value);
    changed();
}

let pull;
$('divider').addEventListener('pointerdown', (e) => {
    $('divider').setPointerCapture(e.pointerId);
    const scale = stage.clientWidth / frames[0].w;
    pull = { from: e.clientY, split: Number($('split').value), space: (frames[0].h + frames[1].h) * scale };
});
$('divider').addEventListener('pointermove', (e) => pull && setSplit(pull.split + (e.clientY - pull.from) / pull.space));
for (const end of ['pointerup', 'pointercancel']) $('divider').addEventListener(end, () => (pull = null));
$('divider').addEventListener('keydown', (e) => {
    const by = { ArrowUp: -0.02, ArrowDown: 0.02 }[e.key];
    if (!by) return;
    e.preventDefault();
    setSplit(Number($('split').value) + by);
});

$('auto-fit').addEventListener('click', () => {
    for (const { slot } of photos) resetView(slot);
    if (bothPhotos()) $('split').value = bestSplit(photos[0].image, photos[1].image);
    changed();
});
$('editor-done').addEventListener('click', () => editor.close());
$('editor-cancel').addEventListener('click', cancelEdit);
// Esc, or the back button on a phone.
editor.addEventListener('cancel', (e) => {
    e.preventDefault();
    cancelEdit();
});
function cancelEdit() {
    $('split').value = beforeEdit.split;
    photos.forEach(({ slot }, i) => setView(slot, beforeEdit.views[i]));
    editor.close();
    changed();
}
addEventListener('resize', drawEditor);
$('edit').addEventListener('click', openEditor);

document.addEventListener('paste', (e) => {
    const files = [...(e.clipboardData?.files ?? [])].filter((f) => f.type.startsWith('image/'));
    if (!files.length || step !== 1) return;
    e.preventDefault();
    addFiles(files, photos[0].image && !photos[1].image ? 1 : 0);
});

$('swap').addEventListener('click', async () => {
    const [a, b] = photos;
    [a.image, b.image, a.blob, b.blob] = [b.image, a.image, b.blob, a.blob];
    for (const v of VIEW) [$(`${v}-1`).value, $(`${v}-2`).value] = [$(`${v}-2`).value, $(`${v}-1`).value];
    changed();
    for (const p of photos) await savePhoto(p.slot, p.blob);
});

// ---- Writing ----

const copyPrompt = () => copy(buildPrompt($('details').value), 'Prompt copied. Paste it in the AI and attach your screenshots.');
$('copy-prompt').addEventListener('click', copyPrompt);
for (const link of document.querySelectorAll('[data-ai]')) link.addEventListener('click', copyPrompt);

function useReply() {
    const reply = $('reply').value;
    if (reply.includes('Reply in exactly this format:')) return say('That is the prompt. Copy the answer the AI gave.', true);
    const { headline, body } = parseReply(reply);
    if (!body) return say('Paste the AI reply first.', true);
    if (headline) $('headline').value = headline;
    $('body').value = body;
    render();
    save();
    $('written-title').focus({ preventScroll: true });
    $('written-title').scrollIntoView({ block: 'start' });
    say(headline ? 'Headline and article filled in.' : 'Article filled in. No headline was found, so type one.');
}

// Many characters at once means a paste, also from a phone keyboard's clipboard.
let replyLength = 0;
$('reply').addEventListener('focus', () => (replyLength = $('reply').value.length));
$('reply').addEventListener('input', (e) => {
    const length = $('reply').value.length;
    if (e.inputType === 'insertFromPaste' || length - replyLength > 60) useReply();
    replyLength = length;
});

$('paste-reply').addEventListener('click', async () => {
    let text = '';
    try {
        text = await navigator.clipboard.readText();
    } catch {
        // Not allowed, or no https: the user can still paste in the box.
    }
    if (text.trim()) {
        $('reply').value = text;
        return useReply();
    }
    if ($('reply').value.trim()) return useReply();
    $('reply').focus();
    say('Paste the reply in the box.');
});

$('same-name').addEventListener('click', () => {
    const name = $('article-by').value.trim() || $('photo-by').value.trim();
    if (!name) return say('Type one name first.', true);
    $('article-by').value = $('photo-by').value = name;
    changed();
});

// ---- Output ----

const fileName = () => `rp-journal-${$('number').value.trim().replace(/[^\w-]+/g, '-') || $('date').value || 'page'}.png`;

const toPng = async ({ withThumb = false } = {}) => {
    render({ guides: false });
    // toBlob and the thumbnail copy the drawing at once, so the guides can come back right after.
    const png = new Promise((resolve, reject) => canvas.toBlob((b) => (b ? resolve(b) : reject(new Error('No image'))), 'image/png'));
    const thumb = withThumb && thumbnail(canvas);
    render();
    return withThumb ? { png: await png, thumb: await thumb } : png;
};

// Keeps a copy in "My pages" on the server. A failed upload must not stop the download, so it is only told.
function remember({ png, thumb }) {
    const a = article();
    addPage({
        png,
        thumb,
        number: a.number.trim(),
        date: a.date,
        headline: a.headline.trim().toUpperCase(),
        caption: buildCaption(a),
        file_name: fileName(),
    }).catch(() => say('Saved to your downloads, but not to My pages. Check the internet.', true));
}

// Tells the server who saved which page, for the admin report.
// Answers false only when the sign-in has ended (each day at 4:00 AM); a network hiccup does not stop the download.
async function logDownload(kind) {
    const response = await fetch('/downloads', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content },
        body: JSON.stringify({ kind, number: $('number').value.trim().slice(0, 12), headline: $('headline').value.trim().slice(0, 90) }),
    }).catch(() => null);
    if (response?.status !== 401 && response?.status !== 419) return true;
    say('Your sign-in has ended. Reload the page and sign in again; your article stays.', true);
    return false;
}

function saveFile(blob, name) {
    const url = URL.createObjectURL(blob);
    Object.assign(document.createElement('a'), { href: url, download: name }).click();
    setTimeout(() => URL.revokeObjectURL(url), 10_000);
}

async function download() {
    const images = await toPng({ withThumb: true });
    if (!(await logDownload('download'))) return;
    saveFile(images.png, fileName());
    remember(images);
    say('Image saved to your downloads and to My pages.');
}

$('download').addEventListener('click', () => download().catch(() => say('The image could not be made. Try smaller pictures.', true)));

$('copy-caption').addEventListener('click', () => {
    if (!$('body').value.trim()) return say('Write the article first.', true);
    copy(buildCaption(article()), 'Caption copied.');
});

const shareTest = new File([''], 'page.png', { type: 'image/png' });
$('share').hidden = !navigator.canShare?.({ files: [shareTest] });
$('share').addEventListener('click', async () => {
    try {
        const images = await toPng({ withThumb: true });
        // Not awaited: Safari allows the share sheet only right after the tap.
        logDownload('share');
        remember(images);
        await navigator.share({ files: [new File([images.png], fileName(), { type: 'image/png' })] });
    } catch (error) {
        if (error.name !== 'AbortError') say('Sharing did not work here. Use Download image.', true);
    }
});

async function copy(text, done) {
    // This older way finishes at once, so it also works when the same tap opens another tab, and on plain http.
    const area = Object.assign(document.createElement('textarea'), { value: text });
    document.body.append(area);
    area.select();
    let copied = document.execCommand('copy');
    area.remove();
    if (!copied) copied = await navigator.clipboard?.writeText(text).then(() => true, () => false);
    if (copied) say(done);
    else say('Copying is blocked in this browser.', true);
}

let hideMessage;
function say(text, isError = false) {
    const box = $('message');
    box.textContent = text;
    box.classList.toggle('bg-press', isError);
    box.classList.toggle('bg-ink', !isError);
    box.classList.remove('opacity-0');
    clearTimeout(hideMessage);
    hideMessage = setTimeout(() => box.classList.add('opacity-0'), 5000);
}

// ---- My pages ----

const pagesBox = $('pages');
let shownPages = [];
let pagesStatusTimer;

function pagesSay(text) {
    const box = $('pages-status');
    box.textContent = text;
    box.classList.remove('hidden');
    clearTimeout(pagesStatusTimer);
    pagesStatusTimer = setTimeout(() => box.classList.add('hidden'), 4000);
}

const savedWhen = (time) => new Date(time).toLocaleDateString(undefined, { month: 'short', day: 'numeric', year: 'numeric' });

async function showPages() {
    $('pages-empty').hidden = true;
    $('pages-loading').hidden = $('pages-list').children.length > 0;
    try {
        shownPages = await listPages();
    } catch {
        shownPages = null;
    }
    $('pages-loading').hidden = true;
    if (!shownPages) {
        $('pages-list').replaceChildren();
        return pagesSay('My pages could not load. Check the internet, or reload and sign in.');
    }
    $('pages-list').replaceChildren(...shownPages.map((page) => {
        const card = $('page-card').content.firstElementChild.cloneNode(true);
        card.dataset.id = page.id;
        card.querySelector('img').src = page.thumb;
        card.querySelector('img').alt = `Page ${page.number}: ${page.headline}`;
        card.querySelector('[data-f=number]').textContent = page.number ? `No. ${page.number} · ` : '';
        card.querySelector('[data-f=when]').textContent = savedWhen(page.savedAt);
        card.querySelector('[data-f=headline]').textContent = page.headline || 'No headline';
        card.querySelector('[data-act=share]').hidden = $('share').hidden;
        if ($('share').hidden) card.querySelector('[data-act=caption]').classList.add('col-span-2');
        return card;
    }));
    $('pages-empty').hidden = shownPages.length > 0;
}

// Open first, then load, so the tap answers at once.
for (const button of document.querySelectorAll('[data-open-pages]')) {
    button.addEventListener('click', () => {
        pagesBox.showModal();
        $('pages-title').focus();
        showPages();
    });
}
$('pages-close').addEventListener('click', () => pagesBox.close());
pagesBox.addEventListener('click', (e) => e.target === pagesBox && pagesBox.close());

$('pages-list').addEventListener('click', async (e) => {
    const button = e.target.closest('[data-act]');
    const card = e.target.closest('[data-id]');
    if (!button || !card) return;
    const page = shownPages.find((p) => String(p.id) === card.dataset.id);
    const act = button.dataset.act;
    if (act === 'download') {
        // The server sends it as a download with its file name.
        Object.assign(document.createElement('a'), { href: page.image, download: page.fileName }).click();
        pagesSay('Saving the image to your downloads.');
    } else if (act === 'share') {
        try {
            const blob = await (await fetch(page.image)).blob();
            await navigator.share({ files: [new File([blob], page.fileName, { type: 'image/png' })] });
        } catch (error) {
            if (error.name !== 'AbortError') pagesSay('Sharing did not work here. Use Download.');
        }
    } else if (act === 'caption') {
        const area = Object.assign(document.createElement('textarea'), { value: page.caption });
        pagesBox.append(area);
        area.select();
        const copied = document.execCommand('copy') || (await navigator.clipboard?.writeText(page.caption).then(() => true, () => false));
        area.remove();
        pagesSay(copied ? 'Caption copied.' : 'Copying is blocked in this browser.');
    } else if (act === 'delete') {
        // A second tap confirms, right where the finger already is.
        if (button.dataset.sure !== 'yes') {
            button.dataset.sure = 'yes';
            button.textContent = 'Tap again to delete';
            button.classList.add('bg-press/10', 'text-press!');
            setTimeout(() => {
                if (!button.isConnected) return;
                delete button.dataset.sure;
                button.textContent = 'Delete';
                button.classList.remove('bg-press/10', 'text-press!');
            }, 4000);
            return;
        }
        if (button.disabled) return;
        button.disabled = true;
        button.textContent = 'Deleting…';
        try {
            await deletePage(page.id).catch((error) => {
                if (error.message !== 'HTTP 404') throw error; // already gone
            });
            card.remove();
            shownPages = shownPages.filter((p) => p !== page);
            $('pages-empty').hidden = shownPages.length > 0;
            pagesSay('Page deleted.');
        } catch {
            button.disabled = false;
            button.textContent = 'Delete';
            pagesSay('Could not delete. Check the internet.');
        }
    }
});

// ---- New article and start-up ----

$('new').addEventListener('click', () => $('confirm-new').showModal());
$('confirm-new').addEventListener('close', async () => {
    if ($('confirm-new').returnValue !== 'yes') return;
    for (const id of ['number', 'details', 'reply', 'headline', 'body']) $(id).value = '';
    $('date').value = isoDate();
    $('split').value = '0.5';
    for (const photo of photos) {
        resetView(photo.slot);
        await setPhoto(photo, null);
    }
    setMode('ai');
    changed();
    goTo(1);
});

document.querySelector('main form').addEventListener('input', (e) => e.target.type !== 'file' && changed());
document.querySelector('main form').addEventListener('submit', (e) => e.preventDefault());

const draft = loadText();
for (const [id, value] of Object.entries(draft)) if ($(id)?.matches('input, textarea')) $(id).value = value;
// Yesterday's date must not end up on today's issue.
if (draft.savedOn !== isoDate() || !$('date').value) $('date').value = isoDate();
setMode(draft.mode === 'self' ? 'self' : 'ai');
const saved = await Promise.all(photos.map(({ slot }) => loadPhoto(slot)));
await Promise.all([loadFonts(), ...photos.map((photo, i) => saved[i] && setPhoto(photo, saved[i], { keep: false }))]);
render();
goTo(draft.step ?? 1, { focus: false });
