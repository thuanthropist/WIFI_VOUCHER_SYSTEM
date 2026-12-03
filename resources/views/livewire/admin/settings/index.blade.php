<div x-data="{ toast: false }" @settings-saved.window="toast = true; setTimeout(() => toast = false, 3000)" class="max-w-3xl">
    <div x-show="toast" x-transition x-cloak class="mb-4 bg-emerald-500/10 border border-emerald-500/30 text-emerald-400 text-sm rounded-lg px-4 py-3">
        Settings saved.
    </div>

    <x-admin.card title="Branding">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div class="md:col-span-2">
                <x-admin.label value="Business name" />
                <x-admin.input wire:model="app_name" />
                <x-admin.error :messages="$errors->get('app_name')" />
                <p class="text-[11px] text-slate-500 mt-1">Shown on your WiFi portal, the admin sidebar and printed vouchers.</p>
            </div>
            <div>
                <x-admin.label value="Support phone" />
                <x-admin.input wire:model="support_phone" placeholder="+255 7XX XXX XXX" />
                <x-admin.error :messages="$errors->get('support_phone')" />
            </div>
            <div>
                <x-admin.label value="Support email" />
                <x-admin.input wire:model="support_email" type="email" />
                <x-admin.error :messages="$errors->get('support_email')" />
            </div>
            <div>
                <x-admin.label value="Portal language (default)" />
                <x-admin.select wire:model="portal_locale">
                    <option value="sw">Kiswahili</option>
                    <option value="en">English</option>
                </x-admin.select>
                <p class="text-[11px] text-slate-500 mt-1">Customers can still switch language on the portal.</p>
            </div>
        </div>
    </x-admin.card>

    <x-admin.card title="Billing" class="mt-6">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <x-admin.label value="Currency" />
                <x-admin.input wire:model="currency" maxlength="3" />
                <x-admin.error :messages="$errors->get('currency')" />
            </div>
            <div>
                <x-admin.label value="Default site" />
                <x-admin.select wire:model="default_site_id">
                    <option value="">None</option>
                    @foreach ($sites as $site)
                        <option value="{{ $site->id }}">{{ $site->name }}</option>
                    @endforeach
                </x-admin.select>
            </div>
            <div class="md:col-span-2">
                <x-admin.label value="Voucher redeem window multiplier" />
                <x-admin.input wire:model="voucher_redeem_multiplier" type="number" min="1" max="10" />
                <x-admin.error :messages="$errors->get('voucher_redeem_multiplier')" />
                <p class="text-[11px] text-slate-500 mt-1">A voucher must be redeemed within (plan duration &times; this number) minutes, minimum 60. E.g. a 60-minute plan with multiplier 3 gives customers 3 hours to connect before the code expires unused.</p>
            </div>
        </div>
    </x-admin.card>

    @unless ($tenant->is_platform)
        <x-admin.card title="Mobile money (your own account)" class="mt-6">
            <p class="text-xs text-slate-500 mb-4">Customers pay straight into your gateway account; the platform never holds your money. Saved secrets are hidden: leave a field empty to keep it.</p>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="md:col-span-2">
                    <x-admin.label value="Gateway" />
                    <x-admin.select wire:model.live="gateway">
                        <option value="">Not set up (portal cannot sell)</option>
                        <option value="selcom">Selcom</option>
                        <option value="clickpesa">ClickPesa</option>
                        <option value="azampay">AzamPay</option>
                    </x-admin.select>
                    <x-admin.error :messages="$errors->get('gateway')" />
                </div>
                @if ($gateway && isset($gatewayFields[$gateway]))
                    @foreach ($gatewayFields[$gateway] as $key => $label)
                        <div>
                            <x-admin.label :value="$label" />
                            <x-admin.input wire:model="gatewayConfig.{{ $key }}" type="password" autocomplete="off"
                                placeholder="{{ $gateway === $tenant->gateway && in_array($key, $gatewaySaved) ? 'Saved — leave empty to keep' : '' }}" />
                        </div>
                    @endforeach
                    <div class="md:col-span-2">
                        <x-admin.label value="Callback URL to give your gateway" />
                        <code class="block text-xs text-sky-300 bg-slate-800 rounded px-3 py-2">{{ route('api.payments.callback', ['gateway' => $gateway]) }}</code>
                    </div>
                @endif
            </div>
        </x-admin.card>
    @endunless

    <div class="mt-6">
        <x-admin.button-primary wire:click="save">Save settings</x-admin.button-primary>
    </div>
</div>
