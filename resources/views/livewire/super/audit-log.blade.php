<div>
    <div class="flex items-center gap-3 mb-4">
        <x-admin.select wire:model.live="action" class="!py-1.5 max-w-xs">
            <option value="">All actions</option>
            @foreach ($actions as $a)
                <option value="{{ $a }}">{{ $a }}</option>
            @endforeach
        </x-admin.select>
    </div>

    <div class="bg-stone-900 rounded-xl border border-amber-900/30 overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="text-stone-500 text-xs uppercase tracking-wide bg-stone-800/40">
                <tr>
                    <th class="text-left px-4 py-3">When</th>
                    <th class="text-left px-4 py-3">Admin</th>
                    <th class="text-left px-4 py-3">Action</th>
                    <th class="text-left px-4 py-3">Business</th>
                    <th class="text-left px-4 py-3">Details</th>
                    <th class="text-left px-4 py-3">IP</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-stone-800">
                @forelse ($logs as $log)
                    <tr>
                        <td class="px-4 py-2 text-stone-400 whitespace-nowrap">{{ $log->created_at->format('d M Y H:i') }}</td>
                        <td class="px-4 py-2 text-stone-200">{{ $log->admin?->name ?? '—' }}</td>
                        <td class="px-4 py-2"><span class="font-mono text-xs {{ str_contains($log->action, 'failed') ? 'text-rose-400' : 'text-amber-300' }}">{{ $log->action }}</span></td>
                        <td class="px-4 py-2 text-stone-300">{{ $log->tenant?->name ?? '—' }}</td>
                        <td class="px-4 py-2 text-stone-500 text-xs">{{ $log->meta ? collect($log->meta)->map(fn ($v, $k) => "$k: $v")->implode(' · ') : '' }}</td>
                        <td class="px-4 py-2 text-stone-500 font-mono text-xs">{{ $log->ip }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-10 text-center text-stone-500">Nothing logged yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $logs->links() }}</div>
</div>
