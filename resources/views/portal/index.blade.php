<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ request()->attributes->get('host_tenant')?->name ?? config('app.name') }} &mdash; Get WiFi Access</title>
    {{-- No external fonts: clients are behind the walled garden until they pay, so remote hosts never load. --}}
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="antialiased font-sans bg-slate-50">
    @livewire('portal.captive-portal', ['site' => request()->query('site')])

    @livewireScripts
</body>
</html>
