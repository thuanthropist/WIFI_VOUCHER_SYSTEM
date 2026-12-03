<div>
    <div class="flex items-center justify-between mb-6">
        <p class="text-sm text-stone-500">Every WiFi business on the platform: its plan, sites, sales and subscription.</p>
        <button wire:click="openCreate" type="button" class="skeuo-btn skeuo-btn-brass">
            <x-icon name="plus" class="w-4 h-4" /> New business
        </button>
    </div>

    <div class="skeuo-panel overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="skeuo-engraved bg-black/25 shadow-[inset_0_-1px_0_rgba(0,0,0,.6)]">
                <tr>
                    <th class="text-left px-4 py-3">Business</th>
                    <th class="text-left px-4 py-3">Plan</th>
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
                            <a href="{{ route('super.tenants.show', $tenant) }}" class="hover:text-amber-300 underline decoration-amber-500/40 underline-offset-4">{{ $tenant->name }}</a>
                            <span class="block text-xs text-slate-500 font-normal">{{ $tenant->phone ? $tenant->phone.' · ' : '' }}joined {{ $tenant->created_at->format('d M Y') }}</span>
                            <a href="{{ $tenant->portalUrl() }}" target="_blank" class="block text-xs text-amber-400/80 hover:text-amber-300 font-normal">{{ $tenant->portalUrl() }}</a>
                        </td>
                        <td class="px-4 py-3">
                            @if ($tenant->is_platform)
                                <span class="text-stone-500">—</span>
                            @else
                                <select wire:change="changePlan({{ $tenant->id }}, $event.target.value)" class="bg-stone-800 border-stone-700 rounded text-xs text-stone-200 py-1">
                                    @foreach ($plans as $plan)
                                        <option value="{{ $plan->id }}" @selected($plan->id === $tenant->subscription_plan_id)>{{ $plan->name }}</option>
                                    @endforeach
                                </select>
                            @endif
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
                            <a href="{{ route('super.tenants.show', $tenant) }}" class="text-amber-300 hover:text-amber-200 text-sm font-semibold">Manage</a>
                            <button wire:click="openAsOwner({{ $tenant->id }})" wire:confirm="Open {{ $tenant->name }}'s admin panel as its owner? This is logged." type="button" class="text-amber-400 hover:text-amber-300 text-sm font-medium">Open as owner</button>
                            @unless ($tenant->is_platform)
                                <button wire:click="issueInvoice({{ $tenant->id }})" type="button" class="text-stone-300 hover:text-white text-sm font-medium">Invoice</button>
                                <button wire:click="extend({{ $tenant->id }})" wire:confirm="Add one month to {{ $tenant->name }}?" type="button" class="text-sky-400 hover:text-sky-300 text-sm font-medium">+1 month</button>
                                <button wire:click="toggleSuspended({{ $tenant->id }})" type="button" class="text-rose-400 hover:text-rose-300 text-sm font-medium">{{ $tenant->status === 'active' ? 'Suspend' : 'Reactivate' }}</button>
                            @endunless
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <x-admin.modal :show="$showCreate" title="New business" close="$set('showCreate', false)">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            @foreach ([
                'business' => ['Business name', 'text'], 'phone' => ['Business phone (07XXXXXXXX)', 'tel'],
                'name' => ['Owner name', 'text'], 'email' => ['Owner email (their login)', 'email'],
                'password' => ['Temporary password', 'text'], 'trialDays' => ['Free trial (days)', 'number'],
            ] as $field => [$label, $type])
                <div>
                    <x-admin.label :value="$label" />
                    <x-admin.input wire:model="{{ $field }}" :type="$type" />
                    <x-admin.error :messages="$errors->get($field)" />
                </div>
            @endforeach
        </div>
        <x-slot:footer>
            <x-admin.button-secondary wire:click="$set('showCreate', false)">Cancel</x-admin.button-secondary>
            <x-admin.button-primary wire:click="create">Create business</x-admin.button-primary>
        </x-slot:footer>
    </x-admin.modal>
</div>
