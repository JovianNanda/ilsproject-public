@props([
    'type' => 'info',
    'dismissible' => true,
])

@php
    $classes = match ($type) {
        'success' => 'alert alert-success',
        'danger' => 'alert alert-danger',
        default => 'alert alert-info',
    };
@endphp

<div {{ $attributes->merge(['class' => $classes, 'role' => 'alert']) }}>
    <div>{{ $slot }}</div>
    @if ($dismissible)
        <button type="button" class="alert-close" data-dismiss-alert aria-label="{{ __('ui.dialog.dismiss') }}">&times;</button>
    @endif
</div>
