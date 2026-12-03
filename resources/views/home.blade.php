@php
    $domain = config('app.tenant_domain');
    $tzs = fn ($n) => 'TZS '.number_format($n);
    $trial = $plans->first()->trial_days ?? $fallbackTrial;
    $locale = app()->getLocale();
@endphp
<!DOCTYPE html>
<html lang="{{ $locale }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name') }} · {{ __('Sell WiFi with vouchers') }}</title>
    <meta name="description" content="{{ __('Sell WiFi with vouchers: customers pay by phone, get connected instantly, and the money goes straight to the owner.') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="skeuo-paper font-sans text-stone-800 antialiased">

<header class="max-w-6xl mx-auto px-5 py-5 flex items-center justify-between gap-4">
    <a href="/" class="flex items-center gap-3 min-w-0">
        <span class="skeuo-btn !p-0 w-11 h-11 shrink-0 !rounded-xl pointer-events-none"><x-icon name="wifi" class="w-6 h-6" /></span>
        <span class="font-bold text-stone-800 [text-shadow:0_1px_0_#fff] hidden sm:inline">{{ config('app.name') }}</span>
    </a>
    <nav class="flex items-center gap-2 sm:gap-5 text-sm">
        <a href="#how" class="hidden md:inline text-stone-600 hover:text-stone-900">{{ __('How it works') }}</a>
        <a href="#pricing" class="hidden md:inline text-stone-600 hover:text-stone-900">{{ __('Pricing') }}</a>
        <div class="skeuo-switch flex text-xs font-bold" role="group" aria-label="{{ __('Language') }}">
            @foreach (['sw' => 'SW', 'en' => 'EN'] as $code => $label)
                <a href="?lang={{ $code }}" hreflang="{{ $code }}" @if ($locale === $code) aria-current="true" @endif
                   class="px-2.5 py-1 {{ $locale === $code ? 'skeuo-switch-on' : 'text-stone-500 hover:text-stone-800' }}">{{ $label }}</a>
            @endforeach
        </div>
        @auth
            <a href="{{ route('admin.dashboard') }}" class="skeuo-btn">{{ __('Dashboard') }}</a>
        @else
            <a href="{{ route('login') }}" class="font-semibold text-stone-700 hover:text-stone-900 px-1 sm:px-2">{{ __('Sign in') }}</a>
            <a href="{{ route('signup') }}" class="skeuo-btn">{{ __('Start free') }}</a>
        @endauth
    </nav>
</header>

