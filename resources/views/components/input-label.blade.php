@props(['value'])

<label {{ $attributes->merge(['class' => 'block font-semibold text-xs uppercase tracking-wider text-stone-600 [text-shadow:0_1px_0_#fff]']) }}>
    {{ $value ?? $slot }}
</label>
