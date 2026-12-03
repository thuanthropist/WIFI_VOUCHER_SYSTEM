@php
    $domain = config('app.tenant_domain');
    $tzs = fn ($n) => 'TZS '.number_format($n);
@endphp
<!DOCTYPE html>
<html lang="sw">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name') }} · Uza WiFi kwa vocha</title>
    <meta name="description" content="Mfumo wa kuuza WiFi kwa vocha: mteja analipa kwa simu, anaunganishwa papo hapo, na pesa inaingia moja kwa moja kwa mmiliki.">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="skeuo-paper font-sans text-stone-800 antialiased">

<header class="max-w-6xl mx-auto px-5 py-5 flex items-center justify-between gap-4">
    <a href="/" class="flex items-center gap-3">
        <span class="skeuo-btn !p-0 w-11 h-11 !rounded-xl pointer-events-none"><x-icon name="wifi" class="w-6 h-6" /></span>
        <span class="font-bold text-stone-800 [text-shadow:0_1px_0_#fff]">{{ config('app.name') }}</span>
    </a>
    <nav class="flex items-center gap-2 sm:gap-5 text-sm">
        <a href="#jinsi" class="hidden md:inline text-stone-600 hover:text-stone-900">Inavyofanya kazi</a>
        <a href="#bei" class="hidden md:inline text-stone-600 hover:text-stone-900">Bei</a>
        @auth
            <a href="{{ route('admin.dashboard') }}" class="skeuo-btn">Dashibodi</a>
        @else
            <a href="{{ route('login') }}" class="font-semibold text-stone-700 hover:text-stone-900 px-2">Ingia</a>
            <a href="{{ route('signup') }}" class="skeuo-btn">Anza bure</a>
        @endauth
    </nav>
</header>

