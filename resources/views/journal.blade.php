<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>RP Journal</title>
    <meta name="description" content="Turn two game screenshots into a finished newspaper page with its caption.">
    <meta name="theme-color" content="#14304f">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="manifest" href="/manifest.webmanifest">
    <link rel="icon" href="/icons/icon-192.png">
    <link rel="apple-touch-icon" href="/icons/icon-192.png">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body data-step="1" class="relative flex min-h-dvh flex-col font-sans text-base text-ink lg:grid lg:h-dvh lg:grid-cols-[minmax(440px,540px)_minmax(0,1fr)] lg:px-6 lg:pb-6 lg:grid-rows-[auto_minmax(0,1fr)_auto] lg:overflow-hidden">
<header class="grid grid-cols-[1fr_auto] items-center gap-x-4 px-4 pt-2 pb-9 text-white sm:px-8 lg:col-span-2 lg:grid-cols-[1fr_auto_1fr] lg:px-2 lg:py-3">
    <h1 class="pt-1 font-title text-[28px] leading-none font-extrabold tracking-tight">RP Journal</h1>
    <nav aria-label="Steps" class="order-last col-span-2 lg:order-none lg:col-span-1">
        <ol class="flex justify-between rounded-full bg-[#14233b]/80 p-1 lg:gap-1">
            @foreach ([1 => 'Pictures', 'Story', 'Details', 'Finish'] as $n => $name)
                <li>
                    <button type="button" data-go="{{ $n }}" class="flex min-h-11 cursor-pointer items-center gap-1 rounded-full pr-2 pl-1.5 text-[15px] max-[389px]:pr-1.5 max-[389px]:pl-1 max-[389px]:text-[13px] font-semibold text-white focus-visible:outline-3 focus-visible:outline-white sm:gap-2 sm:pr-4 sm:pl-2.5 sm:text-base">
                        <span class="dot"><span class="num">{{ $n }}</span><svg class="tick size-4" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path d="m3 8.5 3.2 3.2L13 5"/></svg></span>
                        {{ $name }}
                    </button>
                </li>
            @endforeach
        </ol>
    </nav>
    <div class="flex items-center gap-2 justify-self-end">
        <div id="music" hidden class="flex items-center rounded-full border border-white/60 bg-[#14233b]/60 text-white">
            <button type="button" id="music-toggle" class="flex min-h-11 min-w-11 cursor-pointer items-center justify-center gap-2 rounded-full px-2.5 font-semibold hover:bg-[#14233b] focus-visible:outline-3 focus-visible:outline-white">
                <svg class="off size-5 flex-none" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M6 3.5v13l11-6.5z"/></svg>
                <svg class="on size-5 flex-none" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M5 3.5h3.5v13H5zM11.5 3.5H15v13h-3.5z"/></svg>
                <span class="off pr-1 text-[15px] xl:hidden">Music</span>
                <span id="music-title" class="max-w-40 truncate text-[15px] max-xl:hidden"></span>
            </button>
            <button type="button" id="music-next" aria-label="Next song" class="grid size-11 cursor-pointer place-items-center rounded-full hover:bg-[#14233b] focus-visible:outline-3 focus-visible:outline-white">
                <svg class="size-5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M4 3.5v13l9-6.5zM14 3.5h2.5v13H14z"/></svg>
            </button>
        </div>
        <button type="button" id="open-pages" data-open-pages aria-label="My pages" title="My pages" class="max-sm:hidden inline-flex min-h-11 cursor-pointer items-center gap-1.5 rounded-full border border-white/60 bg-[#14233b]/60 px-3.5 font-semibold text-white hover:bg-[#14233b] focus-visible:outline-3 focus-visible:outline-white sm:px-4">
            <svg class="size-5 flex-none" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round" aria-hidden="true"><path d="M6 3h8v14H6zM3 5v10M17 5v10"/></svg>
            <span class="whitespace-nowrap max-sm:sr-only lg:max-2xl:sr-only">My pages</span>
        </button>
        <button type="button" id="new" class="inline-flex min-h-11 cursor-pointer items-center rounded-full border border-white/60 bg-[#14233b]/60 px-4 font-semibold text-white hover:bg-[#14233b] focus-visible:outline-3 focus-visible:outline-white" aria-label="New article">New<span class="whitespace-pre max-sm:hidden"> article</span></button>
    </div>
