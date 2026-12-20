@props([
    'title',
    'subtitle' => null,
])

<section {{ $attributes->merge(['class' => 'section-card']) }}>
    <div class="section-card-header">
        <div>
            <h2 class="section-card-title">{{ $title }}</h2>
            @if ($subtitle)
                <p class="section-card-subtitle">{{ $subtitle }}</p>
            @endif
        </div>
        @isset($actions)
            <div>{{ $actions }}</div>
        @endisset
    </div>
    <div class="section-card-body">
        {{ $slot }}
    </div>
</section>
