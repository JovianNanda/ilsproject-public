@php
    $currentLocale = app()->getLocale();
@endphp

<div class="locale-switch" role="group" aria-label="Language switcher">
    <form method="POST" action="{{ route('locale.update') }}">
        @csrf
        <input type="hidden" name="locale" value="en">
        <button type="submit" class="locale-btn {{ $currentLocale === 'en' ? 'is-active' : '' }}" aria-pressed="{{ $currentLocale === 'en' ? 'true' : 'false' }}">
            EN
        </button>
    </form>
    <form method="POST" action="{{ route('locale.update') }}">
        @csrf
        <input type="hidden" name="locale" value="id">
        <button type="submit" class="locale-btn {{ $currentLocale === 'id' ? 'is-active' : '' }}" aria-pressed="{{ $currentLocale === 'id' ? 'true' : 'false' }}">
            ID
        </button>
    </form>
</div>