</header>

<main class="w-full flex-1 rounded-t-3xl bg-white px-4 py-7 sm:px-8 lg:overflow-y-auto lg:py-8">
    {{-- On a phone the header has no room for My pages, so it sits here, above each step. --}}
    <div class="-mt-3 mb-5 flex items-center justify-between gap-3 border-b border-line pb-3 sm:hidden">
        <p class="min-w-0 truncate text-[15px] text-soft">Hi, <span class="font-semibold text-ink">{{ $member->name }}</span></p>
        <button type="button" data-open-pages class="inline-flex min-h-11 flex-none cursor-pointer items-center gap-1.5 rounded-full bg-desk px-4 font-semibold text-white hover:bg-ink focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-press">
            <svg class="size-5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round" aria-hidden="true"><path d="M6 3h8v14H6zM3 5v10M17 5v10"/></svg>
            My pages
        </button>
    </div>
    <form class="mx-auto max-w-xl">
        <section data-panel="1">
            <h2 tabindex="-1" class="step-title">Add your pictures</h2>
            <p class="step-intro">Choose two screenshots. You can pick both at once.</p>
            <div class="mt-6 grid grid-cols-2 items-start gap-3 sm:gap-4">
                @foreach ([1 => 'Top picture', 2 => 'Bottom picture'] as $slot => $name)
                    <div id="photo-{{ $slot }}" class="rounded-2xl">
                        <input type="file" id="file-{{ $slot }}" accept="image/*" multiple hidden>
                        @foreach (['zoom' => 1, 'x' => .5, 'y' => .5] as $key => $value)
                            <input type="hidden" id="{{ $key }}-{{ $slot }}" value="{{ $value }}">
                        @endforeach
                        <button type="button" data-add data-empty class="flex min-h-52 w-full cursor-pointer flex-col items-center justify-center gap-1 rounded-2xl border-2 border-dashed border-[#8d95a8] bg-mist p-3 text-center hover:border-press hover:bg-white focus-visible:outline-3 focus-visible:outline-press">
                            <svg class="size-10 text-press" viewBox="0 0 40 40" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="4" y="8" width="32" height="25" rx="4"/><circle cx="13" cy="16.5" r="2.5"/><path d="m5 29 9-8 6 5 7-8 9 9"/></svg>
                            <span class="text-lg font-semibold">{{ $name }}</span>
                            <span class="text-soft">Tap to choose<span class="max-lg:hidden">, or drop it here</span></span>
                        </button>
                        <div data-view hidden>
                            <h3 class="mb-1.5 font-semibold">{{ $name }}</h3>
                            <button type="button" data-edit aria-label="Edit {{ strtolower($name) }}" class="block w-full cursor-pointer overflow-hidden rounded-xl focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-press">
                                <canvas class="block h-auto w-full" width="600" height="400"></canvas>
                            </button>
                            <div class="flex flex-wrap gap-x-2">
                                <button type="button" data-add class="btn-text">Change</button>
                                <button type="button" data-remove class="btn-text">Remove</button>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
            <input type="hidden" id="split" value="0.5">
            <button type="button" id="edit" hidden class="btn-line mt-4 w-full border-ink!">Edit size and position</button>
            <button type="button" id="swap" hidden class="btn-line mt-3 w-full">Swap top and bottom</button>
        </section>

        <section data-panel="2">
            <h2 tabindex="-1" class="step-title">Write the story</h2>
            <p class="step-intro">Let a free AI write it, or type it yourself.</p>
            <div role="group" aria-label="Who writes the story" class="mt-5 grid grid-cols-2 gap-1 rounded-2xl bg-paper p-1">
                @foreach (['ai' => 'AI writes it', 'self' => 'I write it'] as $mode => $name)
                    <button type="button" data-mode="{{ $mode }}" class="min-h-12 cursor-pointer rounded-xl text-[17px] font-semibold text-soft hover:text-ink focus-visible:outline-3 focus-visible:outline-press aria-pressed:bg-white aria-pressed:text-ink aria-pressed:shadow-sm">{{ $name }}</button>
                @endforeach
            </div>

            <div id="ai" class="mt-5 space-y-4">
                <div class="card">
                    <label for="details" class="label text-lg">What happened?</label>
                    <p class="text-soft">A sentence or two is enough. Taglish is fine.</p>
                    <textarea id="details" rows="3" class="field" placeholder="Nag meet up ang mga residents dala ang pickup trucks nila"></textarea>
                </div>
                <div class="card">
                    <h3 class="text-lg font-semibold">Ask the AI</h3>
                    <p class="text-soft">These buttons copy the prompt and open the AI. Paste it there, attach your screenshots, and send.</p>
                    <div class="mt-3 grid grid-cols-2 gap-3">
                        <a data-ai href="https://chatgpt.com/" target="_blank" rel="noopener noreferrer" class="btn-main">Open ChatGPT</a>
                        <a data-ai href="https://gemini.google.com/" target="_blank" rel="noopener noreferrer" class="btn-main">Open Gemini</a>
                    </div>
                    <button type="button" id="copy-prompt" class="btn-text mt-1 -ml-2">Copy prompt only</button>
                </div>
                <div class="card">
                    <label for="reply" class="label text-lg">Bring back the reply</label>
                    <p class="text-soft">Copy the AI's whole answer and paste it here. The article fills in by itself.</p>
                    <textarea id="reply" rows="3" class="field" placeholder="Paste the AI reply here"></textarea>
                    <button type="button" id="paste-reply" class="btn-line mt-3 w-full">Paste reply</button>
                </div>
            </div>

            <div id="written" class="mt-7">
                <h3 id="written-title" tabindex="-1" class="mb-4 border-t border-line pt-6 text-lg font-semibold outline-none">Read it, then change a few lines to your own words</h3>
                <label for="headline" class="label">Headline</label>
                <input type="text" id="headline" maxlength="90" autocomplete="off" class="field uppercase placeholder:normal-case" placeholder="3 to 8 words">
                <label for="body" class="label mt-5">Article</label>
                <p class="text-soft">Leave an empty line between paragraphs.</p>
                <textarea id="body" rows="12" class="field"></textarea>
                <p id="count" class="mt-1.5 text-soft"></p>
                <p id="too-long" role="status" hidden class="mt-2 rounded-xl bg-press px-4 py-3 font-semibold text-white">The article is too long for the page. Shorten it.</p>
            </div>
        </section>

        <section data-panel="3">
            <h2 tabindex="-1" class="step-title">Add the details</h2>
            <p class="step-intro">Your names are remembered for the next article.</p>
            <div class="mt-6 grid gap-5 sm:grid-cols-2">
                <label for="number" class="label">Publication number
                    <input type="text" id="number" inputmode="numeric" maxlength="12" autocomplete="off" placeholder="206" class="field">
                </label>
                <label for="date" class="label">Date
                    <input type="date" id="date" class="field">
                </label>
                <label for="article-by" class="label">Article by
                    <input type="text" id="article-by" maxlength="60" class="field">
                </label>
                <label for="photo-by" class="label">Photo by
                    <input type="text" id="photo-by" maxlength="60" class="field">
                </label>
            </div>
            <button type="button" id="same-name" class="btn-text mt-1 -ml-2">Use the same name for both</button>
        </section>

        <section data-panel="4">
            <h2 id="finish-title" tabindex="-1" class="step-title">Your page is ready</h2>
            <p class="step-intro">Download the image, copy the caption, then post them together.</p>
            <div id="missing" hidden class="mt-4 rounded-2xl bg-paper p-4">
                <p class="font-semibold">Still to fix</p>
                <ul id="missing-list" class="mt-1"></ul>
            </div>
            <button type="button" id="share" hidden class="btn-line mt-5 w-full">Share image</button>
            <button type="button" data-open-pages class="btn-line mt-3 w-full">
                <svg class="size-5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round" aria-hidden="true"><path d="M6 3h8v14H6zM3 5v10M17 5v10"/></svg>
                My pages
            </button>
            <div class="mt-8 flex items-center justify-between gap-3">
                <h3 class="text-lg font-semibold">Caption</h3>
                <button type="button" id="copy-caption" class="btn-line">Copy caption</button>
            </div>
            <p id="caption" class="mt-3 max-h-80 overflow-y-auto rounded-2xl bg-mist p-4 wrap-anywhere whitespace-pre-wrap"></p>
        </section>
    </form>
    <div class="mx-auto mt-10 flex max-w-xl flex-wrap items-center justify-between gap-x-3 border-t border-line pt-4 text-soft">
        <p>Signed in as <span id="member-name" class="font-semibold text-ink">{{ $member->name }}</span></p>
        <div class="flex">
            <button type="button" data-open-pages class="btn-text">My pages</button>
            <form method="post" action="{{ route('logout') }}">@csrf<button class="btn-text -mr-2">Log out</button></form>
        </div>
    </div>
    <footer class="mx-auto mt-6 max-w-xl">
        <a href="https://jnasystems.online/" target="_blank" rel="noopener" class="credit group block overflow-hidden rounded-2xl px-5 pt-5 pb-12 text-white transition-shadow hover:shadow-xl focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-press sm:px-6">
            <span class="block text-[15px] font-medium text-white/90">Developed by:</span>
            <span class="mt-1.5 block font-title text-[clamp(1.6rem,7.6vw,2.25rem)] leading-none font-extrabold tracking-tight text-[#ffd68a] decoration-2 underline-offset-4 group-hover:underline">Jhun Norman Alonzo</span>
            <span class="mt-1 block text-[17px] font-semibold">Senior Full-stack Engineer</span>
            <span class="mt-3 block text-[15px] font-medium text-white/90">RP name:</span>
            <span class="mt-0.5 block font-title text-[clamp(1.3rem,6vw,1.625rem)] leading-tight font-bold tracking-tight text-[#ffd68a]">CaptainLuffy Cavallero</span>
            <span class="mt-3 inline-flex items-center gap-1.5 rounded-full bg-[#14233b] px-3 py-1 text-[15px] font-medium ring-1 ring-white/50">jnasystems.online
                <svg class="size-4" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 11l6-6M6 5h5v5"/></svg>
            </span>
        </a>
    </footer>
