@props(['disabled' => false])

<input @disabled($disabled) {{ $attributes->merge(['class' => 'rounded-lg border-slate-300 text-slate-900 shadow-sm focus:border-amber-500 focus:ring-amber-500']) }}>
