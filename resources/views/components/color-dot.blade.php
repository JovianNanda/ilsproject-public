@props([
    'hex' => '#78716c',
    'name',
])

<span class="color-pill">
    <span class="color-dot" style="background-color: {{ $hex ?: '#78716c' }};" aria-hidden="true"></span>
    <span>{{ $name }}</span>
</span>