<main>
    {{-- Hero --}}
    <section class="max-w-6xl mx-auto px-5 pt-8 pb-20 grid lg:grid-cols-[1.1fr_1fr] gap-12 items-center">
        <div>
            <p class="inline-flex items-center gap-2 text-xs font-semibold uppercase tracking-wider text-stone-500">
                <span class="skeuo-led"></span> Kwa wamiliki wa WiFi Tanzania
            </p>
            <h1 class="mt-4 text-4xl sm:text-5xl font-extrabold leading-[1.08] text-stone-900 [text-shadow:0_1px_0_#fff]">
                Uza WiFi kwa vocha.<br>Pesa inaingia kwako moja kwa moja.
            </h1>
            <p class="mt-5 text-lg text-stone-600 max-w-xl">
                Mteja anachagua kifurushi, analipa kwa pesa ya simu, na anaunganishwa ndani ya sekunde. Hakuna kuuza vocha kwa mkono, hakuna kusubiri.
            </p>
            <div class="mt-8 flex flex-wrap gap-3">
                <a href="{{ route('signup') }}" class="skeuo-btn skeuo-btn-green !text-base !px-6 !py-3">Fungua akaunti bure</a>
                <a href="#jinsi" class="skeuo-btn skeuo-btn-steel !text-base !px-6 !py-3">Angalia inavyofanya kazi</a>
            </div>
            <p class="mt-4 text-sm text-stone-500">Siku {{ $plans->first()->trial_days ?? $fallbackTrial }} za majaribio bila malipo. Hakuna kadi inayohitajika.</p>
        </div>

        {{-- The product as the owner sees it: a live rack panel and the ticket the customer gets --}}
        <div class="relative" aria-hidden="true">
            <div class="skeuo-graphite rounded-3xl p-5 pb-28 sm:p-6 sm:pb-28 border border-black shadow-[0_30px_60px_-20px_rgba(40,25,5,.6)]">
                <div class="flex items-center justify-between">
                    <span class="skeuo-engraved">Mapato leo</span>
                    <span class="inline-flex items-center gap-2 text-xs text-stone-400"><span class="skeuo-led"></span> Router 3 zipo hewani</span>
                </div>
                <div class="skeuo-lcd mt-3 text-3xl sm:text-4xl py-3">TZS 184,500</div>
                <div class="grid grid-cols-3 gap-3 mt-4">
                    @foreach ([['Vocha', '212'], ['Wateja sasa', '47'], ['Malipo', '100%']] as [$label, $value])
                        <div class="skeuo-panel p-3">
                            <div class="skeuo-engraved">{{ $label }}</div>
                            <div class="mt-1 text-xl font-bold text-white">{{ $value }}</div>
                        </div>
                    @endforeach
                </div>
            </div>
            <div class="skeuo-ticket flex items-stretch absolute -bottom-6 left-4 sm:-left-8 w-72 rotate-[-4deg]">
                <div class="flex-1 p-4">
                    <div class="text-xs uppercase tracking-wider text-stone-500">Kifurushi</div>
                    <div class="font-bold text-stone-900">Saa 24 · TZS 1,000</div>
                    <div class="skeuo-stamp mt-2 text-center py-1.5 text-sm">K7M-29QX</div>
                </div>
                <div class="skeuo-ticket-stub w-[6.25rem] flex flex-col items-center justify-center text-emerald-700">
                    <x-icon name="check-circle" class="w-8 h-8" />
                    <span class="text-[11px] font-semibold mt-1">Umelipa</span>
                </div>
            </div>
        </div>
    </section>

    {{-- How it works --}}
    <section id="jinsi" class="max-w-6xl mx-auto px-5 py-16">
        <h2 class="text-3xl font-extrabold text-stone-900 [text-shadow:0_1px_0_#fff]">Hatua tatu, kisha inajiendesha</h2>
        <ol class="mt-8 grid md:grid-cols-3 gap-5">
            @foreach ([
                ['signal', 'Unganisha router', 'Ongeza router yako (MikroTik, TP-Link Omada, UniFi au OpenWrt). Tunakupa mipangilio ya RADIUS ya kubandika.'],
                ['ticket', 'Weka vifurushi', 'Saa 1, siku 1, wiki au GB: weka bei na kasi unavyotaka. Ukurasa wa malipo unaonyesha jina na nembo yako.'],
                ['bolt', 'Wateja wanalipa na kuingia', 'Mteja analipa kwa M-Pesa, Airtel Money, Mixx by Yas au HaloPesa. Vocha inajiunda na anaunganishwa papo hapo.'],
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
        <h2 class="text-3xl font-extrabold text-stone-900 [text-shadow:0_1px_0_#fff]">Kila kitu biashara ya WiFi inahitaji</h2>
        <div class="mt-8 grid sm:grid-cols-2 lg:grid-cols-3 gap-x-10 gap-y-8">
            @foreach ([
                ['currency', 'Pesa moja kwa moja kwako', 'Malipo yanaingia kwenye akaunti yako ya Selcom, ClickPesa au AzamPay. Sisi hatushiki pesa zako.'],
                ['globe', 'Anwani yako mwenyewe', $domain ? "Biashara yako inapata ukurasa wake: jina-lako.{$domain}" : 'Kila biashara ina ukurasa wake wa malipo wenye jina na nembo yake.'],
                ['chart', 'Mapato kwa wakati halisi', 'Mauzo ya leo, wateja walio hewani na ripoti ya kila siku kwa barua pepe.'],
                ['card', 'Vocha za kuchapisha', 'Chapisha vocha nyingi zenye QR code kwa mauzo ya kaunta.'],
                ['users', 'Wafanyakazi wako', 'Ongeza wahudumu wenye ruhusa ndogo kuliko zako.'],
                ['chat', 'SMS kwa mteja', 'Mteja anapokea namba ya vocha kwa SMS baada ya kulipa.'],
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
    <section id="bei" class="max-w-6xl mx-auto px-5 py-16">
        <h2 class="text-3xl font-extrabold text-stone-900 [text-shadow:0_1px_0_#fff]">Bei rahisi: unalipa kwa kila router</h2>
        <p class="mt-3 text-stone-600 max-w-2xl">Hakuna asilimia kwenye mauzo yako. Ada ya mwezi kwa kila site au router inayofanya kazi.</p>

        <div class="mt-8 grid md:grid-cols-2 lg:grid-cols-3 gap-5">
            @forelse ($plans as $plan)
                <div class="skeuo-console p-6 flex flex-col">
                    <h3 class="font-bold text-stone-900 text-lg">{{ $plan->name }}</h3>
                    <div class="mt-3"><span class="text-3xl font-extrabold text-stone-900">{{ $tzs($plan->price_per_site) }}</span> <span class="text-stone-500">/ router / mwezi</span></div>
                    <ul class="mt-5 space-y-2 text-stone-600 flex-1">
                        <li class="flex gap-2"><x-icon name="check-circle" class="w-5 h-5 text-emerald-600 shrink-0" /> {{ $plan->max_sites ? "Hadi router {$plan->max_sites}" : 'Router bila kikomo' }}</li>
                        <li class="flex gap-2"><x-icon name="check-circle" class="w-5 h-5 text-emerald-600 shrink-0" /> Siku {{ $plan->trial_days }} za majaribio bure</li>
                        <li class="flex gap-2"><x-icon name="check-circle" class="w-5 h-5 text-emerald-600 shrink-0" /> Vipengele vyote</li>
                    </ul>
                    <a href="{{ route('signup') }}" class="skeuo-btn mt-6">Anza bure</a>
                </div>
            @empty
                <div class="skeuo-console p-6">
                    <div><span class="text-3xl font-extrabold text-stone-900">{{ $tzs($fallbackPrice) }}</span> <span class="text-stone-500">/ router / mwezi</span></div>
                    <p class="mt-2 text-stone-600">Siku {{ $fallbackTrial }} za majaribio bure. Vipengele vyote.</p>
                    <a href="{{ route('signup') }}" class="skeuo-btn mt-6">Anza bure</a>
                </div>
            @endforelse
        </div>
    </section>

    {{-- Closing call --}}
    <section class="max-w-6xl mx-auto px-5 pb-20">
        <div class="skeuo-graphite rounded-3xl border border-black px-6 py-10 sm:px-12 flex flex-col md:flex-row md:items-center justify-between gap-6">
            <div>
                <h2 class="text-2xl sm:text-3xl font-extrabold text-white">Router yako inaweza kuanza kuuza leo.</h2>
                <p class="mt-2 text-stone-400">Fungua akaunti, unganisha router, weka kifurushi cha kwanza.</p>
            </div>
            <a href="{{ route('signup') }}" class="skeuo-btn skeuo-btn-green !text-base !px-6 !py-3 shrink-0">Fungua akaunti bure</a>
        </div>
    </section>
</main>

<footer class="max-w-6xl mx-auto px-5 py-8 border-t border-stone-300/70 flex flex-col sm:flex-row justify-between gap-3 text-sm text-stone-500">
    <span>&copy; {{ now()->year }} {{ config('app.name') }}</span>
    <span class="flex gap-5">
        <a href="{{ route('login') }}" class="hover:text-stone-800">Ingia</a>
        <a href="{{ route('signup') }}" class="hover:text-stone-800">Jisajili</a>
    </span>
</footer>

</body>
</html>
