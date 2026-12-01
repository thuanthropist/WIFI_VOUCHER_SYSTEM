<div class="max-w-3xl space-y-6" @if ($pendingInvoiceId) wire:poll.3s="checkInvoice" @endif>
    <x-admin.card title="Subscription">
        <div class="grid grid-cols-1 sm:grid-cols-4 gap-4 text-sm">
            <div>
                <p class="text-slate-500 text-xs">Plan</p>
                <p class="font-semibold text-white">{{ $tenant->plan?->name ?? 'Standard' }}</p>
                <p class="text-xs text-slate-500">{{ number_format($tenant->pricePerSite()) }} TZS / site / month</p>
            </div>
            <div>
                <p class="text-slate-500 text-xs">Sites</p>
                <p class="font-semibold text-white">{{ $sitesUsed }}{{ $tenant->plan?->max_sites ? ' of '.$tenant->plan->max_sites : '' }}</p>
                <p class="text-xs text-slate-500">{{ $tenant->plan?->max_sites ? 'plan limit' : 'unlimited' }}</p>
            </div>
            <div>
                <p class="text-slate-500 text-xs">Status</p>
                <p class="font-semibold {{ $tenant->canSell() ? 'text-emerald-400' : 'text-rose-400' }}">{{ $tenant->canSell() ? 'Active' : 'Suspended: portal is not selling' }}</p>
            </div>
            <div>
                <p class="text-slate-500 text-xs">Paid until</p>
                <p class="font-semibold text-white">{{ $tenant->paid_until?->format('d M Y') ?? 'Not paid' }}</p>
            </div>
        </div>
        <p class="mt-4 text-[11px] text-slate-500">After paid-until passes you have {{ \App\Models\Tenant::GRACE_DAYS }} days' grace; then the portal stops selling until you pay. Vouchers already sold keep working.</p>
    </x-admin.card>

    <x-admin.card title="{{ $open ? 'Invoice #'.$open->id.' to pay' : 'Pay next month' }}">
        <p class="text-2xl font-bold text-white">{{ number_format($open?->amount ?? $tenant->monthlyFee()) }} TZS</p>
        <p class="text-xs text-slate-500">
            {{ $open?->sites_count ?? $tenant->billableSites() }} site(s) &times; {{ number_format($tenant->pricePerSite()) }} TZS
            @if ($open?->due_at) · due {{ $open->due_at->format('d M Y') }} @endif
            @if ($open?->note) · {{ $open->note }} @endif
        </p>

        <div class="mt-4 flex flex-wrap items-end gap-3">
            <div>
                <x-admin.label value="Mobile money number" />
                <x-admin.input wire:model="phone" placeholder="07XXXXXXXX" />
                <x-admin.error :messages="$errors->get('phone')" />
            </div>
            <x-admin.button-primary wire:click="pay" wire:loading.attr="disabled">Pay now</x-admin.button-primary>
        </div>
        @if ($message)
            <p class="mt-3 text-sm text-sky-400">{{ $message }}</p>
        @endif
    </x-admin.card>

    @if ($invoices->isNotEmpty())
        <x-admin.card title="Invoice history">
            <table class="w-full text-sm">
                <thead class="text-slate-500 text-xs uppercase"><tr><th class="text-left pb-2">#</th><th class="text-left pb-2">Date</th><th class="text-left pb-2">Sites</th><th class="text-right pb-2">Amount</th><th class="text-right pb-2">Status</th></tr></thead>
                <tbody class="divide-y divide-slate-800">
                    @foreach ($invoices as $invoice)
                        <tr>
                            <td class="py-2 text-slate-500">{{ $invoice->id }}</td>
                            <td class="py-2 text-slate-300">{{ ($invoice->paid_at ?? $invoice->created_at)->format('d M Y') }}</td>
                            <td class="py-2 text-slate-300">{{ $invoice->sites_count }}</td>
                            <td class="py-2 text-right text-slate-200">{{ number_format($invoice->amount) }} {{ $invoice->currency }}</td>
                            <td class="py-2 text-right capitalize {{ $invoice->status === 'paid' ? 'text-emerald-400' : 'text-slate-500' }}">
                                {{ $invoice->status }}{{ $invoice->paid_via === 'manual' ? ' (by hand)' : '' }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </x-admin.card>
    @endif
</div>
