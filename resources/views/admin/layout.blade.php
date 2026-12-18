<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} · RP Journal admin</title>
    <meta name="robots" content="noindex">
    <link rel="icon" href="/icons/icon-192.png">
    @vite(['resources/css/app.css'])
</head>
<body class="min-h-dvh bg-mist! font-sans text-ink before:hidden">
<header class="bg-desk text-white">
    <div class="mx-auto flex max-w-5xl flex-wrap items-center gap-x-6 gap-y-1 px-4 pt-3 pb-2 sm:py-3">
        <p class="flex-1 font-title text-2xl font-extrabold tracking-tight sm:flex-none">RP Journal <span class="font-sans text-base font-medium text-white/70">admin</span></p>
        <nav class="order-last flex w-full gap-1 sm:order-none sm:w-auto sm:flex-1">
            @foreach (['admin.report' => 'Report', 'admin.members' => 'Members'] as $route => $label)
                <a href="{{ route($route) }}" @class(['flex-1 rounded-full px-4 py-2 text-center font-semibold sm:flex-none', 'bg-white text-ink' => request()->routeIs($route), 'bg-white/5 hover:bg-white/10' => ! request()->routeIs($route)])>{{ $label }}</a>
            @endforeach
        </nav>
        <form method="post" action="{{ route('admin.logout') }}">@csrf<button class="min-h-11 rounded-full px-4 font-semibold hover:bg-white/10">Log out</button></form>
    </div>
</header>
<main class="mx-auto max-w-5xl px-4 py-6">
    @if (session('status'))<p role="status" class="mb-4 flex items-center gap-2 rounded-xl bg-done px-4 py-3 font-medium text-white">{{ session('status') }}</p>@endif
    @yield('content')
</main>
</body>
</html>
