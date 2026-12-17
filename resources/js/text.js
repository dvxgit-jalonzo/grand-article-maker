// Text work only, no browser needed: the AI prompt, reading its reply, and the caption.

const GREETING = 'Good day Residents! This is Media Radio Station';
const SIGN_OFF = 'Thank you for listening to Media Radio Station. Have a great day!';

/** The date as YYYY-MM-DD in the user's own time zone. */
export function isoDate(date = new Date()) {
    const pad = (n) => String(n).padStart(2, '0');
    return `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}`;
}

const MONTHS = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];

/** 2026-12-17 becomes 17 December 2026, and the 3rd is 03, as printed on the page. */
export function printedDate(iso) {
    const [y, m, d] = (iso || '').split('-').map(Number);
    return y && m && d ? `${String(d).padStart(2, '0')} ${MONTHS[m - 1]} ${y}` : '';
}

export const paragraphs = (body) =>
    body.split(/\n\s*\n/).map((p) => p.replace(/\s+/g, ' ').trim()).filter(Boolean);

export function buildPrompt(details) {
    return `You are a journalist for "RP Grand City Media", the newspaper of a fictional city in a role-play game. The attached images are game screenshots. Write one news article about them.

What happened, from the reporter (may be in Tagalog or Taglish):
${details.trim() || '(No details given. Describe only what the screenshots show.)'}

Rules:
- Write in clear, simple English, whatever language the details are in.
- Use only facts from the details above and what is plainly visible in the screenshots. Do not invent names, places, causes, numbers or quotes.
- Call people "residents" unless the details name them.
- Headline: 3 to 8 words, in capital letters.
- Article: 3 to 5 short paragraphs, 130 to 170 words in total. End with one short, friendly line for the residents.
- No greeting, no sign-off, no credits, no markdown.

Make it sound like a real resident who was there and is telling the neighbors about it, not like a polished AI text:
- Start with what happened. No scene-setting introduction.
- Mention two or three small, specific things seen in the screenshots, such as a color, a vehicle, the place, or what someone is doing.
- Mix short sentences with longer ones, and make the paragraphs different lengths.
- Use everyday words and some contractions (didn't, it's, they're).
- Do not use long dashes or semicolons, and do not list things in threes every time.
- Do not use these: "moreover", "furthermore", "in conclusion", "overall", "vibrant", "bustling", "testament", "showcase", "highlight", "serves as a reminder", "sense of community", "not just ... but also".
- Do not explain what the event means or teach a lesson.
- Before you answer, read it once as if aloud and rewrite any line that sounds stiff.

Reply in exactly this format:
HEADLINE: <headline>
ARTICLE:
<paragraphs, with an empty line between them>`;
}

/** Reads an AI reply, also when it ignored parts of the requested format. */
export function parseReply(reply) {
    const text = reply
        .replace(/\r/g, '')
        .replace(/^\s*```.*$/gm, '')
        .replace(/\*\*|__/g, '')
        .replace(/^\s*#+\s*/gm, '')
        .trim();
    let headline = '';
    let body = text;

    const labelled = text.match(/^\s*headline\s*:\s*(.*)$/im);
    if (labelled) {
        const after = text.slice(labelled.index + labelled[0].length).replace(/^\n+/, '');
        headline = labelled[1].trim();
        body = after;
        if (!headline) [headline, body] = splitFirstLine(after);
    } else {
        const withoutGreeting = text.replace(/^good day residents.*\n+/i, '');
        const [first, rest] = splitFirstLine(withoutGreeting);
        if (rest && first.length <= 90 && !/[.,;]$/.test(first)) [headline, body] = [first, rest];
        else body = withoutGreeting;
    }

    body = body
        .replace(/^\s*(article|body)\s*:[ \t]*/i, '')
        .replace(/^[ \t]*good day residents.*$/gim, '')
        .replace(/^[ \t]*(article|photos?) by\s*:.*$/gim, '')
        .replace(/^[ \t]*thank(s| ?you) for listening.*$/gim, '');
    // AI tools like long dashes; people rarely type them.
    headline = headline.replace(/\s*—\s*|\s+–\s+/g, ': ');
    body = body.replace(/[ \t]*—[ \t]*|[ \t]+–[ \t]+/g, ', ');
    // Some replies separate paragraphs with a single line break.
    if (!/\n\s*\n/.test(body.trim())) body = body.trim().replace(/\n/g, '\n\n');

    return {
        headline: headline.replace(/^["“]+|["”]+$/g, '').toUpperCase(),
        body: paragraphs(body).join('\n\n'),
    };
}

function splitFirstLine(text) {
    const [first, ...rest] = text.split('\n');
    return [first.trim(), rest.join('\n').trim()];
}

export function buildCaption({ headline, body, articleBy, photoBy }) {
    const credits = [articleBy.trim() && `Article by: ${articleBy.trim()}`, photoBy.trim() && `Photo by: ${photoBy.trim()}`]
        .filter(Boolean)
        .join('\n');
    return [GREETING, headline.trim().toUpperCase(), ...paragraphs(body), credits, SIGN_OFF].filter(Boolean).join('\n\n');
}
