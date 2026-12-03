<div>
    @if (session('status'))
        <div class="mb-4 bg-emerald-500/10 border border-emerald-500/30 text-emerald-300 text-sm rounded-lg px-4 py-3">{{ session('status') }}</div>
    @endif

    <div class="flex items-center justify-between mb-6">
        <p class="text-sm text-stone-500">People who can open the control center. Everyone must use two-step sign in.</p>
        <button wire:click="create" type="button" class="skeuo-btn skeuo-btn-brass"><x-icon name="plus" class="w-4 h-4" /> Add admin</button>
    </div>

    <div class="skeuo-panel overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="skeuo-engraved bg-black/25 shadow-[inset_0_-1px_0_rgba(0,0,0,.6)]">
                <tr>
                    <th class="text-left px-4 py-3">Name</th>
                    <th class="text-left px-4 py-3">Email</th>
                    <th class="text-left px-4 py-3">Two-step</th>
                    <th class="text-left px-4 py-3">Last sign-in</th>
                    <th class="text-right px-4 py-3">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-stone-800">
                @foreach ($admins as $admin)
                    <tr wire:key="admin-{{ $admin->id }}">
                        <td class="px-4 py-3 text-white">{{ $admin->name }} @if ($admin->id === $me)<span class="text-xs text-stone-500">(you)</span>@endif</td>
                        <td class="px-4 py-3 text-stone-300">{{ $admin->email }}</td>
                        <td class="px-4 py-3"><span class="inline-flex items-center gap-2 text-xs text-stone-300"><span class="skeuo-led {{ $admin->hasTwoFactor() ? '' : 'skeuo-led-amber' }}"></span>{{ $admin->hasTwoFactor() ? 'On' : 'Not set up yet' }}</span></td>
                        <td class="px-4 py-3 text-stone-400 text-xs">{{ $admin->last_login_at?->diffForHumans() ?? 'Never' }}</td>
                        <td class="px-4 py-3 text-right space-x-3 whitespace-nowrap">
                            <button wire:click="edit({{ $admin->id }})" type="button" class="text-amber-400 hover:text-amber-300 font-medium">Edit</button>
                            @if ($admin->hasTwoFactor())
                                <button wire:click="resetTwoFactor({{ $admin->id }})" wire:confirm="Reset two-step sign in for {{ $admin->email }}?" type="button" class="text-stone-300 hover:text-white font-medium">Reset 2FA</button>
                            @endif
                            @if ($admin->id !== $me)
                                <button wire:click="delete({{ $admin->id }})" wire:confirm="Remove {{ $admin->email }} from the control center?" type="button" class="text-rose-400 hover:text-rose-300 font-medium">Remove</button>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <x-admin.modal :show="$showModal" :title="$editingId ? 'Edit admin' : 'Add admin'" close="$set('showModal', false)">
        <div class="space-y-4">
            <div>
                <x-admin.label value="Name" />
                <x-admin.input wire:model="name" />
                <x-admin.error :messages="$errors->get('name')" />
            </div>
            <div>
                <x-admin.label value="Email" />
                <x-admin.input wire:model="email" type="email" />
                <x-admin.error :messages="$errors->get('email')" />
            </div>
            <div>
                <x-admin.label :value="$editingId ? 'New password (leave empty to keep)' : 'Password (min 10 characters)'" />
                <x-admin.input wire:model="password" type="password" autocomplete="new-password" />
                <x-admin.error :messages="$errors->get('password')" />
            </div>
        </div>
        <x-slot:footer>
            <x-admin.button-secondary wire:click="$set('showModal', false)">Cancel</x-admin.button-secondary>
            <x-admin.button-primary wire:click="save" class="skeuo-btn-brass">Save</x-admin.button-primary>
        </x-slot:footer>
    </x-admin.modal>
</div>
