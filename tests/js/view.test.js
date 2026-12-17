import test from 'node:test';
import assert from 'node:assert/strict';
import { bestSplit, clampSplit, moveView } from '../../resources/js/view.js';

const wide = { width: 2000, height: 1000 };
const frame = { w: 1000, h: 1000 };
const start = { zoom: 1, x: 0.5, y: 0.5 };

test('dragging right shows more of the left side and stops at the edge', () => {
    assert.equal(moveView(wide, frame, start, { dx: 100 }).x, 0.4);
    assert.equal(moveView(wide, frame, start, { dx: 5000 }).x, 0);
    assert.equal(moveView(wide, frame, start, { dy: 300 }).y, 0.5);
});

test('zoom keeps the point under the finger and stays between 1 and 4', () => {
    const at = [250, 250];
    const next = moveView(wide, frame, start, { factor: 2, at });
    const source = (v) => ((2000 * v.zoom - 1000) * v.x + at[0]) / v.zoom;
    assert.ok(Math.abs(source(start) - source(next)) < 1e-6);
    assert.equal(moveView(wide, frame, start, { factor: 99 }).zoom, 4);
    assert.equal(moveView(wide, frame, start, { factor: 0.1 }).zoom, 1);
});

test('the taller picture gets more height, within limits', () => {
    assert.equal(bestSplit(wide, wide), 0.5);
    assert.ok(bestSplit(wide, { width: 1000, height: 1000 }) < 0.5);
    assert.equal(clampSplit(0.01), 0.25);
});