</main>

<section aria-label="Finished page" id="result" class="flex flex-1 flex-col items-center justify-center px-4 pb-6 sm:px-8 lg:col-start-2 lg:p-0 lg:pl-6 lg:row-span-2 lg:row-start-2 lg:min-h-0">
    <canvas id="page" width="1414" height="2000" role="img" aria-label="Preview of the newspaper page"
            class="block h-auto w-full max-w-2xl cursor-pointer rounded-sm shadow-[0_16px_40px_rgb(0_0_0/.4)] lg:max-h-full lg:w-auto lg:max-w-full"></canvas>
</section>

<div class="sticky bottom-0 z-10 flex gap-3 border-t border-line bg-white px-4 py-3 pb-[max(.75rem,env(safe-area-inset-bottom))] sm:px-8 lg:static lg:col-start-1 lg:row-start-3 lg:rounded-b-3xl">
    <button type="button" id="back" class="btn-line">Back</button>
    <button type="button" id="preview" class="btn-line flex-1 lg:hidden" aria-pressed="false">Preview</button>
    <button type="button" id="next" class="btn-main flex-1 gap-0!">Next<span class="whitespace-pre max-lg:hidden">: <span id="next-name"></span></span></button>
    <button type="button" id="download" hidden class="btn-main flex-1">Download image</button>
