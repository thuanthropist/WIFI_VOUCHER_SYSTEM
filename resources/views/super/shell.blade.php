<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>@yield('title', 'Control center')</title>
    @vite(['resources/css/app.css'])
</head>
<body class="skeuo-leather min-h-screen flex items-center justify-center font-sans text-stone-300 p-4">
    <div class="skeuo-panel w-full max-w-sm p-8 space-y-4">
        <div class="text-center mb-2">
            <span class="skeuo-btn skeuo-btn-brass !p-0 w-14 h-14 !rounded-2xl mb-3 pointer-events-none"><x-icon name="building" class="w-6 h-6" /></span>
            <h1 class="text-lg font-bold text-white">@yield('heading', 'Control center')</h1>
            <p class="skeuo-engraved">Platform admins only</p>
        </div>
        @yield('body')
    </div>
</body>
</html>
