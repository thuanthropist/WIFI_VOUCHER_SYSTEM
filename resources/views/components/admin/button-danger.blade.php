@props(['type' => 'button'])

<button type="{{ $type }}" {{ $attributes->merge(['class' => 'skeuo-btn skeuo-btn-danger']) }}>
    {{ $slot }}
</button>