</div>

<p id="message" role="status" class="pointer-events-none fixed inset-x-4 bottom-24 z-20 mx-auto w-fit max-w-md lg:right-auto lg:bottom-32 lg:left-14 lg:mx-0 rounded-xl bg-ink px-5 py-3 text-center font-medium text-white opacity-0 shadow-lg transition-opacity motion-reduce:transition-none"></p>

<section id="video-box" hidden aria-label="Music video" class="overflow-hidden rounded-2xl bg-[#14171f] text-white ring-1 ring-white/30 lg:fixed lg:right-6 lg:bottom-6 lg:z-10 lg:w-64 lg:shadow-2xl">
    <div class="flex items-center gap-1 pl-3">
        <p id="video-name" class="min-w-0 flex-1 truncate text-[15px] font-medium"></p>
        <button type="button" id="video-close" aria-label="Close the video and stop the music" class="grid size-11 flex-none cursor-pointer place-items-center rounded-full hover:bg-white/10 focus-visible:outline-3 focus-visible:outline-white">
            <svg class="size-5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" aria-hidden="true"><path d="m5 5 10 10M15 5 5 15"/></svg>
        </button>
    </div>
    <div class="h-[200px]"><div id="video"></div></div>
</section>

<dialog id="editor" aria-label="Edit pictures" class="m-0 flex-col bg-[#14171f] p-0 text-white">
    <div class="flex items-center justify-between gap-3 px-3 pt-[max(.5rem,env(safe-area-inset-top))] pb-2 sm:px-6">
        <button type="button" id="editor-cancel" class="btn text-white hover:bg-white/10 focus-visible:outline-white">Cancel</button>
        <h2 autofocus tabindex="-1" class="text-lg font-semibold outline-none">Edit pictures</h2>
        <button type="button" id="editor-done" class="btn bg-white text-ink hover:bg-paper focus-visible:outline-white">Done</button>
    </div>
    <div id="stage-area" class="grid min-h-0 flex-1 place-items-center px-4">
        <div id="stage" class="relative flex flex-col justify-between">
            @foreach ([1 => 'Top picture', 2 => 'Bottom picture'] as $slot => $name)
                <canvas data-slot="{{ $slot }}" width="1000" height="600" tabindex="0" role="img" aria-label="{{ $name }}. Arrow keys move it, plus and minus zoom." class="block h-auto w-full focus-visible:outline-3 focus-visible:outline-white"></canvas>
            @endforeach
            <div id="divider" role="slider" tabindex="0" aria-orientation="vertical" aria-label="Height of the top picture" aria-valuemin="25" aria-valuemax="75" class="absolute inset-x-0 grid h-12 -translate-y-1/2 place-items-center focus-visible:outline-3 focus-visible:outline-white">
                <span class="grid h-9 w-20 place-items-center rounded-full bg-press shadow-lg ring-2 ring-white">
                    <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m7 9 5-5 5 5M7 15l5 5 5-5"/></svg>
                </span>
            </div>
        </div>
    </div>
    <div class="flex items-center justify-between gap-4 px-4 pt-3 pb-[max(.75rem,env(safe-area-inset-bottom))] sm:justify-center sm:px-6">
        <p class="text-[15px] leading-snug text-white/85">Drag a picture to move it. <span class="pointer-coarse:hidden">Scroll to zoom.</span><span class="hidden pointer-coarse:inline">Two fingers to zoom.</span> <span id="divider-hint">Pull the red handle to resize.</span></p>
        <button type="button" id="auto-fit" class="btn flex-none border border-white/60 text-white hover:bg-white/10 focus-visible:outline-white">Auto fit</button>
    </div>
