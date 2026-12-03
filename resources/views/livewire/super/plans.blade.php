<div>
    @if (session('status'))
        <div class="mb-4 bg-amber-500/10 border border-amber-500/30 text-amber-200 text-sm rounded-lg px-4 py-3">{{ session('status') }}</div>
    @endif
    <div class="flex items-center justify-between mb-6">
        <p class="text-sm text-stone-500">Packages WiFi owners pay for. New sign-ups get the first active plan. Price changes apply to the next invoice.</p>
        <button wire:click="create" type="button" class="skeuo-btn skeuo-btn-brass">
            <x-icon name="plus" class="w-4 h-4" /> New plan
        </button>
    </div>

    <div class="skeuo-panel overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="skeuo-engraved bg-black/25 shadow-[inset_0_-1px_0_rgba(0,0,0,.6)]">
                <tr>
                    <th class="text-left px-4 py-3">Plan</th>
                    <th class="text-right px-4 py-3">Price / site / month</th>
                    <th class="text-right px-4 py-3">Site limit</th>
                    <th class="text-right px-4 py-3">Free trial</th>
                    <th class="text-right px-4 py-3">Businesses</th>
                    <th class="text-left px-4 py-3">Status</th>
                    <th class="text-right px-4 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-stone-800">
                @forelse ($plans as $plan)
                    <tr wire:key="plan-{{ $plan->id }}">
                        <td class="px-4 py-3 text-white font-medium">{{ $plan->name }}</td>
                        <td class="px-4 py-3 text-right text-stone-300">{{ number_format($plan->price_per_site) }} TZS</td>
                        <td class="px-4 py-3 text-right text-stone-300">{{ $plan->max_sites ?? 'Unlimited' }}</td>
                        <td class="px-4 py-3 text-right text-stone-300">{{ $plan->trial_days }} days</td>
                        <td class="px-4 py-3 text-right text-stone-300">{{ $plan->tenants_count }}</td>
                        <td class="px-4 py-3">
                            <span class="text-xs px-2 py-1 rounded-full {{ $plan->is_active ? 'bg-emerald-500/10 text-emerald-400' : 'bg-stone-700/50 text-stone-400' }}">{{ $plan->is_active ? 'Offered' : 'Hidden' }}</span>
                        </td>
                        <td class="px-4 py-3 text-right space-x-3 whitespace-nowrap">
                            <button wire:click="edit({{ $plan->id }})" type="button" class="text-amber-400 hover:text-amber-300 font-medium">Edit</button>
                            <button wire:click="delete({{ $plan->id }})" wire:confirm="Delete plan {{ $plan->name }}?" type="button" class="text-rose-400 hover:text-rose-300 font-medium">Delete</button>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-4 py-10 text-center text-stone-500">No plans yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <x-admin.modal :show="$showModal" :title="$editingId ? 'Edit plan' : 'New plan'" close="$set('showModal', false)">
        <div class="grid grid-cols-2 gap-4">
            <div class="col-span-2">
                <x-admin.label value="Name" />
                <x-admin.input wire:model="name" placeholder="e.g. Basic, Pro" />
                <x-admin.error :messages="$errors->get('name')" />
            </div>
            <div>
                <x-admin.label value="Price per site per month (TZS)" />
                <x-admin.input wire:model="price_per_site" type="number" />
                <x-admin.error :messages="$errors->get('price_per_site')" />
            </div>
            <div>
                <x-admin.label value="Site limit (empty = unlimited)" />
                <x-admin.input wire:model="max_sites" type="number" />
                <x-admin.error :messages="$errors->get('max_sites')" />
            </div>
            <div>
                <x-admin.label value="Free trial (days)" />
                <x-admin.input wire:model="trial_days" type="number" />
                <x-admin.error :messages="$errors->get('trial_days')" />
            </div>
            <div>
                <x-admin.label value="Display order" />
                <x-admin.input wire:model="sort_order" type="number" />
            </div>
            <label class="col-span-2 flex items-center gap-2 text-sm text-stone-300">
                <input type="checkbox" wire:model="is_active" class="rounded border-stone-600 bg-stone-800 text-amber-500"> Offered to businesses
            </label>
        </div>
        <x-slot:footer>
            <x-admin.button-secondary wire:click="$set('showModal', false)">Cancel</x-admin.button-secondary>
            <x-admin.button-primary wire:click="save">Save</x-admin.button-primary>
        </x-slot:footer>
    </x-admin.modal>
</div>
