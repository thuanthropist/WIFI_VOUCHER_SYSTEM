<div>
    <p class="text-sm text-slate-500 mb-6">Every WiFi business on the platform. Monthly fee: {{ number_format(config('services.subscription.price_per_site')) }} TZS per active site.</p>

    <div class="bg-slate-900 rounded-xl border border-slate-800 overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-slate-800/50 text-slate-400 text-xs uppercase tracking-wide">
                <tr>
                    <th class="text-left px-4 py-3">Business</th>
                    <th class="text-right px-4 py-3">Sites</th>
                    <th class="text-right px-4 py-3">Sales this month</th>
                    <th class="text-left px-4 py-3">Gateway</th>
                    <th class="text-left px-4 py-3">Paid until</th>
                    <th class="text-left px-4 py-3">Status</th>
                    <th class="text-right px-4 py-3">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-800">
                @foreach ($tenants as $tenant)
                    <tr wire:key="tenant-{{ $tenant->id }}">
                        <td class="px-4 py-3 text-white font-medium">
                            {{ $tenant->name }}
                            <span class="block text-xs text-slate-500 font-normal">{{ $tenant->phone }} · joined {{ $tenant->created_at->format('d M Y') }}</span>
                        </td>
                        <td class="px-4 py-3 text-right text-slate-300">{{ $sites[$tenant->id] ?? 0 }}</td>
                        <td class="px-4 py-3 text-right text-slate-300">{{ number_format($sales[$tenant->id] ?? 0) }}</td>
                        <td class="px-4 py-3 text-slate-300 capitalize">{{ $tenant->is_platform ? 'platform' : ($tenant->gateway ?? 'not set') }}</td>
                        <td class="px-4 py-3 text-slate-300">{{ $tenant->is_platform ? '—' : ($tenant->paid_until?->format('d M Y') ?? '—') }}</td>
                        <td class="px-4 py-3">
                            <span class="text-xs px-2 py-1 rounded-full font-medium {{ $tenant->canSell() ? 'bg-emerald-500/10 text-emerald-400' : 'bg-rose-500/10 text-rose-400' }}">
                                {{ $tenant->canSell() ? 'Selling' : ($tenant->status === 'suspended' ? 'Suspended' : 'Unpaid') }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-right space-x-3 whitespace-nowrap">
                            @unless ($tenant->is_platform)
                                <button wire:click="extend({{ $tenant->id }})" wire:confirm="Add one month to {{ $tenant->name }}?" type="button" class="text-sky-400 hover:text-sky-300 text-sm font-medium">+1 month</button>
                                <button wire:click="toggleSuspended({{ $tenant->id }})" type="button" class="text-rose-400 hover:text-rose-300 text-sm font-medium">{{ $tenant->status === 'active' ? 'Suspend' : 'Reactivate' }}</button>
                            @endunless
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
