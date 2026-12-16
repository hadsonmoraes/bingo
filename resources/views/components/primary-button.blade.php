@props([
    'variant' => 'primary',
    'size' => 'default',
    'href' => null,
])

@php
    $base = 'inline-flex items-center justify-center rounded-xl font-semibold cursor-pointer transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 disabled:pointer-events-none disabled:opacity-50';

    $variants = [
        'primary' => 'bg-amber-400 text-slate-900 hover:bg-amber-300 focus-visible:ring-amber-500',
        'secondary' => 'border border-slate-300 bg-white text-slate-700 hover:bg-slate-50 hover:border-slate-400 focus-visible:ring-slate-400',
        'danger' => 'bg-red-600 text-white hover:bg-red-700 focus-visible:ring-red-500',
        'ghost' => 'text-slate-600 hover:text-slate-900 hover:bg-slate-100 focus-visible:ring-slate-400',
    ];

    $sizes = [
        'sm' => 'px-3 py-1.5 text-xs',
        'default' => 'px-4 py-2 text-sm',
        'lg' => 'px-6 py-3 text-sm',
    ];

    $variantClass = isset($variants[$variant]) ? $variants[$variant] : $variants['primary'];
    $sizeClass = isset($sizes[$size]) ? $sizes[$size] : $sizes['default'];
    $classes = $base . ' ' . $variantClass . ' ' . $sizeClass;
@endphp

@if ($href)
    <a {{ $attributes->merge(['href' => $href, 'class' => $classes]) }}>
        {{ $slot }}
    </a>
@else
    <button {{ $attributes->merge(['class' => $classes]) }}>
        {{ $slot }}
    </button>
@endif
