import assert from 'node:assert/strict';
import test from 'node:test';
import { buildCaption, buildPrompt, isoDate, parseReply, printedDate } from '../../resources/js/text.js';

const expected = { headline: 'TENSION RISES OUTSIDE HP', body: 'First paragraph.\n\nSecond paragraph.' };

test('reads a reply in the requested format', () => {
    assert.deepEqual(parseReply('HEADLINE: Tension Rises Outside HP\nARTICLE:\nFirst paragraph.\n\nSecond paragraph.'), expected);
});

test('reads a reply with markdown and a chatty start', () => {
    assert.deepEqual(parseReply('Sure! Here it is:\n\n**HEADLINE:** "Tension Rises Outside HP"\n\n**ARTICLE:**\nFirst paragraph.\nSecond paragraph.'), expected);
});

test('reads a whole caption without labels', () => {
    const caption = buildCaption({ ...expected, articleBy: 'A', photoBy: 'B' });
    assert.deepEqual(parseReply(caption), expected);
});

test('drops the greeting, credits and sign-off when they are indented', () => {
    const caption = ' Good day Residents! This is Media Radio Station\n\nTENSION RISES OUTSIDE HP\n\nFirst paragraph.\n\nSecond paragraph.\n\n Article by: A\nPhoto by: A\n\n Thankyou for listening to Media Radio Station. Have a nice day!';
    assert.deepEqual(parseReply(caption), expected);
});

test('does not mistake a first paragraph for a headline', () => {
    const body = 'A first paragraph that ends with a full stop.\n\nSecond paragraph.';
    assert.deepEqual(parseReply(body), { headline: '', body });
});

test('caption follows the station format', () => {
    assert.equal(
        buildCaption({ headline: 'Big news', body: 'One.\n\n\nTwo.', articleBy: 'JUAN CRUZ', photoBy: '' }),
        'Good day Residents! This is Media Radio Station\n\nBIG NEWS\n\nOne.\n\nTwo.\n\nArticle by: JUAN CRUZ\n\nThank you for listening to Media Radio Station. Have a great day!',
    );
});

test('long dashes become plain punctuation, number ranges stay', () => {
    assert.deepEqual(parseReply('HEADLINE: Meet Up — Trucks Roll In\nARTICLE:\nSix trucks came — all shiny.\n\nIt ran 5–6 pm – then rain.'), {
        headline: 'MEET UP: TRUCKS ROLL IN',
        body: 'Six trucks came, all shiny.\n\nIt ran 5–6 pm, then rain.',
    });
});

test('prompt carries the details', () => assert.match(buildPrompt('Nag meet up sila'), /Nag meet up sila/));

test('dates use the local day', () => {
    assert.equal(isoDate(new Date(2026, 11, 7, 0, 5)), '2026-12-07');
    assert.equal(printedDate('2026-12-07'), '07 December 2026');
    assert.equal(printedDate(''), '');
});