</dialog>

<dialog id="pages" aria-labelledby="pages-title" class="m-0 h-dvh max-h-none w-dvw max-w-none flex-col bg-mist p-0 text-ink backdrop:bg-black/60 lg:m-auto lg:h-[min(88dvh,60rem)] lg:w-[min(92vw,72rem)] lg:rounded-3xl">
    <div class="flex items-center justify-between gap-3 bg-desk px-4 pt-[max(.5rem,env(safe-area-inset-top))] pb-2 text-white sm:px-6 lg:py-3">
        <div>
            <h2 id="pages-title" tabindex="-1" class="font-title text-2xl leading-none font-bold outline-none">My pages</h2>
            <p class="mt-1 text-[15px] text-white/75">On any phone or computer you sign in on. Your last 40 pages stay.</p>
        </div>
        <button type="button" id="pages-close" class="btn flex-none bg-white text-ink hover:bg-paper focus-visible:outline-white">Close</button>
    </div>
    <p id="pages-status" role="status" class="hidden bg-ink px-4 py-2 text-center font-medium text-white sm:px-6"></p>
    <div class="min-h-0 flex-1 overflow-y-auto p-4 sm:p-6">
        <p id="pages-loading" hidden class="py-16 text-center text-soft">Loading your pages…</p>
        <div id="pages-empty" hidden class="mx-auto max-w-sm py-16 text-center">
            <svg class="mx-auto size-14 text-soft" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.2" stroke-linejoin="round" aria-hidden="true"><path d="M6 3h8v14H6zM3 5v10M17 5v10"/></svg>
            <p class="mt-3 text-lg font-semibold">No pages yet</p>
            <p class="mt-1 text-soft">Each page you download or share shows up here, so you can save it again later.</p>
        </div>
        <ul id="pages-list" class="grid grid-cols-2 gap-3 sm:grid-cols-3 sm:gap-4 lg:grid-cols-4"></ul>
    </div>
