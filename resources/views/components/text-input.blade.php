@props(['disabled' => false])

<input @disabled($disabled) {{ $attributes->merge(['class' => 'skeuo-field px-3 py-2']) }}>
