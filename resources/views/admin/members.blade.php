@extends('admin.layout', ['title' => 'Members'])

@php
    $added = session('added', []);
    $existing = session('existing', []);
    $many = str_contains(old('names', ''), "\n");
@endphp

@section('content')
<div class="flex flex-wrap items-end justify-between gap-2">
    <div>
        <h1 class="step-title text-[30px]">Members</h1>
        <p class="mt-1.5 text-[17px] text-soft">Only the names here can open RP Journal.</p>
    </div>
    <p class="rounded-full bg-white px-4 py-1.5 font-semibold ring-1 ring-line"><span class="tabular-nums">{{ $members->count() }}</span> {{ Str::plural('member', $members->count()) }}</p>
</div>

<div class="mt-5 grid items-start gap-5 lg:grid-cols-[22rem_1fr]">
    {{-- Add --}}
    <section class="card lg:sticky lg:top-5" aria-labelledby="add-title">
        <h2 id="add-title" class="text-xl font-semibold">Add a member</h2>
        <form method="post" id="add-form" class="mt-3" data-mode="{{ $many ? 'many' : 'one' }}">
            @csrf
            <div data-show="one">
                <label for="one-name" class="label">RP name</label>
                <div class="mt-1.5 flex gap-2">
                    <input type="text" id="one-name" name="names" maxlength="60" required autocomplete="off" autocapitalize="none" autocorrect="off" spellcheck="false"
                           value="{{ $many ? '' : old('names') }}" @disabled($many) placeholder="CaptainLuffy Cavallero" class="field mt-0!">
                    <button class="btn-main flex-none px-4!" aria-label="Add">
                        <svg class="size-5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" aria-hidden="true"><path d="M10 4v12M4 10h12"/></svg>
                        <span class="max-sm:hidden lg:hidden">Add</span>
                    </button>
                </div>
                <p id="one-check" class="mt-2 min-h-6 text-[15px] text-soft" aria-live="polite">Type it exactly as in RP. Capital letters count.</p>
            </div>

            <div data-show="many">
                <label for="many-names" class="label">RP names, one on each line</label>
                <textarea id="many-names" name="names" rows="7" required @disabled(! $many) spellcheck="false"
                          placeholder="CaptainLuffy Cavallero&#10;Juan Dela Cruz&#10;Maria Santos" class="field">{{ $many ? old('names') : '' }}</textarea>
                <p id="many-check" class="mt-2 min-h-6 text-[15px] text-soft" aria-live="polite">Paste a list from Discord or a sheet. Names already here are skipped.</p>
                <button class="btn-main mt-2 w-full">Add all</button>
            </div>

            @error('names')<p class="mt-2 rounded-xl bg-press/10 px-3 py-2 font-medium text-press">{{ $message }}</p>@enderror
        </form>
        <button type="button" id="switch-mode" class="btn-text mt-2 -ml-2">
            <span data-show="one">Add many at once</span><span data-show="many">Add just one</span>
        </button>

        @if ($added || $existing)
            <div class="mt-4 space-y-3 border-t border-line pt-4" role="status">
                @if ($added)
                    <div>
                        <p class="font-semibold text-done">✓ Added {{ count($added) }}</p>
                        <ul class="mt-1.5 flex flex-wrap gap-1.5">@foreach ($added as $n)<li class="rounded-full bg-done/10 px-3 py-1 text-[15px] font-medium text-done break-all">{{ $n }}</li>@endforeach</ul>
                    </div>
                @endif
                @if ($existing)
                    <div>
                        <p class="font-semibold text-soft">Already on the list</p>
                        <ul class="mt-1.5 flex flex-wrap gap-1.5">@foreach ($existing as $n)<li class="rounded-full bg-mist px-3 py-1 text-[15px] font-medium text-soft ring-1 ring-line break-all">{{ $n }}</li>@endforeach</ul>
                    </div>
                @endif
            </div>
        @endif
    </section>

    {{-- List --}}
    <section class="card p-0! overflow-hidden" aria-labelledby="list-title">
        <div class="flex flex-wrap items-center gap-3 border-b border-line p-4 sm:p-5">
            <h2 id="list-title" class="text-xl font-semibold">On the list</h2>
            @if ($members->isNotEmpty())
                <label class="relative ml-auto w-full sm:w-64">
                    <span class="sr-only">Search names</span>
                    <svg class="pointer-events-none absolute top-1/2 left-3.5 size-5 -translate-y-1/2 text-soft" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="9" cy="9" r="5.5"/><path d="m13.5 13.5 3 3"/></svg>
                    <input type="search" id="search" placeholder="Search" autocomplete="off" class="field mt-0! py-2.5! pl-11!">
                </label>
            @endif
        </div>

        @if ($members->isEmpty())
            <div class="px-5 py-12 text-center">
                <p class="text-4xl" aria-hidden="true">👥</p>
                <p class="mt-3 text-lg font-semibold">No members yet</p>
                <p class="mt-1 text-soft">Add a name, and that person can sign in right away.</p>
            </div>
        @else
            <ul id="members">
                @foreach ($members->sortByDesc(fn ($m) => in_array($m->name, $added))->values() as $member)
                    @php $new = in_array($member->name, $added); @endphp
                    <li data-name="{{ Str::lower($member->name) }}" @class(['flex items-center gap-3 border-b border-line px-4 py-3 last:border-0 sm:px-5', 'bg-done/5' => $new])>
                        <span aria-hidden="true" class="grid size-11 flex-none place-items-center rounded-full bg-desk font-title text-lg font-bold text-[#ffd68a]">{{ Str::upper(mb_substr($member->name, 0, 1)) }}</span>
                        <div class="min-w-0 flex-1">
                            <p class="text-[17px] font-semibold break-words">{{ $member->name }}
                                @if ($new)<span class="ml-1 rounded-full bg-done px-2 py-0.5 align-middle text-[12px] font-bold tracking-wide text-white uppercase">New</span>@endif
                            </p>
                            <p class="text-[15px] text-soft">Added {{ $member->created_at->format('M j, Y') }} · {{ $member->downloads_count }} {{ Str::plural('download', $member->downloads_count) }}</p>
                        </div>
                        <button type="button" data-remove="{{ route('admin.members.remove', $member) }}" data-who="{{ $member->name }}"
                                class="grid size-11 flex-none cursor-pointer place-items-center rounded-full text-soft hover:bg-press/10 hover:text-press focus-visible:outline-3 focus-visible:outline-press sm:flex sm:w-auto sm:gap-1.5 sm:px-3"
                                aria-label="Remove {{ $member->name }}">
                            <svg class="size-5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 6h12M8 6V4h4v2M6 6l.7 10h6.6L14 6"/></svg>
                            <span class="font-medium max-sm:hidden">Remove</span>
                        </button>
                    </li>
                @endforeach
            </ul>
            <p id="no-match" hidden class="px-5 py-10 text-center text-soft">No name matches “<span id="no-match-text"></span>”.</p>
        @endif
    </section>
