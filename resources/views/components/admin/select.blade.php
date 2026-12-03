@props(['disabled' => false])

<select @disabled($disabled) {{ $attributes->merge(['class' => 'skeuo-well w-full px-3 py-2 text-sm disabled:opacity-50']) }}>
    {{ $slot }}
</select>