</dialog>

<template id="page-card">
    <li class="flex flex-col overflow-hidden rounded-2xl bg-white ring-1 ring-line">
        <button type="button" data-act="download" class="block cursor-pointer bg-paper focus-visible:outline-3 focus-visible:-outline-offset-3 focus-visible:outline-press">
            <img alt="" class="block aspect-[1414/2000] w-full object-cover">
        </button>
        <div class="flex flex-1 flex-col p-3">
            <p class="text-[13px] font-semibold tracking-wide text-soft uppercase"><span data-f="number"></span><span data-f="when"></span></p>
            <p data-f="headline" class="mt-0.5 line-clamp-3 font-title text-[17px] leading-tight font-bold uppercase"></p>
            <div class="mt-auto grid grid-cols-2 gap-1.5 pt-3">
                <button type="button" data-act="download" class="btn col-span-2 min-h-10! bg-press px-2! text-[15px]! text-white hover:bg-press-deep">Download</button>
                <button type="button" data-act="share" class="btn min-h-10! border border-line px-2! text-[15px]! hover:bg-mist">Share</button>
                <button type="button" data-act="caption" class="btn min-h-10! border border-line px-2! text-[15px]! hover:bg-mist">Caption</button>
                <button type="button" data-act="delete" class="btn col-span-2 min-h-10! px-2! text-[15px]! font-medium! text-soft hover:bg-press/10 hover:text-press">Delete</button>
            </div>
        </div>
    </li>
</template>

<dialog id="confirm-new" class="m-auto w-[min(92vw,26rem)] rounded-2xl p-6 text-ink backdrop:bg-black/60">
    <form method="dialog">
        <h2 class="font-title text-2xl leading-none font-bold">Start a new article?</h2>
        <p class="mt-3 text-[17px]">This clears the pictures and text. The names stay.</p>
        <div class="mt-5 flex justify-end gap-3">
            <button value="no" class="btn-line">Cancel</button>
            <button value="yes" class="btn-main">Start new</button>
        </div>
    </form>
</dialog>
</body>
</html>