</div>

<dialog id="confirm-remove" class="m-auto w-[min(92vw,26rem)] rounded-2xl p-6 text-ink backdrop:bg-black/60">
    <form method="post" id="remove-form">
        @csrf @method('delete')
        <h2 class="font-title text-2xl leading-tight font-bold">Remove <span id="remove-who" class="break-all"></span>?</h2>
        <p class="mt-3 text-[17px]">They can no longer sign in. Their past downloads stay in the report.</p>
        <div class="mt-5 flex justify-end gap-3">
            <button type="button" value="cancel" formmethod="dialog" class="btn-line">Cancel</button>
            <button class="btn bg-press text-white hover:bg-press-deep">Remove</button>
        </div>
    </form>
</dialog>

<style>
    #add-form[data-mode='one'] ~ * [data-show='many'], #add-form[data-mode='one'] [data-show='many'],
    #add-form[data-mode='many'] ~ * [data-show='one'], #add-form[data-mode='many'] [data-show='one'] { display: none; }
</style>

<script>
(() => {
    const $ = (id) => document.getElementById(id);
    const names = @json($members->pluck('name'));
    const form = $('add-form');

    // One name or a list: only the visible box is sent.
    $('switch-mode').addEventListener('click', () => {
        const many = form.dataset.mode === 'one';
        form.dataset.mode = many ? 'many' : 'one';
        $('one-name').disabled = many;
        $('many-names').disabled = !many;
        if (many && $('one-name').value.trim()) $('many-names').value = $('one-name').value.trim() + '\n';
        (many ? $('many-names') : $('one-name')).focus();
        check();
    });

    // Says at once whether a name is new, already here, or here with other capital letters.
    const sameButCase = (n) => names.find((m) => m !== n && m.toLowerCase() === n.toLowerCase());
    function check() {
        const one = $('one-name').value.trim();
        const box = $('one-check');
        box.className = 'mt-2 min-h-6 text-[15px]';
        if (!one) { box.textContent = 'Type it exactly as in RP. Capital letters count.'; box.classList.add('text-soft'); }
        else if (names.includes(one)) { box.textContent = 'Already on the list.'; box.classList.add('text-soft'); }
        else if (sameButCase(one)) { box.textContent = `Careful: “${sameButCase(one)}” is on the list with other capital letters. Both would be allowed.`; box.classList.add('text-[#9a5b00]'); }
        else { box.textContent = `Will be added as “${one}”.`; box.classList.add('text-done'); }

        const list = [...new Set($('many-names').value.split('\n').map((n) => n.trim()).filter(Boolean))];
        const fresh = list.filter((n) => !names.includes(n));
        $('many-check').textContent = list.length
            ? `${fresh.length} new` + (list.length > fresh.length ? `, ${list.length - fresh.length} already on the list` : '') + '.'
            : 'Paste a list from Discord or a sheet. Names already here are skipped.';
    }
    $('one-name').addEventListener('input', check);
    $('many-names').addEventListener('input', check);
    $('many-names').addEventListener('keydown', (e) => (e.ctrlKey || e.metaKey) && e.key === 'Enter' && form.requestSubmit());
    check();
    @if ($added) $('one-name').focus(); @endif

    $('search')?.addEventListener('input', (e) => {
        const q = e.target.value.trim().toLowerCase();
        let shown = 0;
        for (const li of $('members').children) shown += !(li.hidden = !li.dataset.name.includes(q));
        $('no-match').hidden = shown > 0;
        $('no-match-text').textContent = e.target.value.trim();
    });

    const dialog = $('confirm-remove');
    document.addEventListener('click', (e) => {
        const button = e.target.closest('[data-remove]');
        if (!button) return;
        $('remove-form').action = button.dataset.remove;
        $('remove-who').textContent = button.dataset.who;
        dialog.showModal();
    });
    dialog.querySelector('[value=cancel]').addEventListener('click', () => dialog.close());
})();
</script>
@endsection
