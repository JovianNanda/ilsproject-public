@props([
    'title',
    'message',
])

<div {{ $attributes->merge(['class' => 'empty-state']) }}>
    <h3 class="empty-state-title">{{ $title }}</h3>
    <p class="empty-state-text">{{ $message }}</p>
</div>
