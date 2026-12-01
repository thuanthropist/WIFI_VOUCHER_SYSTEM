<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>@yield('title', 'Control center')</title>
    @vite(['resources/css/app.css'])
</head>
<body class="min-h-screen flex items-center justify-center bg-gradient-to-br from-amber-950 via-stone-950 to-stone-950 font-sans text-stone-300 p-4">
    <div class="w-full max-w-sm bg-stone-900/80 ring-1 ring-amber-900/50 rounded-2xl p-8 space-y-4">
        <div class="text-center mb-2">
            <span class="inline-flex w-12 h-12 rounded-xl bg-amber-500 items-center justify-center text-stone-950 mb-3"><x-icon name="building" class="w-6 h-6" /></span>
            <h1 class="text-lg font-bold text-white">@yield('heading', 'Control center')</h1>
            <p class="text-xs text-amber-400 uppercase tracking-wider">Platform admins only</p>
        </div>
        @yield('body')
    </div>
</body>
</html>
