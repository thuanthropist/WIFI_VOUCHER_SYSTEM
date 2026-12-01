<div class="max-w-3xl space-y-6" @if ($pendingInvoiceId) wire:poll.3s="checkInvoice" @endif>
    <x-admin.card title="Subscription">
        @if ($tenant->is_platform)
            <p class="text-sm text-slate-400">This is the platform owner's account: no subscription is charged.</p>
        @else
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 text-sm">
                <div>
                    <p class="text-slate-500 text-xs">Status</p>
                    <p class="font-semibold {{ $tenant->canSell() ? 'text-emerald-400' : 'text-rose-400' }}">
                        {{ $tenant->canSell() ? 'Active' : 'Suspended: portal is not selling' }}
                    </p>
                </div>
                <div>
                    <p class="text-slate-500 text-xs">Paid until</p>
                    <p class="font-semibold text-white">{{ $tenant->paid_until?->format('d M Y') ?? 'Not paid' }}</p>
                </div>
                <div>
                    <p class="text-slate-500 text-xs">Monthly fee</p>
                    <p class="font-semibold text-white">
                        {{ number_format($tenant->monthlyFee()) }} TZS
                        <span class="block text-xs font-normal text-slate-500">{{ $tenant->billableSites() }} active site(s) &times; {{ number_format(config('services.subscription.price_per_site')) }} TZS</span>
                    </p>
                </div>
            </div>

            <div class="mt-6 flex flex-wrap items-end gap-3">
                <div>
                    <x-admin.label value="Pay one month from this number" />
                    <x-admin.input wire:model="phone" placeholder="07XXXXXXXX" />
                    <x-admin.error :messages="$errors->get('phone')" />
                </div>
                <x-admin.button-primary wire:click="pay" wire:loading.attr="disabled">Pay {{ number_format($tenant->monthlyFee()) }} TZS</x-admin.button-primary>
            </div>

            @if ($message)
                <p class="mt-3 text-sm text-sky-400">{{ $message }}</p>
            @endif
            <p class="mt-2 text-[11px] text-slate-500">After paid-until passes you have {{ \App\Models\Tenant::GRACE_DAYS }} days' grace; then the portal stops selling until you pay. Vouchers already sold keep working.</p>
        @endif
    </x-admin.card>

    @if ($invoices->isNotEmpty())
        <x-admin.card title="Payment history">
            <table class="w-full text-sm">
                <thead class="text-slate-500 text-xs uppercase"><tr><th class="text-left pb-2">Date</th><th class="text-left pb-2">Sites</th><th class="text-right pb-2">Amount</th><th class="text-right pb-2">Status</th></tr></thead>
                <tbody class="divide-y divide-slate-800">
                    @foreach ($invoices as $invoice)
                        <tr>
                            <td class="py-2 text-slate-300">{{ $invoice->created_at->format('d M Y') }}</td>
                            <td class="py-2 text-slate-300">{{ $invoice->sites_count }}</td>
                            <td class="py-2 text-right text-slate-200">{{ number_format($invoice->amount) }} {{ $invoice->currency }}</td>
                            <td class="py-2 text-right capitalize {{ $invoice->status === 'confirmed' ? 'text-emerald-400' : 'text-slate-400' }}">{{ $invoice->status }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </x-admin.card>
    @endif
</div>
