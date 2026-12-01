<div class="max-w-3xl space-y-6">
    @if (session('status'))
        <div class="bg-emerald-500/10 border border-emerald-500/30 text-emerald-300 text-sm rounded-lg px-4 py-3">{{ session('status') }}</div>
    @endif

    <div class="bg-stone-900 rounded-xl border border-amber-900/30 p-6">
        <h3 class="text-sm font-semibold text-white">Who may open the control center</h3>
        <p class="text-xs text-stone-500 mt-1 mb-4">One IP or range per line (e.g. <code>41.59.10.20</code> or <code>10.0.0.0/8</code>). Empty = any IP (2FA still required). Others get a 404 and the attempt is logged. Your IP now: <code class="text-amber-300">{{ $yourIp }}</code></p>
        <textarea wire:model="ipAllowlist" rows="4" class="w-full bg-stone-800 border border-stone-700 rounded-lg px-3 py-2 text-sm font-mono text-white focus:outline-none focus:ring-1 focus:ring-amber-500"></textarea>
        <x-admin.error :messages="$errors->get('ipAllowlist')" />
    </div>

    <div class="bg-stone-900 rounded-xl border border-amber-900/30 p-6">
        <h3 class="text-sm font-semibold text-white">Maintenance mode</h3>
        <p class="text-xs text-stone-500 mt-1 mb-4">Every captive portal and business admin shows the message below. The control center and payment webhooks keep working.</p>
        <label class="flex items-center gap-2 text-sm text-stone-300 mb-3">
            <input type="checkbox" wire:model="maintenanceOn" class="rounded border-stone-600 bg-stone-800 text-amber-500"> Turn maintenance on
        </label>
        <x-admin.input wire:model="maintenanceMessage" placeholder="Huduma itarudi saa 3 usiku. Asante kwa uvumilivu." />
        <x-admin.error :messages="$errors->get('maintenanceMessage')" />
    </div>

    <button wire:click="save" type="button" class="bg-amber-500 hover:bg-amber-400 text-stone-950 text-sm font-semibold rounded-lg px-5 py-2.5">Save settings</button>
</div>
