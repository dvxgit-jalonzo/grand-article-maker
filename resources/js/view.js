// The maths for placing a picture in its frame. No browser needed.
// A view is { zoom, x, y }: zoom 1 just fills the frame; x and y (0 to 1) choose the part that shows.

export const MAX_ZOOM = 4;
const clamp = (n, min, max) => Math.min(Math.max(n, min), max);

/**
 * Moves and zooms a picture in a frame of w by h. `at` is the point that stays under the finger
 * or mouse while zooming; dx and dy are in the same units as the frame.
 */
export function moveView(image, { w, h }, view, { dx = 0, dy = 0, factor = 1, at = [w / 2, h / 2] }) {
    const zoom = clamp(view.zoom * factor, 1, MAX_ZOOM);
    const fill = Math.max(w / image.width, h / image.height);
    const place = (size, frame, part, by, point) => {
        const before = size * fill * view.zoom;
        const after = size * fill * zoom;
        const hidden = after - frame;
        if (hidden < 0.5) return part;
        const under = ((before - frame) * part + point) / before;
        return clamp((under * after - point - by) / hidden, 0, 1);
    };
    return { zoom, x: place(image.width, w, view.x, dx, at[0]), y: place(image.height, h, view.y, dy, at[1]) };
}

export const MIN_SPLIT = 0.25;
export const clampSplit = (n) => clamp(n, MIN_SPLIT, 1 - MIN_SPLIT);

/** Shares the height so both pictures lose as little as possible. */
export function bestSplit(top, bottom) {
    const a = top.height / top.width;
    const b = bottom.height / bottom.width;
    return clampSplit(a / (a + b));
}
