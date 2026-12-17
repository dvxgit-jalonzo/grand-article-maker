// Keeps the unfinished article in this browser. Phones often reload a tab after the user
// switches to the AI app and back, and that must not lose the photos or the text.

const KEY = 'rp-journal';

export function loadText() {
    try {
        return JSON.parse(localStorage.getItem(KEY)) ?? {};
    } catch {
        return {};
    }
}

export function saveText(values) {
    try {
        localStorage.setItem(KEY, JSON.stringify(values));
    } catch {
        // Private browsing can refuse storage; the page still works without a draft.
    }
}

function store(mode, action) {
    return new Promise((resolve, reject) => {
        const open = indexedDB.open(KEY, 1);
        open.onupgradeneeded = () => open.result.createObjectStore('photos');
        open.onerror = () => reject(open.error);
        open.onsuccess = () => {
            const db = open.result;
            const tx = db.transaction('photos', mode);
            const request = action(tx.objectStore('photos'));
            tx.oncomplete = () => (db.close(), resolve(request.result));
            tx.onabort = () => (db.close(), reject(tx.error));
        };
    });
}

export const loadPhoto = (slot) => store('readonly', (s) => s.get(slot)).catch(() => undefined);
export const savePhoto = (slot, blob) => store('readwrite', (s) => (blob ? s.put(blob, slot) : s.delete(slot))).catch(() => undefined);
