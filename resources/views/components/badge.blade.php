@props([
    'variant' => 'neutral',
])

@php
    $classes = match ($variant) {
        'accent' => 'badge badge-accent',
        'success' => 'badge badge-success',
        'warning' => 'badge badge-warning',
        'danger' => 'badge badge-danger',
        'info' => 'badge badge-info',
        'soon' => 'badge badge-soon',
        default => 'badge badge-neutral',
    };
@endphp

<span {{ $attributes->merge(['class' => $classes]) }}>
    {{ $slot }}
</span>
