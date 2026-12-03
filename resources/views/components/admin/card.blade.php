@props(['title' => null])

<div {{ $attributes->merge(['class' => 'skeuo-panel p-6']) }}>
    @if ($title)
        <div class="flex items-center justify-between mb-4 pb-3 border-b border-black/40 shadow-[0_1px_0_rgba(255,255,255,.05)]">
            <h3 class="skeuo-engraved">{{ $title }}</h3>
            @isset($actions)
                {{ $actions }}
            @endisset
        </div>
    @endif
    {{ $slot }}
</div>
