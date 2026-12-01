<div>
    <div class="flex flex-wrap items-center justify-between gap-3 mb-6">
        <div class="flex gap-1 bg-stone-900 rounded-lg p-1 ring-1 ring-amber-900/30">
            @foreach (['open' => 'Open', 'paid' => 'Paid', 'void' => 'Void', '' => 'All'] as $value => $label)
                <button wire:click="$set('status', '{{ $value }}')" type="button"
                    class="px-3 py-1.5 rounded-md text-sm font-medium {{ $status === $value ? 'bg-amber-500 text-stone-950' : 'text-stone-400 hover:text-white' }}">{{ $label }}</button>
            @endforeach
        </div>
        <p class="text-sm text-stone-400">Waiting to be paid: <span class="font-semibold text-amber-300">{{ number_format($openTotal) }} TZS</span></p>
    </div>

    <div class="bg-stone-900 rounded-xl border border-amber-900/30 overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="text-stone-500 text-xs uppercase tracking-wide bg-stone-800/40">
                <tr>
                    <th class="text-left px-4 py-3">#</th>
                    <th class="text-left px-4 py-3">Business</th>
                    <th class="text-left px-4 py-3">Plan · sites</th>
                    <th class="text-right px-4 py-3">Amount</th>
                    <th class="text-left px-4 py-3">Due / paid</th>
                    <th class="text-left px-4 py-3">Status</th>
                    <th class="text-right px-4 py-3">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-stone-800">
                @forelse ($invoices as $invoice)
                    <tr wire:key="inv-{{ $invoice->id }}">
                        <td class="px-4 py-3 text-stone-500">{{ $invoice->id }}</td>
                        <td class="px-4 py-3 text-white">{{ $invoice->tenant?->name }}<span class="block text-xs text-stone-500">{{ $invoice->tenant?->phone }}</span></td>
                        <td class="px-4 py-3 text-stone-300">{{ $invoice->plan?->name ?? '—' }} · {{ $invoice->sites_count }}</td>
                        <td class="px-4 py-3 text-right text-stone-200">{{ number_format($invoice->amount) }} {{ $invoice->currency }}</td>
                        <td class="px-4 py-3 text-stone-400 text-xs">
                            @if ($invoice->status === 'paid')
                                Paid {{ $invoice->paid_at?->format('d M Y') }} · {{ $invoice->paid_via === 'manual' ? 'by hand' : 'mobile money' }}
                            @else
                                Due {{ $invoice->due_at?->format('d M Y') ?? '—' }}
                                @if ($invoice->reminded_at) · reminded {{ $invoice->reminded_at->diffForHumans() }} @endif
                            @endif
                            @if ($invoice->note)<span class="block text-stone-500">{{ $invoice->note }}</span>@endif
                        </td>
                        <td class="px-4 py-3">
                            <span class="text-xs px-2 py-1 rounded-full capitalize {{ ['open' => 'bg-amber-500/10 text-amber-400', 'paid' => 'bg-emerald-500/10 text-emerald-400', 'void' => 'bg-stone-700/50 text-stone-400'][$invoice->status] ?? '' }}">{{ $invoice->status }}</span>
                        </td>
                        <td class="px-4 py-3 text-right space-x-3 whitespace-nowrap">
                            @if ($invoice->status === 'open')
                                <button wire:click="start({{ $invoice->id }}, 'paid')" type="button" class="text-emerald-400 hover:text-emerald-300 font-medium">Mark paid</button>
                                <button wire:click="remind({{ $invoice->id }})" type="button" class="text-amber-400 hover:text-amber-300 font-medium">Remind</button>
                                <button wire:click="start({{ $invoice->id }}, 'amount')" type="button" class="text-stone-300 hover:text-white font-medium">Amount</button>
                                <button wire:click="void({{ $invoice->id }})" wire:confirm="Void invoice #{{ $invoice->id }}?" type="button" class="text-rose-400 hover:text-rose-300 font-medium">Void</button>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-4 py-10 text-center text-stone-500">No invoices here.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $invoices->links() }}</div>

    <x-admin.modal :show="(bool) $acting" :title="$mode === 'paid' ? 'Mark invoice #'.$actingId.' paid' : 'Change amount of invoice #'.$actingId" close="$set('actingId', null)">
        @if ($acting)
            <p class="text-sm text-stone-400 mb-4">{{ $acting->tenant?->name }} · {{ number_format($acting->amount) }} TZS</p>
            @if ($mode === 'paid')
                <p class="text-xs text-stone-500 mb-3">Use this for cash or bank payments. One month is added to the business.</p>
            @else
                <div class="mb-4">
                    <x-admin.label value="New amount (TZS)" />
                    <x-admin.input wire:model="amount" type="number" />
                    <x-admin.error :messages="$errors->get('amount')" />
                </div>
            @endif
            <x-admin.label value="{{ $mode === 'paid' ? 'How was it paid? (e.g. Cash at office, CRDB ref 123)' : 'Reason' }}" />
            <x-admin.input wire:model="note" />
            <x-admin.error :messages="$errors->get('note')" />
        @endif
        <x-slot:footer>
            <x-admin.button-secondary wire:click="$set('actingId', null)">Cancel</x-admin.button-secondary>
            <x-admin.button-primary wire:click="confirm">{{ $mode === 'paid' ? 'Mark paid' : 'Save amount' }}</x-admin.button-primary>
        </x-slot:footer>
    </x-admin.modal>
</div>
