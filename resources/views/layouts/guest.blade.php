<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ request()->attributes->get('host_tenant')?->name ?? config('app.name', 'Laravel') }}</title>

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="skeuo-paper font-sans text-stone-800 antialiased">
        <div class="min-h-screen flex flex-col sm:justify-center items-center pt-8 sm:pt-0 px-4">
            <a href="/" class="flex flex-col items-center gap-2 mb-6">
                <span class="skeuo-btn !p-0 w-16 h-16 !rounded-2xl pointer-events-none"><x-icon name="wifi" class="w-8 h-8" /></span>
                <span class="font-bold text-stone-700 [text-shadow:0_1px_0_#fff]">{{ request()->attributes->get('host_tenant')?->name ?? config('app.name') }}</span>
            </a>

            <div class="skeuo-console w-full sm:max-w-md px-6 py-6">
                {{ $slot }}
            </div>
        </div>
    </body>
</html>
