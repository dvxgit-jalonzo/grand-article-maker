@extends('admin.layout', ['title' => 'Report'])

@section('content')
@php
    $label = $from->eq($to) ? $from->format('M j, Y') : $from->format('M j, Y').' – '.$to->format('M j, Y');
    $link = fn ($extra) => route('admin.report', array_filter([...request()->only('period', 'from', 'to', 'name'), ...$extra]));
@endphp
<section class="card">
    <form id="filters" class="grid gap-4 md:grid-cols-[minmax(0,1fr)_auto] md:items-end">
        <div>
            <p class="label">Period</p>
            <div class="mt-1.5 grid grid-cols-4 gap-1 rounded-xl bg-mist p-1 ring-1 ring-line">
                @foreach (['today' => 'Today', 'month' => 'Month', 'year' => 'Year', 'custom' => 'From – to'] as $key => $text)
                    <label @class(['flex min-h-11 cursor-pointer items-center justify-center rounded-lg px-1 text-center text-[15px] leading-tight font-semibold has-focus-visible:outline-3 has-focus-visible:outline-press sm:text-base', 'bg-ink text-white shadow' => $period === $key, 'hover:bg-white' => $period !== $key])>
                        <input type="radio" name="period" value="{{ $key }}" @checked($period === $key) class="sr-only" onchange="this.form.requestSubmit()">{{ $text }}
                    </label>
                @endforeach
            </div>
            <div @class(['mt-3 grid grid-cols-2 gap-3', 'hidden' => $period !== 'custom'])>
                <label class="text-soft">From<input type="date" name="from" value="{{ $from->toDateString() }}" class="field mt-0.5! py-2!" onchange="this.form.requestSubmit()"></label>
                <label class="text-soft">To<input type="date" name="to" value="{{ $to->toDateString() }}" class="field mt-0.5! py-2!" onchange="this.form.requestSubmit()"></label>
            </div>
        </div>
        <div class="md:w-72">
            <label for="name-filter" class="label">RP name</label>
            <select id="name-filter" name="name" class="field" onchange="this.form.requestSubmit()">
                <option value="">Everyone</option>
                @foreach ($names as $n)<option value="{{ $n }}" @selected($name === $n)>{{ $n }}</option>@endforeach
            </select>
        </div>
        <noscript><button class="btn-line">Show</button></noscript>
    </form>
</section>

<section class="card mt-5">
    <h1 class="text-xl font-semibold">{{ $name ? $name : 'Downloads per member' }} <span class="font-normal text-soft">· {{ $label }}</span></h1>
    <p class="mt-1 text-soft">{{ $counts->sum('total') }} in all.@unless ($name) Tap a name to see only theirs.@endunless</p>
    <table class="mt-3 w-full text-left">
        <thead class="text-soft"><tr class="border-b border-line"><th class="py-2 font-medium">Name</th><th class="py-2 text-right font-medium">Downloads</th><th class="py-2 text-right font-medium">Shares</th><th class="py-2 text-right font-medium">Total</th></tr></thead>
        <tbody>
        @forelse ($counts as $row)
            <tr @class(['border-b border-line', 'bg-paper' => $name === $row->name])>
                <td class="py-2 pr-3 break-all"><a href="{{ $link(['name' => $row->name]) }}" class="font-medium underline underline-offset-4">{{ $row->name }}</a></td>
                <td class="py-2 text-right tabular-nums">{{ $row->downloads }}</td>
                <td class="py-2 text-right tabular-nums">{{ $row->shares }}</td>
                <td class="py-2 text-right font-semibold tabular-nums">{{ $row->total }}</td>
            </tr>
        @empty
            <tr><td colspan="4" class="py-3 text-soft">No downloads in this period.</td></tr>
        @endforelse
        </tbody>
    </table>
    @if ($idle->isNotEmpty())
        <p class="mt-3 text-soft"><span class="font-medium text-ink">No downloads:</span> {{ $idle->join(', ') }}</p>
    @endif
</section>

<section id="logs" class="card mt-5">
    <div class="flex flex-wrap items-baseline justify-between gap-2">
        <h2 class="text-xl font-semibold">Logs @if ($name)<span class="font-normal text-soft">· {{ $name }}</span>@endif</h2>
        @if ($name)<a href="{{ $link(['name' => null]) }}" class="btn-text">Show everyone</a>@endif
    </div>
    <div class="overflow-x-auto">
        <table class="mt-3 w-full text-left">
            <thead class="text-soft"><tr class="border-b border-line"><th class="py-2 pr-3 font-medium">When</th><th class="py-2 pr-3 font-medium">Name</th><th class="py-2 pr-3 font-medium">How</th><th class="py-2 pr-3 font-medium">No.</th><th class="py-2 font-medium">Headline</th></tr></thead>
            <tbody>
            @forelse ($logs as $log)
                <tr class="border-b border-line last:border-0">
                    <td class="py-2 pr-3 whitespace-nowrap tabular-nums">{{ $log->created_at->format('M j, Y g:i A') }}</td>
                    <td class="py-2 pr-3 break-all">{{ $log->name }}</td>
                    <td class="py-2 pr-3">{{ ucfirst($log->kind) }}</td>
                    <td class="py-2 pr-3 tabular-nums">{{ $log->number }}</td>
                    <td class="py-2 uppercase">{{ $log->headline }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="py-3 text-soft">Nothing yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if ($logs->hasPages())
        <div class="mt-4 flex justify-between">
            @if ($logs->previousPageUrl())<a href="{{ $logs->previousPageUrl() }}#logs" class="btn-line">Newer</a>@else<span></span>@endif
            @if ($logs->nextPageUrl())<a href="{{ $logs->nextPageUrl() }}#logs" class="btn-line">Older</a>@endif
        </div>
    @endif
</section>
@endsection
