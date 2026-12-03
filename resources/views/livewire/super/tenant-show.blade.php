<div class="space-y-6 max-w-5xl">
    @if (session('status'))
        <div class="bg-emerald-500/10 border border-emerald-500/30 text-emerald-300 text-sm rounded-lg px-4 py-3">{{ session('status') }}</div>
    @endif

    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        @foreach ($stats as $label => $value)
            <div class="skeuo-panel p-5">
                <p class="skeuo-engraved">{{ $label }}</p>
                <p class="skeuo-lcd inline-block text-2xl font-bold mt-3">{{ $value }}</p>
            </div>
        @endforeach
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <x-admin.card title="Business details" class="lg:col-span-2">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <x-admin.label value="Business name" />
                    <x-admin.input wire:model="name" />
                    <x-admin.error :messages="$errors->get('name')" />
                </div>
                <div>
                    <x-admin.label value="Address name (slug)" />
                    <x-admin.input wire:model="slug" class="font-mono" />
                    <x-admin.error :messages="$errors->get('slug')" />
                    <p class="text-[11px] text-stone-500 mt-1">Portal: <span class="text-amber-300">{{ $portalUrl }}</span>. Changing it changes the address routers must use.</p>
                </div>
                <div>
                    <x-admin.label value="Phone" />
                    <x-admin.input wire:model="phone" placeholder="07XXXXXXXX" />
                    <x-admin.error :messages="$errors->get('phone')" />
                </div>
                <div>
                    <x-admin.label value="Subscription plan" />
                    <x-admin.select wire:model="planId" :disabled="$tenant->is_platform">
                        <option value="">None</option>
                        @foreach ($plans as $plan)
                            <option value="{{ $plan->id }}">{{ $plan->name }} — {{ number_format($plan->price_per_site) }} TZS/site</option>
                        @endforeach
                    </x-admin.select>
                </div>
                <div>
                    <x-admin.label value="Paid until" />
                    <x-admin.input wire:model="paidUntil" type="date" :disabled="$tenant->is_platform" />
                    <x-admin.error :messages="$errors->get('paidUntil')" />
                </div>
                <div>
                    <x-admin.label value="Status" />
                    <x-admin.select wire:model="status" :disabled="$tenant->is_platform">
                        <option value="active">Active</option>
                        <option value="suspended">Suspended</option>
                    </x-admin.select>
                </div>
            </div>
            <div class="mt-5 flex justify-end">
                <x-admin.button-primary wire:click="save" class="skeuo-btn-brass">Save business</x-admin.button-primary>
            </div>
        </x-admin.card>

        <x-admin.card title="Subscription">
            <p class="text-sm text-stone-300">
                {{ $tenant->is_platform ? 'Platform business: never billed.' : ($tenant->canSell() ? 'Selling' : 'Not selling (unpaid or suspended)') }}
            </p>
            <p class="text-xs text-stone-500 mt-1">Gateway: {{ $tenant->is_platform ? 'platform .env' : ($tenant->gateway ?? 'not set up') }}</p>
            <ul class="mt-4 space-y-2 text-sm">
                @forelse ($invoices as $invoice)
                    <li class="flex justify-between"><span class="text-stone-400">#{{ $invoice->id }} · {{ $invoice->created_at->format('d M Y') }}</span><span class="capitalize {{ $invoice->status === 'paid' ? 'text-emerald-400' : 'text-amber-300' }}">{{ number_format($invoice->amount) }} · {{ $invoice->status }}</span></li>
                @empty
                    <li class="text-stone-500">No invoices yet.</li>
                @endforelse
            </ul>
            <a href="{{ route('super.invoices', ['status' => '']) }}" class="inline-block mt-3 text-xs text-amber-400 hover:text-amber-300">All invoices</a>
        </x-admin.card>
    </div>

    @unless ($tenant->is_platform)
        <div class="skeuo-panel p-6 !border-rose-900/60">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h3 class="skeuo-engraved !text-rose-300">Delete this business</h3>
                    <p class="text-xs text-stone-500 mt-1">Removes its sites, plans, vouchers, payments, staff, invoices and router logins for good. This cannot be undone. Export vouchers first if you need records.</p>
                </div>
                <x-admin.button-danger wire:click="$set('showDelete', true)">Delete business</x-admin.button-danger>
            </div>
        </div>

        <x-admin.modal :show="$showDelete" title="Delete {{ $tenant->name }}?" close="$set('showDelete', false)">
            <p class="text-sm text-stone-300 mb-4">Everything this business owns is deleted permanently, and its customers' WiFi codes stop working. Type <code class="text-amber-300">{{ $tenant->slug }}</code> to confirm.</p>
            <x-admin.input wire:model="confirmSlug" class="font-mono" autocomplete="off" />
            <x-admin.error :messages="$errors->get('confirmSlug')" />
            <x-slot:footer>
                <x-admin.button-secondary wire:click="$set('showDelete', false)">Cancel</x-admin.button-secondary>
                <x-admin.button-danger wire:click="delete">Delete for good</x-admin.button-danger>
            </x-slot:footer>
        </x-admin.modal>
    @endunless
</div>
