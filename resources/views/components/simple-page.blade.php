{{-- Shell for the sign-in pages: the city behind one white card. --}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} · RP Journal</title>
    <meta name="theme-color" content="#14304f">
    <meta name="robots" content="noindex">
    <link rel="icon" href="/icons/icon-192.png">
    <link rel="apple-touch-icon" href="/icons/icon-192.png">
    @vite(['resources/css/app.css'])
</head>
<body class="flex min-h-dvh flex-col items-center justify-center px-4 py-8 font-sans text-ink">
    <p class="mb-5 font-title text-[34px] leading-none font-extrabold tracking-tight text-white">RP Journal</p>
    <main class="card w-full max-w-sm p-6! shadow-2xl">
        {{ $slot }}
    </main>
</body>
</html>
