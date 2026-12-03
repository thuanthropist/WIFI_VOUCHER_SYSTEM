<div class="skeuo-paper min-h-screen flex flex-col">
    {{-- Hero: a glossy enamel band in the site's colour --}}
    <div class="relative px-6 pt-14 pb-24 text-center text-white"
        style="background: linear-gradient(180deg, rgba(255,255,255,.28) 0%, rgba(255,255,255,.06) 48%, rgba(0,0,0,.08) 52%, rgba(0,0,0,.18) 100%), {{ $this->site?->brand_color ?? '#1b7fdc' }}; box-shadow: inset 0 -1px 0 rgba(0,0,0,.3), 0 6px 14px -6px rgba(0,0,0,.35); text-shadow: 0 -1px 0 rgba(0,0,0,.35);">
        <button wire:click="switchLang" type="button" class="skeuo-btn skeuo-btn-steel absolute top-3 right-3 !px-3 !py-1 !text-xs !rounded-full">
            {{ $lang === 'sw' ? 'English' : 'Kiswahili' }}
        </button>
        @if ($this->site?->logo_path)
            <img src="{{ Storage::url($this->site->logo_path) }}" alt="{{ $this->site->name }}" class="w-16 h-16 rounded-2xl object-contain bg-white mx-auto mb-4 border border-black/20 shadow-[inset_0_1px_0_#fff,0_3px_8px_rgba(0,0,0,.35)]">
        @else
            <div class="w-16 h-16 rounded-2xl flex items-center justify-center mx-auto mb-4 border border-black/25 bg-gradient-to-b from-white/40 to-white/10 shadow-[inset_0_1px_0_rgba(255,255,255,.6),0_3px_8px_rgba(0,0,0,.3)]">
                <x-icon name="wifi" class="w-8 h-8" />
            </div>
        @endif
        <h1 class="text-2xl font-bold tracking-tight">{{ $this->tenant?->name ?? config('app.name') }}</h1>
        <p class="text-white/85 text-sm mt-1.5 max-w-xs mx-auto">
            @if ($this->site)
                {{ __('Connecting at') }} <span class="font-semibold text-white">{{ $this->site->name }}</span>
                @if ($this->site->welcome_message)
                    <span class="block mt-1">{{ $this->site->welcome_message }}</span>
                @endif
            @else
                {{ __('Fast, secure WiFi — pay and connect in seconds.') }}
            @endif
        </p>
    </div>

    {{-- Card --}}
    <div class="relative z-10 flex-1 px-4 -mt-12 pb-10">
        <div class="max-w-md mx-auto">
            <div class="skeuo-console overflow-hidden">
                {{-- Tabs --}}
                <div class="skeuo-switch flex mx-5 mt-5">
                    <button wire:click="switchTab('buy')" type="button"
                        class="flex-1 flex items-center justify-center gap-1.5 py-2.5 text-sm font-semibold transition {{ $activeTab === 'buy' ? 'skeuo-switch-on' : 'text-stone-500 hover:text-stone-700' }}">
                        <x-icon name="card" class="w-4 h-4" />
                        {{ __('Buy Voucher') }}
                    </button>
                    <button wire:click="switchTab('redeem')" type="button"
                        class="flex-1 flex items-center justify-center gap-1.5 py-2.5 text-sm font-semibold transition {{ $activeTab === 'redeem' ? 'skeuo-switch-on' : 'text-stone-500 hover:text-stone-700' }}">
                        <x-icon name="ticket-check" class="w-4 h-4" />
                        {{ __('I Have a Code') }}
                    </button>
                </div>

                <div class="p-6">
                    @if ($deviceBlocked)
                        <div class="text-center py-10">
                            <x-icon name="shield" class="w-10 h-10 mx-auto text-rose-500" />
                            <p class="mt-3 font-semibold text-stone-800">{{ __('This device is blocked on this WiFi.') }}</p>
                            <p class="mt-1 text-sm text-stone-500">{{ __('Please contact the owner if you think this is a mistake.') }}</p>
                        </div>
                    @elseif ($activeTab === 'buy')
                        {{-- ============ STEP: select-plan ============ --}}
                        @if ($step === 'select-plan' && $this->tenant && ! $this->tenant->canSell())
                            <p class="text-center text-sm text-slate-500 py-10">{{ __('This WiFi service is temporarily unavailable. Please contact the owner.') }}</p>
                        @elseif ($step === 'select-plan')
                            <p class="text-xs font-semibold text-slate-400 uppercase tracking-wide mb-3">{{ __('Choose a plan') }}</p>
                            <div class="space-y-2.5">
                                @php $bestId = $this->bestValuePlanId; @endphp
                                @forelse ($this->plans as $plan)
                                    <button wire:click="selectPlan({{ $plan->id }})" type="button"
                                        class="skeuo-ticket w-full flex items-center gap-3 text-left p-4 group">
                                        @if ($plan->id === $bestId)
                                            <span class="absolute -top-2.5 left-4 z-10 -rotate-3 skeuo-btn skeuo-btn-brass !px-2 !py-0.5 !text-[10px] !rounded-md pointer-events-none">{{ __('BEST VALUE') }}</span>
                                        @endif
                                        <span class="flex-shrink-0 w-11 h-11 rounded-full flex items-center justify-center text-sky-700 border border-[#c9bfae] bg-gradient-to-b from-white to-[#e9e1d3] shadow-[inset_0_1px_0_#fff,0_2px_4px_rgba(90,70,40,.25)]">
                                            <x-icon name="clock" class="w-5 h-5" />
                                        </span>
                                        <span class="flex-1 min-w-0">
                                            <span class="block font-semibold text-slate-900">{{ $plan->name }}</span>
                                            <span class="flex flex-wrap items-center gap-x-2 text-xs text-slate-500 mt-0.5 [&>span]:whitespace-nowrap">
                                                <span>{{ __(':minutes min', ['minutes' => $plan->duration_minutes]) }}</span>
                                                @if ($plan->dataLabel())
                                                    <span class="font-semibold text-sky-600">{{ $plan->dataLabel() }}</span>
                                                @endif
                                                @if ($plan->speed_limit_mbps)
                                                    <span class="inline-flex items-center gap-0.5"><x-icon name="bolt" class="w-3 h-3" /> {{ $plan->speed_limit_mbps }} Mbps</span>
                                                @endif
                                            </span>
                                        </span>
                                        <span class="skeuo-ticket-stub text-right flex-shrink-0 w-[5.25rem] pl-3">
                                            <span class="block font-bold text-lg text-[#1e3a5f] font-mono">{{ number_format($plan->price, 0) }}</span>
                                            <span class="block text-[11px] text-slate-400">{{ $plan->currency }}</span>
                                        </span>
                                    </button>
                                @empty
                                    <p class="text-center text-sm text-slate-500 py-10">{{ $tenantId ? __('No plans are available right now. Please check back shortly.') : __('Connect to the WiFi network first; this page opens by itself.') }}</p>
                                @endforelse
                            </div>
                        @endif

                        {{-- ============ STEP: phone ============ --}}
                        @if ($step === 'phone' && $this->selectedPlan)
                            <button wire:click="backToPlans" type="button" class="flex items-center gap-1 text-xs font-medium text-slate-400 hover:text-slate-600 mb-4">
                                <x-icon name="arrow-left" class="w-3.5 h-3.5" /> {{ __('Back') }}
                            </button>

                            <div class="skeuo-ticket p-4 flex items-center justify-between mb-5 pointer-events-none">
                                <div>
                                    <p class="font-semibold text-slate-900">{{ $this->selectedPlan->name }}</p>
                                    <p class="text-xs text-slate-500">{{ __(':minutes min access', ['minutes' => $this->selectedPlan->duration_minutes]) }}</p>
                                </div>
                                <p class="font-bold text-sky-600">{{ number_format($this->selectedPlan->price, 0) }} {{ $this->selectedPlan->currency }}</p>
                            </div>

                            @if ($errorMessage)
                                <div class="bg-rose-50 border border-rose-100 text-rose-600 text-sm rounded-lg px-3 py-2 mb-4">{{ __($errorMessage) }}</div>
                            @endif

                            <label class="block text-sm font-medium text-slate-700 mb-1.5">{{ __('Mobile money number') }}</label>
                            <div class="relative">
                                <x-icon name="phone" class="w-4 h-4 absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400" />
                                <input type="tel" wire:model="phoneNumber" inputmode="numeric" placeholder="07XXXXXXXX"
                                    class="skeuo-field w-full pl-10 pr-3 py-3 text-base">
                            </div>
                            @error('phoneNumber') <p class="text-rose-500 text-xs mt-1.5">{{ $message }}</p> @enderror

                            <button wire:click="submitPhone" wire:loading.attr="disabled" wire:target="submitPhone" type="button"
                                class="skeuo-btn skeuo-btn-green w-full mt-5 !py-3.5 !text-base !rounded-xl">
                                <span wire:loading.remove wire:target="submitPhone">{{ __('Pay & Connect') }}</span>
                                <span wire:loading wire:target="submitPhone">{{ __('Sending prompt…') }}</span>
                            </button>
                            <p class="text-center text-[11px] text-slate-400 mt-3">{{ __("You'll receive a USSD prompt on your phone to confirm payment.") }}</p>
                        @endif

                        {{-- ============ STEP: processing ============ --}}
                        @if ($step === 'processing')
                            <div wire:poll.2s="pollStatus" class="text-center py-6">
                                <div class="w-14 h-14 rounded-full border-4 border-sky-100 border-t-sky-500 animate-spin mx-auto mb-5"></div>
                                <p class="font-semibold text-slate-900">{{ __('Check your phone') }}</p>
                                <p class="text-sm text-slate-500 mt-1">{{ __('Approve the mobile money prompt to complete payment.') }}</p>
                                <p class="text-xs text-slate-400 mt-4 animate-pulse">{{ __('Waiting for confirmation…') }}</p>
                            </div>
                        @endif

                        {{-- ============ STEP: connecting (auto-login, no code shown) ============ --}}
                        @if ($step === 'connecting')
                            <div class="text-center py-6"
                                x-data
                                x-init="
                                    @if ($this->siteLoginUrl)
                                        $refs.autoLoginForm.submit();
                                    @endif
                                    setTimeout(() => $wire.confirmConnected(), {{ $this->siteLoginUrl ? 1800 : 900 }});
                                ">
                                <div class="w-14 h-14 rounded-full border-4 border-sky-100 border-t-sky-500 animate-spin mx-auto mb-5"></div>
                                <p class="font-semibold text-slate-900">{{ __('Connecting you to WiFi…') }}</p>
                                <p class="text-sm text-slate-500 mt-1">{{ __('Payment confirmed. Setting up your access automatically.') }}</p>

                                @if ($this->siteLoginUrl)
                                    <iframe name="autoLoginFrame" class="hidden" aria-hidden="true"></iframe>
                                    <form x-ref="autoLoginForm" method="POST" target="autoLoginFrame" action="{{ $this->siteLoginUrl }}" class="hidden">
                                        @if ($this->isOmada)
                                            {{-- Omada External Web Portal with RADIUS: POST /portal/radius/browserauth (TP-Link doc 13025).
                                                 authType 2 = External RADIUS; apMac and gatewayMac must not both be sent (wired clients have no apMac). --}}
                                            @foreach ([
                                                'clientMac' => $omadaClientMac, 'clientIp' => $omadaClientIp,
                                                'apMac' => $omadaApMac, 'gatewayMac' => $omadaApMac ? null : $omadaGatewayMac,
                                                'ssidName' => $omadaSsidName, 'vid' => $omadaVid, 'radioId' => $omadaRadioId,
                                                'authType' => $this->site->omada_auth_type ?: '2', 'originUrl' => $omadaOriginUrl,
                                            ] as $field => $value)
                                                @if (filled($value))<input type="text" name="{{ $field }}" value="{{ $value }}">@endif
                                            @endforeach
                                        @endif
                                        <input type="text" name="username" value="{{ $voucherCode }}">
                                        <input type="password" name="password" value="{{ $voucherCode }}">
                                    </form>
                                @endif
                            </div>
                        @endif

                        {{-- ============ STEP: connected (thank you) ============ --}}
                        @if ($step === 'connected')
                            <div class="text-center py-2" x-data="{ copied: false }">
                                <div class="w-16 h-16 rounded-full bg-emerald-100 flex items-center justify-center mx-auto mb-4">
                                    <x-icon name="check-circle" class="w-8 h-8 text-emerald-600" />
                                </div>
                                <p class="font-bold text-xl text-slate-900">{{ __("You're connected!") }}</p>
                                <p class="text-sm text-slate-500 mt-1.5">
                                    {{ __('Thank you for choosing :app — enjoy your :plan access.', ['app' => $this->tenant?->name ?? config('app.name'), 'plan' => $voucherPlanName]) }}
                                </p>
                                <p class="text-sm text-sky-600 font-medium mt-1">Asante kwa kutumia huduma yetu! &#127881;</p>

                                <div class="skeuo-field px-4 py-3 mt-5 text-left">
                                    <p class="text-xs text-slate-500">{{ __('Plan') }}</p>
                                    <p class="text-sm font-semibold text-slate-900">{{ $voucherPlanName }}</p>
                                </div>

                                @if ($voucherMinutes)
                                    {{-- Live countdown of the plan's connected time; wire:ignore so Livewire re-renders don't reset it. --}}
                                    <div wire:ignore class="mt-4" x-data="{ left: {{ $voucherMinutes * 60 }}, t: null }"
                                        x-init="t = setInterval(() => { if (left > 0) left-- }, 1000)">
                                        <p class="text-xs text-slate-500">{{ __('Time left') }}</p>
                                        <p x-show="left > 0" class="skeuo-lcd inline-block mt-1 text-3xl font-bold"
                                            x-text="[Math.floor(left / 3600), Math.floor(left % 3600 / 60), left % 60].map((n, i) => i ? String(n).padStart(2, '0') : n).join(':')"></p>
                                        <p x-show="left <= 0" x-cloak class="text-sm text-rose-600 font-medium">{{ __('Your time is up. Buy another voucher to keep browsing.') }}</p>
                                    </div>
                                @endif

                                <button wire:click="toggleCodeFallback" type="button" class="block mx-auto text-xs text-slate-400 hover:text-slate-600 underline mt-4">
                                    {{ __('Trouble connecting? Show my access code') }}
                                </button>

                                @if ($showCodeFallback)
                                    <div class="relative mt-3">
                                        <div class="skeuo-stamp py-3 text-xl">
                                            {{ $voucherCode }}
                                        </div>
                                        <button type="button"
                                            @click="navigator.clipboard.writeText('{{ $voucherCode }}'); copied = true; setTimeout(() => copied = false, 2000)"
                                            class="absolute top-2 right-2 text-xs font-medium bg-white border border-slate-200 rounded-lg px-2 py-1 text-slate-500 hover:text-sky-600 hover:border-sky-300">
                                            <span x-show="!copied">{{ __('Copy') }}</span>
                                            <span x-show="copied" x-cloak class="text-emerald-600">{{ __('Copied!') }}</span>
                                        </button>
                                    </div>
                                    <p class="text-[11px] text-slate-400 mt-2">{{ __('Enter this as both username and password on the WiFi login page.') }}</p>
                                @endif

                                <button wire:click="startOver" type="button" class="block mx-auto text-sky-600 hover:text-sky-700 text-sm font-semibold mt-6">
                                    {{ __('Buy another voucher') }}
                                </button>
                            </div>
                        @endif

                        {{-- ============ STEP: failed ============ --}}
                        @if ($step === 'failed')
                            <div class="text-center py-4">
                                <div class="w-14 h-14 rounded-full bg-rose-100 flex items-center justify-center mx-auto mb-4">
                                    <x-icon name="x-mark" class="w-7 h-7 text-rose-600" />
                                </div>
                                <p class="font-bold text-lg text-slate-900">{{ __('Payment failed') }}</p>
                                <p class="text-sm text-slate-500 mt-1 mb-5">{{ __("The payment wasn't completed. No charge was made.") }}</p>
                                <button wire:click="startOver" type="button" class="skeuo-btn !px-6 !py-3 !rounded-xl">
                                    {{ __('Try again') }}
                                </button>
                            </div>
                        @endif
                    @else
                        {{-- ============ TAB: redeem / "I have a code" ============ --}}
                        @if (! $redeemResult)
                            <p class="text-sm text-slate-500 mb-4">{{ __('Already paid at the counter or bought a voucher earlier? Enter the code staff gave you to check its status.') }}</p>

                            <label class="block text-sm font-medium text-slate-700 mb-1.5">{{ __('Voucher code') }}</label>
                            <div class="relative">
                                <x-icon name="key" class="w-4 h-4 absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400" />
                                <input type="text" wire:model="redeemCode" wire:keydown.enter="lookupVoucher" placeholder="e.g. ZKYJPSU5"
                                    class="skeuo-field w-full pl-10 pr-3 py-3 text-base uppercase tracking-widest font-mono">
                            </div>
                            @error('redeemCode') <p class="text-rose-500 text-xs mt-1.5">{{ $message }}</p> @enderror

                            <button wire:click="lookupVoucher" wire:loading.attr="disabled" wire:target="lookupVoucher" type="button"
                                class="skeuo-btn w-full mt-5 !py-3.5 !text-base !rounded-xl">
                                {{ __('Check code') }}
                            </button>
                        @else
                            <div x-data="{ copied: false }">
                                @if (! $redeemResult['found'])
                                    <div class="text-center py-4">
                                        <div class="w-14 h-14 rounded-full bg-amber-100 flex items-center justify-center mx-auto mb-4">
                                            <x-icon name="x-mark" class="w-7 h-7 text-amber-600" />
                                        </div>
                                        <p class="font-bold text-lg text-slate-900">{{ __('Code not found') }}</p>
                                        <p class="text-sm text-slate-500 mt-1 mb-5">{{ __($redeemResult['message']) }}</p>
                                    </div>
                                @else
                                    @php
                                        $statusStyles = match(true) {
                                            $redeemResult['is_expired'] => ['bg' => 'bg-slate-100', 'text' => 'text-slate-500', 'icon' => 'x-mark', 'label' => __('Expired')],
                                            $redeemResult['status'] === 'active' => ['bg' => 'bg-emerald-100', 'text' => 'text-emerald-600', 'icon' => 'check-circle', 'label' => __('Connected')],
                                            default => ['bg' => 'bg-sky-100', 'text' => 'text-sky-600', 'icon' => 'wifi', 'label' => __('Ready to use')],
                                        };
                                    @endphp
                                    <div class="text-center py-2">
                                        <div class="w-14 h-14 rounded-full {{ $statusStyles['bg'] }} flex items-center justify-center mx-auto mb-4">
                                            <x-icon :name="$statusStyles['icon']" class="w-7 h-7 {{ $statusStyles['text'] }}" />
                                        </div>
                                        <p class="font-bold text-lg text-slate-900">{{ $statusStyles['label'] }}</p>
                                        <p class="text-sm text-slate-500 mt-1 mb-5">{{ __(':plan plan', ['plan' => $redeemResult['plan_name']]) }}</p>

                                        <div class="relative">
                                            <div class="skeuo-stamp py-4 text-2xl">
                                                {{ $redeemResult['code'] }}
                                            </div>
                                            <button type="button"
                                                @click="navigator.clipboard.writeText('{{ $redeemResult['code'] }}'); copied = true; setTimeout(() => copied = false, 2000)"
                                                class="absolute top-2 right-2 text-xs font-medium bg-white border border-slate-200 rounded-lg px-2 py-1 text-slate-500 hover:text-sky-600 hover:border-sky-300">
                                                <span x-show="!copied">{{ __('Copy') }}</span>
                                                <span x-show="copied" x-cloak class="text-emerald-600">{{ __('Copied!') }}</span>
                                            </button>
                                        </div>

                                        @if (! $redeemResult['is_expired'])
                                            <p class="text-xs text-slate-400 mt-3">
                                                @if ($redeemResult['status'] === 'unused')
                                                    {{ __('Enter this code as both username and password on the WiFi login page. Expires :time.', ['time' => $redeemResult['expires_at']]) }}
                                                @else
                                                    {{ __('Expires :time.', ['time' => $redeemResult['expires_at']]) }}
                                                @endif
                                            </p>
                                        @else
                                            <p class="text-xs text-slate-400 mt-3">{{ __('This code can no longer be used — buy a new voucher to get connected.') }}</p>
                                        @endif
                                    </div>
                                @endif

                                <button wire:click="resetRedeem" type="button" class="w-full text-sky-600 hover:text-sky-700 text-sm font-semibold mt-2 py-2">
                                    {{ __('Check another code') }}
                                </button>
                            </div>
                        @endif
                    @endif
                </div>
            </div>

            {{-- Trust badges --}}
            <div class="flex items-center justify-center gap-2 mt-6">
                <span class="text-[11px] font-medium bg-white/70 text-slate-500 px-2.5 py-1 rounded-full ring-1 ring-slate-900/5">M-Pesa</span>
                <span class="text-[11px] font-medium bg-white/70 text-slate-500 px-2.5 py-1 rounded-full ring-1 ring-slate-900/5">Airtel Money</span>
                <span class="text-[11px] font-medium bg-white/70 text-slate-500 px-2.5 py-1 rounded-full ring-1 ring-slate-900/5">Tigo Pesa</span>
            </div>

            @if ($supportPhone || $supportEmail)
                <p class="text-center text-xs text-slate-400 mt-4">
                    {{ __('Need help?') }} {{ $supportPhone }}{{ $supportPhone && $supportEmail ? ' · ' : '' }}{{ $supportEmail }}
                </p>
            @endif
        </div>
    </div>
</div>