<main>
    {{-- Hero --}}
    <section class="max-w-6xl mx-auto px-5 pt-8 pb-20 grid lg:grid-cols-[1.1fr_1fr] gap-12 items-center">
        <div>
            <p class="inline-flex items-center gap-2 text-xs font-semibold uppercase tracking-wider text-stone-500">
                <span class="skeuo-led"></span> {{ __('For WiFi owners in Tanzania') }}
            </p>
            <h1 class="mt-4 text-4xl sm:text-5xl font-extrabold leading-[1.08] text-stone-900 [text-shadow:0_1px_0_#fff]">
                {{ __('Sell WiFi with vouchers.') }}<br>{{ __('The money goes straight to you.') }}
            </h1>
            <p class="mt-5 text-lg text-stone-600 max-w-xl">
                {{ __('Customers pick a package, pay with mobile money and get connected in seconds. No selling vouchers by hand, no waiting.') }}
            </p>
            <div class="mt-8 flex flex-wrap gap-3">
                <a href="{{ route('signup') }}" class="skeuo-btn skeuo-btn-green !text-base !px-6 !py-3">{{ __('Open a free account') }}</a>
                <a href="#how" class="skeuo-btn skeuo-btn-steel !text-base !px-6 !py-3">{{ __('See how it works') }}</a>
            </div>
            <p class="mt-4 text-sm text-stone-500">{{ __(':days-day free trial. No card needed.', ['days' => $trial]) }}</p>
        </div>

        {{-- The product as the owner sees it: a live rack panel and the ticket the customer gets --}}
        <div class="relative" aria-hidden="true">
            <div class="skeuo-graphite rounded-3xl p-5 pb-28 sm:p-6 sm:pb-28 border border-black shadow-[0_30px_60px_-20px_rgba(40,25,5,.6)]">
                <div class="flex items-center justify-between">
                    <span class="skeuo-engraved">{{ __("Today's revenue") }}</span>
                    <span class="inline-flex items-center gap-2 text-xs text-stone-400"><span class="skeuo-led"></span> {{ __(':count routers online', ['count' => 3]) }}</span>
                </div>
                <div class="skeuo-lcd mt-3 text-3xl sm:text-4xl py-3">TZS 184,500</div>
                <div class="grid grid-cols-3 gap-3 mt-4">
                    @foreach ([[__('Vouchers'), '212'], [__('Online now'), '47'], [__('Payments'), '100%']] as [$label, $value])
                        <div class="skeuo-panel p-3">
                            <div class="skeuo-engraved">{{ $label }}</div>
                            <div class="mt-1 text-xl font-bold text-white">{{ $value }}</div>
                        </div>
                    @endforeach
                </div>
            </div>
            <div class="skeuo-ticket flex items-stretch absolute -bottom-6 left-4 sm:-left-8 w-72 rotate-[-4deg]">
                <div class="flex-1 p-4">
                    <div class="text-xs uppercase tracking-wider text-stone-500">{{ __('Package') }}</div>
                    <div class="font-bold text-stone-900">{{ __('24 hours') }} · TZS 1,000</div>
                    <div class="skeuo-stamp mt-2 text-center py-1.5 text-sm">K7M-29QX</div>
                </div>
                <div class="skeuo-ticket-stub w-[6.25rem] flex flex-col items-center justify-center text-emerald-700">
                    <x-icon name="check-circle" class="w-8 h-8" />
                    <span class="text-[11px] font-semibold mt-1">{{ __('Paid') }}</span>
                </div>
            </div>
        </div>
    </section>

    {{-- How it works --}}
    <section id="how" class="max-w-6xl mx-auto px-5 py-16">
        <h2 class="text-3xl font-extrabold text-stone-900 [text-shadow:0_1px_0_#fff]">{{ __('Three steps, then it runs itself') }}</h2>
        <ol class="mt-8 grid md:grid-cols-3 gap-5">
            @foreach ([
                ['signal', __('Connect your router'), __('Add your router (MikroTik, TP-Link Omada, UniFi or OpenWrt). We give you the RADIUS settings to paste in.')],
                ['ticket', __('Set your packages'), __('1 hour, 1 day, a week or GB: set the price and speed you want. The payment page shows your name and logo.')],
                ['bolt', __('Customers pay and connect'), __('Customers pay with M-Pesa, Airtel Money, Mixx by Yas or HaloPesa. The voucher is created and they are online instantly.')],
            ] as $i => [$icon, $title, $text])
                <li class="skeuo-console p-6">
                    <div class="flex items-center gap-3">
                        <span class="skeuo-switch w-10 h-10 flex items-center justify-center font-mono font-bold text-stone-600">{{ $i + 1 }}</span>
                        <x-icon :name="$icon" class="w-6 h-6 text-sky-700" />
                    </div>
                    <h3 class="mt-4 text-lg font-bold text-stone-900">{{ $title }}</h3>
                    <p class="mt-2 text-stone-600">{{ $text }}</p>
                </li>
            @endforeach
        </ol>
    </section>

    {{-- What you get --}}
    <section class="max-w-6xl mx-auto px-5 py-16">
        <h2 class="text-3xl font-extrabold text-stone-900 [text-shadow:0_1px_0_#fff]">{{ __('Everything a WiFi business needs') }}</h2>
        <div class="mt-8 grid sm:grid-cols-2 lg:grid-cols-3 gap-x-10 gap-y-8">
            @foreach ([
                ['currency', __('Money straight to you'), __('Payments land in your own Selcom, ClickPesa or AzamPay account. We never hold your money.')],
                ['globe', __('Your own address'), $domain ? __('Your business gets its own page: your-name.:domain', ['domain' => $domain]) : __('Every business has its own payment page with its name and logo.')],
                ['chart', __('Live revenue'), __("Today's sales, customers online and a daily report by email.")],
                ['card', __('Printable vouchers'), __('Print vouchers in bulk with QR codes for counter sales.')],
                ['users', __('Your staff'), __('Add attendants with fewer permissions than yours.')],
                ['chat', __('SMS to the customer'), __('Customers get their voucher code by SMS after paying.')],
            ] as [$icon, $title, $text])
                <div class="flex gap-4">
                    <span class="skeuo-btn skeuo-btn-steel !p-0 w-11 h-11 shrink-0 pointer-events-none"><x-icon :name="$icon" class="w-5 h-5" /></span>
                    <div>
                        <h3 class="font-bold text-stone-900">{{ $title }}</h3>
                        <p class="mt-1 text-stone-600">{{ $text }}</p>
                    </div>
                </div>
            @endforeach
        </div>
    </section>

    {{-- Pricing --}}
    <section id="pricing" class="max-w-6xl mx-auto px-5 py-16">
        <h2 class="text-3xl font-extrabold text-stone-900 [text-shadow:0_1px_0_#fff]">{{ __('Simple pricing: you pay per router') }}</h2>
        <p class="mt-3 text-stone-600 max-w-2xl">{{ __('No cut of your sales. A monthly fee for each active site or router.') }}</p>

        <div class="mt-8 grid md:grid-cols-2 lg:grid-cols-3 gap-5">
            @forelse ($plans as $plan)
                <div class="skeuo-console p-6 flex flex-col">
                    <h3 class="font-bold text-stone-900 text-lg">{{ $plan->name }}</h3>
                    <div class="mt-3"><span class="text-3xl font-extrabold text-stone-900">{{ $tzs($plan->price_per_site) }}</span> <span class="text-stone-500">{{ __('/ router / month') }}</span></div>
                    <ul class="mt-5 space-y-2 text-stone-600 flex-1">
                        <li class="flex gap-2"><x-icon name="check-circle" class="w-5 h-5 text-emerald-600 shrink-0" /> {{ $plan->max_sites ? __('Up to :count routers', ['count' => $plan->max_sites]) : __('Unlimited routers') }}</li>
                        <li class="flex gap-2"><x-icon name="check-circle" class="w-5 h-5 text-emerald-600 shrink-0" /> {{ __(':days-day free trial', ['days' => $plan->trial_days]) }}</li>
                        <li class="flex gap-2"><x-icon name="check-circle" class="w-5 h-5 text-emerald-600 shrink-0" /> {{ __('All features') }}</li>
                    </ul>
                    <a href="{{ route('signup') }}" class="skeuo-btn mt-6">{{ __('Start free') }}</a>
                </div>
            @empty
                <div class="skeuo-console p-6">
                    <div><span class="text-3xl font-extrabold text-stone-900">{{ $tzs($fallbackPrice) }}</span> <span class="text-stone-500">{{ __('/ router / month') }}</span></div>
                    <p class="mt-2 text-stone-600">{{ __(':days-day free trial', ['days' => $fallbackTrial]) }} · {{ __('All features') }}</p>
                    <a href="{{ route('signup') }}" class="skeuo-btn mt-6">{{ __('Start free') }}</a>
                </div>
            @endforelse
        </div>
    </section>

    {{-- Closing call --}}
    <section class="max-w-6xl mx-auto px-5 pb-20">
        <div class="skeuo-graphite rounded-3xl border border-black px-6 py-10 sm:px-12 flex flex-col md:flex-row md:items-center justify-between gap-6">
            <div>
                <h2 class="text-2xl sm:text-3xl font-extrabold text-white">{{ __('Your router can start selling today.') }}</h2>
                <p class="mt-2 text-stone-400">{{ __('Open an account, connect a router, set your first package.') }}</p>
            </div>
            <a href="{{ route('signup') }}" class="skeuo-btn skeuo-btn-green !text-base !px-6 !py-3 shrink-0">{{ __('Open a free account') }}</a>
        </div>
    </section>
</main>

<footer class="max-w-6xl mx-auto px-5 py-8 border-t border-stone-300/70 flex flex-col sm:flex-row justify-between gap-3 text-sm text-stone-500">
    <span>&copy; {{ now()->year }} {{ config('app.name') }}</span>
    <span class="flex gap-5">
        <a href="{{ route('login') }}" class="hover:text-stone-800">{{ __('Sign in') }}</a>
        <a href="{{ route('signup') }}" class="hover:text-stone-800">{{ __('Sign up') }}</a>
    </span>
</footer>

</body>
</html>
