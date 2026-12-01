<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="robots" content="noindex">
        <title>Control center &mdash; {{ config('app.name') }}</title>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @livewireStyles
    </head>
    {{-- Deliberately unlike the business admin: warm "control center" colours, platform-wide navigation only. --}}
    <body class="font-sans antialiased bg-stone-950 text-stone-300" x-data="{ mobileOpen: false }">
        @php
            $admin = auth('super')->user();
            $nav = [
                ['super.dashboard', 'Dashboard', 'chart'],
                ['super.tenants', 'Businesses', 'building'],
                ['super.invoices', 'Invoices', 'currency'],
                ['super.plans', 'Plans', 'ticket'],
                ['super.audit', 'Audit log', 'key'],
                ['super.settings', 'Settings', 'settings'],
            ];
            $current = collect($nav)->first(fn ($l) => request()->routeIs($l[0]))[1] ?? 'Control center';
        @endphp

        <div class="min-h-screen flex">
            <aside :class="mobileOpen ? 'translate-x-0' : '-translate-x-full md:translate-x-0'"
                class="fixed inset-y-0 left-0 z-50 w-64 flex flex-col bg-gradient-to-b from-amber-950 to-stone-950 border-r border-amber-900/40 transition-transform">
                <a href="{{ route('super.dashboard') }}" class="h-16 flex items-center gap-3 px-5 border-b border-amber-900/40">
                    <span class="w-9 h-9 rounded-lg bg-amber-500 flex items-center justify-center text-stone-950">
                        <x-icon name="building" class="w-5 h-5" />
                    </span>
                    <span class="leading-tight">
                        <span class="block font-bold text-white">{{ config('app.name') }}</span>
                        <span class="block text-[11px] uppercase tracking-wider text-amber-400">Control center</span>
                    </span>
                </a>

                <nav class="flex-1 py-4 px-3 space-y-1">
                    @foreach ($nav as [$route, $label, $icon])
                        <a href="{{ route($route) }}"
                           class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium {{ request()->routeIs($route) ? 'bg-amber-500/15 text-amber-300' : 'text-stone-400 hover:bg-amber-900/30 hover:text-white' }}">
                            <x-icon :name="$icon" class="w-5 h-5" /> {{ $label }}
                        </a>
                    @endforeach
                </nav>

                <div class="p-4 border-t border-amber-900/40">
                    <p class="text-sm font-semibold text-white truncate">{{ $admin->name }}</p>
                    <p class="text-xs text-amber-400">Platform admin</p>
                    <form method="POST" action="{{ route('super.logout') }}" class="mt-3">
                        @csrf
                        <button class="w-full flex items-center gap-2 text-sm text-stone-400 hover:text-white"><x-icon name="logout" class="w-4 h-4" /> Log out</button>
                    </form>
                </div>
            </aside>

            <div x-show="mobileOpen" x-cloak @click="mobileOpen = false" class="fixed inset-0 bg-black/60 z-40 md:hidden"></div>

            <div class="flex-1 min-w-0 md:ml-64">
                <header class="h-16 flex items-center gap-3 px-4 md:px-6 border-b border-amber-900/30 bg-stone-950/80 backdrop-blur sticky top-0 z-30">
                    <button @click="mobileOpen = true" type="button" class="md:hidden p-2 text-stone-400"><x-icon name="menu" class="w-5 h-5" /></button>
                    <h1 class="text-base font-semibold text-white">{{ $current }}</h1>
                    <span class="ml-auto text-[10px] font-bold uppercase tracking-wide bg-amber-500/15 text-amber-400 ring-1 ring-amber-500/30 rounded px-2 py-1">Super Admin</span>
                </header>
                <main class="p-4 md:p-6 max-w-[1400px] mx-auto">
                    @if (session('status'))
                        <div class="mb-4 bg-emerald-500/10 border border-emerald-500/30 text-emerald-300 text-sm rounded-lg px-4 py-3">{{ session('status') }}</div>
                    @endif
                    {{ $slot }}
                </main>
            </div>
        </div>

        @livewireScripts
    </body>
</html>
