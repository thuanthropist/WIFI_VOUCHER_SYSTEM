@php
    $mb = fn ($bytes) => \Illuminate\Support\Number::fileSize((int) $bytes, 1);
    $span = fn (int $seconds, int $parts = 1) => \Carbon\CarbonInterval::seconds($seconds)->cascade()->forHumans(short: true, parts: $parts);
    $fmt = fn (?string $mac) => ($n = \App\Models\Device::normalizeMac($mac)) ? \App\Models\Device::formatMac($n) : ($mac ?: 'Unknown device');
@endphp
<div @if ($view === 'online') wire:poll.30s @endif>
    @if (session('status'))
        <div class="mb-4 bg-emerald-500/10 border border-emerald-500/30 text-emerald-300 text-sm rounded-lg px-4 py-3">{{ session('status') }}</div>
    @endif

    <div class="flex flex-wrap items-center justify-between gap-3 mb-6">
        <div class="skeuo-well p-1 flex text-sm">
            @foreach (['online' => 'Online now', 'history' => 'Last 24 hours', 'devices' => 'All devices'] as $key => $label)
                <button wire:click="$set('view', '{{ $key }}')" type="button"
                        class="px-3 py-1.5 rounded-lg {{ $view === $key || ($key === 'online' && ! in_array($view, ['history', 'devices'])) ? 'bg-slate-700 text-white shadow' : 'text-slate-400 hover:text-white' }}">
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
        @if ($view === 'devices')
            <p class="px-4 pt-4 text-xs text-slate-500">Every phone or laptop that opened your WiFi page, with or without a voucher.</p>
            <table class="w-full text-sm mt-2">
                <thead class="skeuo-engraved bg-black/25 shadow-[inset_0_-1px_0_rgba(0,0,0,.6)]">
                    <tr>
                        <th class="text-left px-4 py-3">Device</th>
                        <th class="text-left px-4 py-3">Status</th>
                        <th class="text-left px-4 py-3">Site / WiFi</th>
                        <th class="text-left px-4 py-3">Last seen</th>
                        <th class="text-left px-4 py-3">Portal visits</th>
                        <th class="text-right px-4 py-3">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800">
                    @forelse ($rows as ['device' => $d, 'session' => $s, 'voucher' => $v, 'blocked' => $isBlocked, 'seen' => $seen])
                        @php $online = $s && $s->acctstoptime === null; @endphp
                        <tr wire:key="device-{{ $d->mac }}" class="hover:bg-slate-800/30">
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-2">
                                    <span class="skeuo-led {{ $isBlocked ? 'skeuo-led-red' : ($online ? '' : 'skeuo-led-off') }}"></span>
                                    <span class="font-mono text-xs text-white">{{ \App\Models\Device::formatMac($d->mac) }}</span>
                                </div>
                                <div class="font-mono text-xs text-slate-500 mt-0.5 pl-4">{{ $d->ip ?: '—' }}</div>
                            </td>
                            <td class="px-4 py-3 text-xs">
                                @if ($isBlocked)
                                    <span class="px-2 py-1 rounded-full font-medium bg-rose-500/10 text-rose-400">Blocked</span>
                                @elseif ($online)
                                    <span class="px-2 py-1 rounded-full font-medium bg-emerald-500/10 text-emerald-400">Online</span> <span class="font-mono text-slate-400">{{ $v?->code }}</span>
                                @elseif ($v)
                                    <span class="px-2 py-1 rounded-full font-medium bg-sky-500/10 text-sky-400">Used a voucher</span> <span class="font-mono text-slate-400">{{ $v->code }}</span>
                                @else
                                    <span class="px-2 py-1 rounded-full font-medium bg-slate-700/50 text-slate-400">No voucher</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-slate-300 text-xs">{{ $d->site?->name ?? '—' }}<div class="text-slate-500">{{ $d->ssid }}</div></td>
                            <td class="px-4 py-3 text-slate-400 text-xs">{{ $seen?->diffForHumans() ?? '—' }}</td>
                            <td class="px-4 py-3 text-slate-400 text-xs">{{ $d->exists ? $d->visits : '—' }}</td>
                            <td class="px-4 py-3 text-right whitespace-nowrap"><div class="flex flex-col items-end gap-1.5">
                                @if ($online && ! $isBlocked)
                                    <button wire:click="disconnect({{ $s->radacctid }})" wire:confirm="Disconnect {{ \App\Models\Device::formatMac($d->mac) }} now?" type="button" class="text-amber-400 hover:text-amber-300 font-medium">Disconnect</button>
                                @endif
                                @if ($isBlocked)
                                    <button wire:click="unblock('{{ $d->mac }}')" type="button" class="text-emerald-400 hover:text-emerald-300 font-medium">Unblock</button>
                                @else
                                    <button wire:click="block('{{ $d->mac }}')" wire:confirm="Block {{ \App\Models\Device::formatMac($d->mac) }}? It will not be able to log in to your WiFi with any code." type="button" class="text-rose-400 hover:text-rose-300 font-medium">Block</button>
                                @endif
                            </div></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-10 text-center text-slate-500">
                            {{ $search !== '' ? "No device matches \"{$search}\"." : 'No device has opened your WiFi page yet.' }}
                        </td></tr>
                    @endforelse
                </tbody>
            </table>
        @else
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
                    @forelse ($rows as ['session' => $s, 'voucher' => $v, 'left' => $left, 'blocked' => $isBlocked])
                        @php
                            $online = $s->acctstoptime === null;
                            $phone = $v->payment?->phone_number;
                        @endphp
                        <tr wire:key="session-{{ $s->radacctid }}" class="hover:bg-slate-800/30">
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-2">
                                    <span class="skeuo-led {{ $isBlocked ? 'skeuo-led-red' : ($online ? '' : 'skeuo-led-off') }}"></span>
                                    <span class="font-mono text-xs text-white">{{ $fmt($s->callingstationid) }}</span>
                                </div>
                                <div class="font-mono text-xs text-slate-500 mt-0.5 pl-4">{{ $s->framedipaddress ?: '—' }}</div>
                            </td>
                            <td class="px-4 py-3">
                                <div class="font-mono text-xs font-medium text-white">{{ $v->code }}</div>
                                <div class="text-xs text-slate-500">{{ $v->plan?->name }}{{ $v->extra_minutes ? ' + '.$span($v->extra_minutes * 60, 2) : '' }}</div>
                            </td>
                            <td class="px-4 py-3 text-slate-300">{{ $phone && $phone !== '0000000000' ? $phone : '—' }}</td>
                            <td class="px-4 py-3 text-slate-300">{{ $v->site?->name ?? $s->nasipaddress }}</td>
                            <td class="px-4 py-3 text-slate-300 text-xs whitespace-nowrap">
                                @if ($online)
                                    {{ $s->acctstarttime?->diffForHumans(null, true) ?? '—' }}
                                    <div class="text-slate-500">since {{ $s->acctstarttime?->format('H:i') }}</div>
                                @else
                                    {{ $span((int) $s->acctsessiontime) }}
                                    <div class="text-slate-500">{{ $s->acctstarttime?->format('d M H:i') }} – {{ $s->acctstoptime->format('H:i') }}</div>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-xs text-slate-300 whitespace-nowrap">
                                <div>↓ {{ $mb($s->acctoutputoctets) }}</div>
                                <div class="text-slate-500">↑ {{ $mb($s->acctinputoctets) }}</div>
                            </td>
                            <td class="px-4 py-3 text-xs whitespace-nowrap">
                                @if ($left === null)
                                    <span class="text-slate-500">Ended</span>
                                @else
                                    <span class="{{ $left < 600 ? 'text-amber-400' : 'text-emerald-400' }}">{{ $left ? $span($left, 2) : 'Used up' }}</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right whitespace-nowrap"><div class="flex flex-col items-end gap-1.5">
                                @if ($online)
                                    <button wire:click="disconnect({{ $s->radacctid }})" wire:confirm="Disconnect {{ $fmt($s->callingstationid) }} now? They can reconnect with the same code." type="button" class="text-amber-400 hover:text-amber-300 font-medium">Disconnect</button>
                                @endif
                                <button wire:click="openExtend({{ $v->id }})" type="button" class="text-sky-400 hover:text-sky-300 font-medium">Extend</button>
                                @if ($v->status !== 'expired')
                                    <button wire:click="endVoucher({{ $s->radacctid }})" wire:confirm="End voucher {{ $v->code }}? The device goes offline and the code never works again." type="button" class="text-rose-400 hover:text-rose-300 font-medium">End voucher</button>
                                @endif
                                @if (($mac = \App\Models\Device::normalizeMac($s->callingstationid)) && ! $isBlocked)
                                    <button wire:click="block('{{ $mac }}')" wire:confirm="Block {{ $fmt($s->callingstationid) }}? It will not be able to log in to your WiFi with any code." type="button" class="text-rose-300/80 hover:text-rose-300 font-medium">Block device</button>
                                @elseif ($mac)
                                    <button wire:click="unblock('{{ $mac }}')" type="button" class="text-emerald-400 hover:text-emerald-300 font-medium">Unblock</button>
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
        @endif
    </div>

    <x-admin.modal :show="$extendVoucherId !== null" title="Extend voucher" close="$set('extendVoucherId', null)">
        <p class="text-sm text-slate-400 mb-4">Add connected time. If the voucher already ended, it works again. A device already online gets the new limit at its next login.</p>
        <x-admin.label value="Add" />
        <x-admin.select wire:model="extendMinutes" class="w-full">
            @foreach (\App\Livewire\Admin\Clients\Index::EXTEND_OPTIONS as $minutes => $label)
                <option value="{{ $minutes }}">{{ $label }}</option>
            @endforeach
        </x-admin.select>
        <x-admin.error :messages="$errors->get('extendMinutes')" />
        <x-slot:footer>
            <x-admin.button-secondary wire:click="$set('extendVoucherId', null)">Cancel</x-admin.button-secondary>
            <x-admin.button-primary wire:click="extend">Extend</x-admin.button-primary>
        </x-slot:footer>
    </x-admin.modal>
</div>
