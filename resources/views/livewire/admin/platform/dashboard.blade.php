<div class="space-y-6">
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        @foreach ([
            ['WiFi businesses', $ownersCount, $newThisMonth.' new this month', 'building', 'text-white'],
            ['Selling now', $sellingCount, ($ownersCount - $sellingCount).' unpaid or suspended', 'signal', 'text-emerald-400'],
            ['Subscription income this month', number_format($subscriptionIncome), 'TZS · expected '.number_format($expectedMonthly).'/month', 'currency', 'text-amber-400'],
            ['Customer sales (all businesses)', number_format($customerSales), 'TZS this month, paid to owners', 'chart', 'text-white'],
        ] as [$label, $value, $hint, $icon, $color])
            <div class="bg-slate-900 rounded-xl border border-amber-500/20 p-5">
                <div class="flex items-start justify-between">
                    <p class="text-xs text-slate-500">{{ $label }}</p>
                    <x-icon :name="$icon" class="w-4 h-4 text-amber-500" />
                </div>
                <p class="text-2xl font-bold mt-2 {{ $color }}">{{ $value }}</p>
                <p class="text-[11px] text-slate-500">{{ $hint }}</p>
            </div>
        @endforeach
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="bg-slate-900 rounded-xl border border-slate-800 p-6">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-sm font-semibold text-white">Needs attention</h3>
                <a href="{{ route('admin.platform.tenants') }}" class="text-xs text-amber-400 hover:text-amber-300">All businesses</a>
            </div>
            <table class="w-full text-sm">
                <tbody class="divide-y divide-slate-800">
                    @forelse ($attention as $tenant)
                        <tr>
                            <td class="py-2 text-slate-200">{{ $tenant->name }}<span class="block text-xs text-slate-500">{{ $tenant->phone }}</span></td>
                            <td class="py-2 text-right text-xs {{ $tenant->canSell() ? 'text-amber-400' : 'text-rose-400' }}">
                                @if ($tenant->status === 'suspended')
                                    Suspended
                                @elseif (! $tenant->canSell())
                                    Unpaid since {{ $tenant->paid_until?->format('d M') ?? 'signup' }}
                                @else
                                    Ends {{ $tenant->paid_until->diffForHumans() }}
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td class="py-4 text-slate-500">Everyone is paid up.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="bg-slate-900 rounded-xl border border-slate-800 p-6">
            <h3 class="text-sm font-semibold text-white mb-4">Latest subscription payments</h3>
            <table class="w-full text-sm">
                <tbody class="divide-y divide-slate-800">
                    @forelse ($recentInvoices as $invoice)
                        <tr>
                            <td class="py-2 text-slate-200">{{ $invoice->tenant?->name }}<span class="block text-xs text-slate-500">{{ $invoice->sites_count }} site(s) · {{ $invoice->paid_at->format('d M Y') }}</span></td>
                            <td class="py-2 text-right text-slate-200">{{ number_format($invoice->amount) }} {{ $invoice->currency }}</td>
                        </tr>
                    @empty
                        <tr><td class="py-4 text-slate-500">No subscription payments yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
