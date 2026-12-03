@props(['disabled' => false])

<input @disabled($disabled) {{ $attributes->merge(['class' => 'skeuo-well w-full px-3 py-2 text-sm placeholder-slate-500 disabled:opacity-50']) }}>
