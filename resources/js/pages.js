// "My pages": every page the user downloads or shares is kept on the server under their RP name,
// so they find it again on any phone or computer they sign in on.

const token = () => document.querySelector('meta[name=csrf-token]').content;
const headers = () => ({ Accept: 'application/json', 'X-CSRF-TOKEN': token() });

async function ask(url, options = {}) {
    const response = await fetch(url, { ...options, headers: headers() });
    if (!response.ok) throw new Error(`HTTP ${response.status}`);
    return response.status === 204 ? null : response.json();
}

export const listPages = () => ask('/pages');

export function addPage({ png, thumb, ...fields }) {
    const form = new FormData();
    form.append('image', png, 'page.png');
    form.append('thumb', thumb, 'thumb.jpg');
    for (const [key, value] of Object.entries(fields)) form.append(key, value);
    return ask('/pages', { method: 'POST', body: form });
}

export const deletePage = (id) => ask(`/pages/${id}`, { method: 'DELETE' });

/** A small JPEG of the page for the list, so it opens fast with many pages. */
export function thumbnail(canvas, width = 360) {
    const small = Object.assign(document.createElement('canvas'), { width, height: Math.round((canvas.height / canvas.width) * width) });
    small.getContext('2d').drawImage(canvas, 0, 0, small.width, small.height);
    return new Promise((resolve) => small.toBlob(resolve, 'image/jpeg', 0.8));
}
