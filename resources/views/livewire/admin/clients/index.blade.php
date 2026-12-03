<div @if ($view !== 'history') wire:poll.30s @endif>
    @if (session('status'))
        <div class="mb-4 bg-emerald-500/10 border border-emerald-500/30 text-emerald-300 text-sm rounded-lg px-4 py-3">{{ session('status') }}</div>
    @endif

    <div class="flex flex-wrap items-center justify-between gap-3 mb-6">
        <div class="skeuo-well p-1 flex text-sm">
            @foreach (['online' => 'Online now', 'history' => 'Last 24 hours'] as $key => $label)
                <button wire:click="$set('view', '{{ $key }}')" type="button"
                        class="px-3 py-1.5 rounded-lg {{ ($view === 'history') === ($key === 'history') ? 'bg-slate-700 text-white shadow' : 'text-slate-400 hover:text-white' }}">
                    {{ $label }}
                    @if ($key === 'online' && $onlineCount !== null)<span class="ml-1 skeuo-lcd !py-0 !px-1.5 text-xs">{{ $onlineCount }}</span>@endif
                </button>
            @endforeach
        </div>
        <div class="relative w-full sm:w-72">
            <x-icon name="search" class="w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2 text-slate-500" />
            <x-admin.input wire:model.live.debounce.300ms="search" placeholder="Code, phone, MAC or IP" class="!pl-9 !py-1.5 w-full" />
        </div>
    </div>

    <div class="skeuo-panel overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="skeuo-engraved bg-black/25 shadow-[inset_0_-1px_0_rgba(0,0,0,.6)]">
                <tr>
                    <th class="text-left px-4 py-3">Device</th>
                    <th class="text-left px-4 py-3">Voucher</th>
                    <th class="text-left px-4 py-3">Phone</th>
                    <th class="text-left px-4 py-3">Site</th>
                    <th class="text-left px-4 py-3">{{ $view === 'history' ? 'Session' : 'Connected' }}</th>
                    <th class="text-left px-4 py-3">Data</th>
                    <th class="text-left px-4 py-3">Time left</th>
                    <th class="text-right px-4 py-3">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-800">
                @forelse ($rows as ['session' => $s, 'voucher' => $v])
                    @php
                        $online = $s->acctstoptime === null;
                        $budget = $v->plan ? $v->plan->duration_minutes * 60 : null;
                        $left = $budget !== null ? max(0, $budget - (int) ($used[$s->username] ?? 0)) : null;
                        $phone = $v->payment?->phone_number;
                    @endphp
                    <tr wire:key="session-{{ $s->radacctid }}" class="hover:bg-slate-800/30">
                        <td class="px-4 py-3">
                            <div class="flex items-center gap-2">
                                <span class="skeuo-led {{ $online ? '' : 'skeuo-led-off' }}"></span>
                                <span class="font-mono text-xs text-white">{{ $s->callingstationid ?: 'Unknown device' }}</span>
                            </div>
                            <div class="font-mono text-xs text-slate-500 mt-0.5 pl-4">{{ $s->framedipaddress ?: '—' }}</div>
                        </td>
                        <td class="px-4 py-3">
                            <div class="font-mono text-xs font-medium text-white">{{ $v->code }}</div>
                            <div class="text-xs text-slate-500">{{ $v->plan?->name }}{{ $v->status === 'expired' ? ' · ended' : '' }}</div>
                        </td>
                        <td class="px-4 py-3 text-slate-300">{{ $phone && $phone !== '0000000000' ? $phone : '—' }}</td>
                        <td class="px-4 py-3 text-slate-300">{{ $v->site?->name ?? $s->nasipaddress }}</td>
                        <td class="px-4 py-3 text-slate-300 text-xs">
                            @if ($online)
                                {{ $s->acctstarttime?->diffForHumans(null, true) ?? '—' }}
                                <div class="text-slate-500">since {{ $s->acctstarttime?->format('H:i') }}</div>
                            @else
                                {{ \Carbon\CarbonInterval::seconds((int) $s->acctsessiontime)->cascade()->forHumans(short: true) }}
                                <div class="text-slate-500">{{ $s->acctstarttime?->format('d M H:i') }} – {{ $s->acctstoptime->format('H:i') }}</div>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-xs text-slate-300 whitespace-nowrap">
                            <div>↓ {{ \Illuminate\Support\Number::fileSize((int) $s->acctoutputoctets, 1) }}</div>
                            <div class="text-slate-500">↑ {{ \Illuminate\Support\Number::fileSize((int) $s->acctinputoctets, 1) }}</div>
                        </td>
                        <td class="px-4 py-3 text-xs whitespace-nowrap">
                            @if ($v->status === 'expired')
                                <span class="text-slate-500">Ended</span>
                            @elseif ($left !== null)
                                <span class="{{ $left < 600 ? 'text-amber-400' : 'text-emerald-400' }}">{{ $left ? \Carbon\CarbonInterval::seconds($left)->cascade()->forHumans(short: true, parts: 2) : 'Used up' }}</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-right whitespace-nowrap"><div class="flex flex-col items-end gap-1.5">
                            @if ($online)
                                <button wire:click="disconnect({{ $s->radacctid }})" wire:confirm="Disconnect {{ $s->callingstationid ?: $v->code }} now? They can reconnect with the same code." type="button" class="text-amber-400 hover:text-amber-300 font-medium">Disconnect</button>
                            @endif
                            @if ($v->status !== 'expired')
                                <button wire:click="endVoucher({{ $s->radacctid }})" wire:confirm="End voucher {{ $v->code }}? The device goes offline and the code never works again." type="button" class="text-rose-400 hover:text-rose-300 font-medium">End voucher</button>
                            @endif
                        </div></td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="px-4 py-10 text-center text-slate-500">
                        @if ($search !== '') No device matches "{{ $search }}".
                        @elseif ($view === 'history') No sessions ended in the last 24 hours.
                        @else Nobody is connected right now. This list updates every 30 seconds.
                        @endif
                    </td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
