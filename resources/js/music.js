// Music. Browsers allow sound only after the user taps something, so it starts with the first tap,
// quietly, unless the user switched it off before. The songs come from /songs: audio files, and
// YouTube videos. YouTube's rules: the video must be visible, at least 200 by 200, while it plays.

const KEY = 'rp-journal-music';
const VOLUME = 0.3;
const $ = (id) => document.getElementById(id);
const audio = new Audio();
audio.preload = 'none';

let songs = [];
let current;
let failed = 0;
let wantsPlay = false; // what the user asked for
let playing = false; // what is really happening
let onHold = false; // the picture editor covers the video

const isOff = () => {
    try {
        return localStorage.getItem(KEY) === 'off';
    } catch {
        return false;
    }
};
const remember = (on) => {
    try {
        localStorage.setItem(KEY, on ? 'on' : 'off');
    } catch {
        // Private browsing can refuse storage; the buttons still work.
    }
};

async function loadSongs() {
    try {
        const reply = await fetch('/songs');
        if (reply.ok) songs = (await reply.json()).map((s) => ({ ...s, id: s.youtube ?? s.url }));
    } catch {
        // Offline: keep the list we have.
    }
    $('music').hidden = !songs.length;
}

function show(isPlaying = playing) {
    playing = isPlaying;
    const name = current ? current.title || video?.getVideoData?.()?.title || 'YouTube' : 'Play music';
    $('music-toggle').setAttribute('aria-pressed', playing);
    $('music-toggle').setAttribute('aria-label', playing ? 'Pause music' : 'Play music');
    $('music-toggle').title = current ? name : '';
    $('music-title').textContent = name;
}

// ---- Audio files ----

let context;
let gain;

/** iPhones ignore audio.volume, so the loudness goes through a gain node. */
async function playFile(song) {
    if (!context) {
        context = new AudioContext();
        gain = context.createGain();
        context.createMediaElementSource(audio).connect(gain).connect(context.destination);
    }
    context.resume();
    if (audio.getAttribute('src') !== song.url) audio.src = song.url;
    gain.gain.cancelScheduledValues(context.currentTime);
    gain.gain.setValueAtTime(0.0001, context.currentTime);
    gain.gain.linearRampToValueAtTime(VOLUME, context.currentTime + 3);
    await audio.play().catch(() => {});
}

audio.addEventListener('play', () => show(true));
audio.addEventListener('playing', () => (failed = 0));
audio.addEventListener('pause', () => current?.url && show(false));
audio.addEventListener('ended', () => playNext());
audio.addEventListener('error', () => current?.url && skip());

// ---- YouTube ----

let video;
let videoReady;
let loadedId;

function loadVideoPlayer(firstId) {
    if (!videoReady) loadedId = firstId;
    videoReady ??= new Promise((resolve, reject) => {
        window.onYouTubeIframeAPIReady = () => {
            const { PLAYING, BUFFERING, ENDED } = window.YT.PlayerState;
            video = new window.YT.Player('video', {
                host: 'https://www.youtube-nocookie.com',
                width: '100%',
                height: '100%',
                videoId: firstId,
                playerVars: { playsinline: 1, rel: 0 },
                events: {
                    onReady: () => {
                        video.setVolume(VOLUME * 100);
                        resolve();
                    },
                    onStateChange: ({ data }) => {
                        if (!current?.youtube) return;
                        if (data === PLAYING) {
                            failed = 0;
                            wantsPlay = true;
                        }
                        if (data === ENDED) playNext();
                        else show(data === PLAYING || data === BUFFERING);
                    },
                    onError: () => current?.youtube && skip(),
                },
            });
        };
        const script = Object.assign(document.createElement('script'), { src: 'https://www.youtube.com/iframe_api' });
        script.onerror = () => {
            videoReady = undefined;
            script.remove();
            reject(new Error('YouTube is not reachable'));
        };
        document.head.append(script);
    });
    return videoReady;
}

async function playVideo(song) {
    $('video-box').hidden = false;
    document.body.classList.add('with-video');
    $('video-name').textContent = song.title || 'YouTube';
    try {
        await loadVideoPlayer(song.youtube);
    } catch {
        return closeVideo();
    }
    // The user may have paused, skipped or left while YouTube was loading.
    if (current !== song || !wantsPlay) return;
    const isNew = loadedId !== song.youtube;
    loadedId = song.youtube;
    // Load and play in one command: YouTube can lose a separate play sent right after a new video.
    if (isNew) video[onHold ? 'cueVideoById' : 'loadVideoById'](song.youtube);
    else if (!onHold) video.playVideo();
}

function closeVideo() {
    video?.pauseVideo?.();
    $('video-box').hidden = true;
    document.body.classList.remove('with-video');
    show(false);
}

// ---- Both ----

function halt() {
    audio.pause();
    video?.pauseVideo?.();
}

async function play(song = current ?? songs[Math.floor(Math.random() * songs.length)]) {
    if (!song) return;
    $('music').classList.add('started');
    wantsPlay = true;
    if (song !== current) {
        audio.pause();
        if (!song.youtube) video?.pauseVideo?.();
    }
    current = song;
    show();
    if (song.youtube) return playVideo(song);
    if (!$('video-box').hidden) closeVideo();
    await playFile(song);
}

async function playNext() {
    const before = current?.id;
    await loadSongs();
    if (!songs.length) return;
    const song = songs[(songs.findIndex((s) => s.id === before) + 1) % songs.length];
    if (song.id === before) {
        audio.currentTime = 0;
        video?.seekTo?.(0);
    }
    await play(song);
}

/** Leaves out a song that does not work, but stops when none of them does. */
function skip() {
    if (++failed < songs.length) playNext();
    else {
        wantsPlay = false;
        show(false);
    }
}

$('music-toggle').addEventListener('click', () => {
    remember(!playing);
    if (playing) {
        wantsPlay = false;
        halt();
    } else play();
});
$('music-next').addEventListener('click', () => {
    remember(true);
    playNext();
});
$('video-close').addEventListener('click', () => {
    remember(false);
    wantsPlay = false;
    closeVideo();
});

/** Waits while the picture editor covers the video. */
function checkHold() {
    const hold = Boolean(current?.youtube && $('editor').open);
    if (hold === onHold) return;
    if (hold) wantsPlay &&= playing || !video;
    onHold = hold;
    if (hold) halt();
    else if (wantsPlay) play();
}

// The music goes on in another tab. Phones may stop it themselves; then it continues on return.
let playedBeforeHiding = false;
document.addEventListener('visibilitychange', () => {
    if (document.hidden) playedBeforeHiding = playing;
    else if (playedBeforeHiding && wantsPlay && !playing && !onHold) play();
});
new MutationObserver(checkHold).observe($('editor'), { attributeFilter: ['open'] });

function firstTap(e) {
    if (!songs.length) return;
    document.removeEventListener('click', firstTap, true);
    // On a phone a video would push the form down under the user's thumb: there, only the button opens it.
    const choices = matchMedia('(width >= 64rem)').matches ? songs : songs.filter((s) => s.url);
    if (!isOff() && !$('music').contains(e.target)) play(choices[Math.floor(Math.random() * choices.length)] ?? null);
}
document.addEventListener('click', firstTap, true);

show();
loadSongs();
