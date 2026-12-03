<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="robots" content="noindex">
        <title>Control center &mdash; {{ config('app.name') }}</title>
        @vite(['resources/css/app.css'])
        @livewireStyles
    </head>
    {{-- Deliberately unlike the business admin: warm "control center" colours, platform-wide navigation only. --}}
    <body class="skeuo-leather font-sans antialiased text-stone-300" x-data="{ mobileOpen: false }">
        @php
            $admin = auth('super')->user();
            $nav = [
                ['super.dashboard', 'Dashboard', 'chart'],
                ['super.tenants', 'Businesses', 'building'],
                ['super.invoices', 'Invoices', 'currency'],
                ['super.plans', 'Plans', 'ticket'],
                ['super.team', 'Team', 'users'],
                ['super.audit', 'Audit log', 'key'],
                ['super.settings', 'Settings', 'settings'],
            ];
            $current = collect($nav)->first(fn ($l) => request()->routeIs($l[0]))[1] ?? 'Control center';
            // Inside one business: its own tabs (the same pages its admins use).
            $managed = request()->routeIs('super.tenants.*') ? \App\Models\Tenant::current() : null;
            $tabs = [
                ['super.tenants.show', 'Overview'], ['super.tenants.dashboard', 'Dashboard'], ['super.tenants.plans', 'Plans'],
                ['super.tenants.sites', 'Sites'], ['super.tenants.vouchers', 'Vouchers'], ['super.tenants.clients', 'Clients'], ['super.tenants.users', 'Staff'], ['super.tenants.settings', 'Settings'],
            ];
            if ($managed) {
                $current = 'Businesses / '.$managed->name;
            }
        @endphp

        <div class="min-h-screen flex">
            <aside :class="mobileOpen ? 'translate-x-0' : '-translate-x-full md:translate-x-0'"
                class="skeuo-brushed fixed inset-y-0 left-0 z-50 w-64 flex flex-col transition-transform !bg-[#2b1d13]">
                <a href="{{ route('super.dashboard') }}" class="h-16 flex items-center gap-3 px-5 border-b border-amber-900/40">
                    <span class="skeuo-btn skeuo-btn-brass !p-0 w-9 h-9 pointer-events-none">
                        <x-icon name="building" class="w-5 h-5" />
                    </span>
                    <span class="leading-tight">
                        <span class="block font-bold text-white">{{ config('app.name') }}</span>
                        <span class="block skeuo-engraved !text-[10px]">Control center</span>
                    </span>
                </a>

                <nav class="flex-1 py-4 px-3 space-y-1">
                    @foreach ($nav as [$route, $label, $icon])
                        <a href="{{ route($route) }}"
                           class="skeuo-key {{ request()->routeIs($route) || ($route === 'super.tenants' && request()->routeIs('super.tenants.*')) ? 'skeuo-key-active' : '' }}">
                            <x-icon :name="$icon" class="w-5 h-5" /> {{ $label }}
                        </a>
                    @endforeach
                </nav>

                <div class="p-4 border-t border-black/50 shadow-[inset_0_1px_0_rgba(255,220,170,.06)]">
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
                <header class="skeuo-brushed !bg-[#2b1d13] h-16 flex items-center gap-3 px-4 md:px-6 sticky top-0 z-30 shadow-[0_2px_8px_rgba(0,0,0,.5)]">
                    <button @click="mobileOpen = true" type="button" class="md:hidden p-2 text-stone-400"><x-icon name="menu" class="w-5 h-5" /></button>
                    <h1 class="text-base font-semibold text-white">{{ $current }}</h1>
                    <span class="ml-auto flex items-center gap-2"><span class="skeuo-led skeuo-led-amber"></span><span class="skeuo-lcd !py-1 text-[11px] font-bold tracking-widest">SUPER ADMIN</span></span>
                </header>
                <main class="p-4 md:p-6 max-w-[1400px] mx-auto">
                    @if ($managed)
                        <nav class="skeuo-switch !bg-none !bg-black/30 flex flex-wrap gap-1 mb-6">
                            @foreach ($tabs as [$route, $label])
                                <a href="{{ route($route, $managed) }}"
                                   class="px-3 py-1.5 text-sm font-semibold rounded-lg {{ request()->routeIs($route) ? 'skeuo-btn skeuo-btn-brass !py-1.5' : 'text-stone-400 hover:text-white' }}">{{ $label }}</a>
                            @endforeach
                        </nav>
                    @endif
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
