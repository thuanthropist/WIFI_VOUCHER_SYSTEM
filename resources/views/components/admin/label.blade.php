@props(['value' => null])

<label {{ $attributes->merge(['class' => 'block skeuo-engraved mb-1.5']) }}>
    {{ $value ?? $slot }}
</label>
