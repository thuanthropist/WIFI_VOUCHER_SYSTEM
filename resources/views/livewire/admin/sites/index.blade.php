<div>
    <div class="flex items-center justify-between mb-6">
        <p class="text-sm text-slate-500">
            Register the routers/controllers (any vendor) allowed to authenticate against this RADIUS server.
            <span class="block mt-1">Your portal: <code class="text-sky-300">{{ \App\Models\Tenant::current()?->portalUrl() }}?site=&lt;router IP&gt;</code> (allow this host in each router's walled garden)</span>
        </p>
        <x-admin.button-primary wire:click="create">
            <x-icon name="plus" class="w-4 h-4" /> New Site
        </x-admin.button-primary>
    </div>

    <div class="skeuo-panel overflow-hidden">
        <table class="w-full text-sm">
            <thead class="skeuo-engraved bg-black/25 shadow-[inset_0_-1px_0_rgba(0,0,0,.6)]">
                <tr>
                    <th class="text-left px-4 py-3">Name</th>
                    <th class="text-left px-4 py-3">NAS IP</th>
                    <th class="text-left px-4 py-3">Vendor</th>
                    <th class="text-left px-4 py-3">Status</th>
                    <th class="text-right px-4 py-3">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-800">
                @forelse ($sites as $site)
                    <tr wire:key="site-{{ $site->id }}" class="hover:bg-slate-800/30">
                        <td class="px-4 py-3 font-medium text-white">
                            {{ $site->name }}
                            @if ($site->location)
                                <span class="block text-xs text-slate-500 font-normal">{{ $site->location }}</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-slate-300 font-mono text-xs">{{ $site->radius_nas_ip }}</td>
                        <td class="px-4 py-3 text-slate-300 capitalize">{{ $site->device_vendor }}</td>
                        <td class="px-4 py-3">
                            <span class="text-xs px-2 py-1 rounded-full font-medium {{ $site->is_active ? 'bg-emerald-500/10 text-emerald-400' : 'bg-slate-700/50 text-slate-400' }}">
                                {{ $site->is_active ? 'Active' : 'Disabled' }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-right space-x-3">
                            <button wire:click="$set('setupId', {{ $site->id }})" type="button" class="text-emerald-400 hover:text-emerald-300 text-sm font-medium">Router setup</button>
                            <button wire:click="edit({{ $site->id }})" type="button" class="text-sky-400 hover:text-sky-300 text-sm font-medium">Edit</button>
                            <button wire:click="delete({{ $site->id }})" type="button" wire:confirm="Delete this site?" class="text-rose-400 hover:text-rose-300 text-sm font-medium">Delete</button>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-10 text-center text-slate-500">No sites registered yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <x-admin.modal :show="$showModal" :title="$editingId ? 'Edit Site' : 'New Site'" close="closeModal">
        <div class="space-y-4">
            <div>
                <x-admin.label value="Site name" />
                <x-admin.input wire:model="name" placeholder="Main Branch WiFi" />
                <x-admin.error :messages="$errors->get('name')" />
            </div>
            <div>
                <x-admin.label value="Location (optional)" />
                <x-admin.input wire:model="location" />
            </div>
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <x-admin.label value="Router / NAS IP" />
                    <x-admin.input wire:model="radius_nas_ip" class="font-mono" placeholder="10.10.0.1" />
                    <x-admin.error :messages="$errors->get('radius_nas_ip')" />
                </div>
                <div>
                    <x-admin.label value="Device vendor" />
                    <x-admin.select wire:model.live="device_vendor">
                        <option value="mikrotik">MikroTik</option>
                        <option value="omada">TP-Link Omada</option>
                        <option value="unifi">Ubiquiti UniFi</option>
                        <option value="openwrt">OpenWrt</option>
                    </x-admin.select>
                </div>
            </div>
            <div>
                <x-admin.label value="Router login URL (optional)" />
                @if ($device_vendor === 'omada')
                    <x-admin.input wire:model="login_url" class="font-mono text-xs" placeholder="https://your-controller:8043/portal/radius/browserauth" />
                    <x-admin.error :messages="$errors->get('login_url')" />
                    <p class="text-[11px] text-slate-500 mt-1">
                        For Omada, this must be the <strong>Controller's</strong> RADIUS external-portal endpoint (not the AP/gateway IP) &mdash;
                        <code>/portal/radius/browserauth</code> on 5.3.1+, or <code>/portal/radius/auth</code> (JSON) on 4.1.5&ndash;5.1.0.
                    </p>
                @else
                    <x-admin.input wire:model="login_url" class="font-mono text-xs" placeholder="http://10.10.0.1/login" />
                    <x-admin.error :messages="$errors->get('login_url')" />
                    <p class="text-[11px] text-slate-500 mt-1">The router's own captive-portal login form action. When set, the portal auto-connects the customer instead of showing them the voucher code.</p>
                @endif
            </div>
            @if ($device_vendor === 'omada')
                <div>
                    <x-admin.label value="Omada authType value" />
                    <x-admin.input wire:model="omada_auth_type" class="font-mono text-xs" placeholder="e.g. 2" />
                    <x-admin.error :messages="$errors->get('omada_auth_type')" />
                    <p class="text-[11px] text-amber-400 mt-1">
                        &#9888; Unverified against a real controller &mdash; TP-Link's docs only link out to a downloadable demo package rather than showing this value inline.
                        Confirm it from TP-Link's official sample code for your controller version, or from a real client redirect, before relying on this in production.
                    </p>
                </div>
            @endif
            <div>
                <x-admin.label value="RADIUS shared secret" />
                <div class="flex gap-2">
                    <x-admin.input wire:model="shared_secret" class="font-mono text-xs" />
                    <x-admin.button-secondary wire:click="regenerateSecret" class="flex-shrink-0">Regenerate</x-admin.button-secondary>
                </div>
                <x-admin.error :messages="$errors->get('shared_secret')" />
                <p class="text-[11px] text-slate-500 mt-1">Configure this exact secret on the router's RADIUS client settings. Stored encrypted at rest.</p>
            </div>
            <div class="grid grid-cols-3 gap-4">
                <div>
                    <x-admin.label value="Portal colour" />
                    <x-admin.input wire:model="brand_color" type="color" class="h-10 p-1" />
                    <x-admin.error :messages="$errors->get('brand_color')" />
                </div>
                <div class="col-span-2">
                    <x-admin.label value="Portal welcome message (optional)" />
                    <x-admin.input wire:model="welcome_message" placeholder="Karibu! Fast WiFi for our guests." />
                    <x-admin.error :messages="$errors->get('welcome_message')" />
                </div>
            </div>
            <div>
                <x-admin.label value="Portal logo (optional, max 512 KB)" />
                <div class="flex items-center gap-3">
                    @if ($logo)
                        <img src="{{ $logo->temporaryUrl() }}" alt="" class="h-10 w-10 rounded object-contain bg-white">
                    @elseif ($logo_path)
                        <img src="{{ Storage::url($logo_path) }}" alt="" class="h-10 w-10 rounded object-contain bg-white">
                    @endif
                    <input type="file" wire:model="logo" accept="image/png,image/jpeg,image/webp" class="text-sm text-slate-400">
                </div>
                <x-admin.error :messages="$errors->get('logo')" />
            </div>
            <div class="flex items-center gap-2">
                <input type="checkbox" wire:model="is_active" id="site_is_active" class="rounded border-slate-600 bg-slate-800 text-sky-500 focus:ring-sky-500">
                <label for="site_is_active" class="text-sm text-slate-300">Active</label>
            </div>
        </div>

        <x-slot:footer>
            <x-admin.button-secondary wire:click="closeModal">Cancel</x-admin.button-secondary>
            <x-admin.button-primary wire:click="save">Save</x-admin.button-primary>
        </x-slot:footer>
    </x-admin.modal>
    {{-- What to type on the router so unpaid customers can reach the portal, and land on it. --}}
    <x-admin.modal :show="(bool) $setupSite" :title="'Router setup: '.$setupSite?->name" close="$set('setupId', null)" maxWidth="2xl">
        @if ($setupSite)
            @php $portal = \App\Models\Tenant::current()->portalUrl().'?site='.$setupSite->radius_nas_ip; @endphp
            <div class="space-y-4 text-sm" x-data="{ copy(t) { navigator.clipboard.writeText(t) } }">
                <div>
                    <p class="skeuo-engraved mb-1.5">1. Portal address (where the router sends new customers)</p>
                    <code class="skeuo-lcd block !py-2 break-all">{{ $portal }}</code>
                </div>
                <div>
                    <p class="skeuo-engraved mb-1.5">2. Walled garden: let unpaid customers reach only this host</p>
                    @if ($setupSite->device_vendor === 'mikrotik')
                        @php $mt = "/ip hotspot walled-garden add dst-host={$portalHost} comment=\"WiFi portal\"\n/ip hotspot walled-garden ip add dst-host={$portalHost} action=accept comment=\"WiFi portal (HTTPS)\""; @endphp
                        <pre class="skeuo-well p-3 text-xs whitespace-pre-wrap break-all text-emerald-300">{{ $mt }}</pre>
                        <button type="button" @click="copy(@js($mt))" class="skeuo-btn skeuo-btn-steel !py-1 !text-xs mt-2">Copy</button>
                        <p class="text-xs text-slate-500 mt-2">The second line is needed for HTTPS: MikroTik can only see the host name of plain HTTP requests.</p>
                    @else
                        <p class="text-slate-300">In the {{ ucfirst($setupSite->device_vendor) }} controller, add <code class="text-emerald-300">{{ $portalHost }}</code> to the pre-authentication access / walled garden / allowed hosts list of this site's portal.</p>
                    @endif
                </div>
                <div>
                    <p class="skeuo-engraved mb-1.5">3. Send customers to the portal</p>
                    @if ($setupSite->device_vendor === 'mikrotik')
                        @php $html = '<meta http-equiv="refresh" content="0; url='.$portal.'">'; @endphp
                        <p class="text-slate-300 mb-1.5">In the hotspot's <code>login.html</code> (Files > hotspot), replace the page body with:</p>
                        <pre class="skeuo-well p-3 text-xs whitespace-pre-wrap break-all text-emerald-300">{{ $html }}</pre>
                        <button type="button" @click="copy(@js($html))" class="skeuo-btn skeuo-btn-steel !py-1 !text-xs mt-2">Copy</button>
                    @else
                        <p class="text-slate-300">Set the site's <strong>external portal URL</strong> to the address in step 1.</p>
                    @endif
                </div>
                <div>
                    <p class="skeuo-engraved mb-1.5">4. RADIUS</p>
                    <p class="text-slate-300">Server: this platform's RADIUS host, ports 1812/1813, secret: the shared secret saved on this site.
                        @if ($setupSite->device_vendor === 'mikrotik') To kick off customers the moment their time ends: <code class="text-emerald-300">/radius incoming set accept=yes port=3799</code> @endif
                    </p>
                </div>
                <p class="text-xs text-slate-500">Test from a phone that has not paid: open any http:// site. You should land on the portal and see your plans, nothing else should load.</p>
            </div>
        @endif
        <x-slot:footer>
            <x-admin.button-secondary wire:click="$set('setupId', null)">Close</x-admin.button-secondary>
        </x-slot:footer>
    </x-admin.modal>
</div>
