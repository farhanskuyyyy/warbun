<details class="locale-switcher">
    <summary>
        <x-icon name="language" />
        <span class="sr-only">{{ __('Language') }}:</span>
        <span>{{ app()->getLocale() === 'id' ? 'ID' : 'EN' }}</span>
        <x-icon name="chevron-down" class="locale-chevron" />
    </summary>
    <form action="{{ route('locale.update') }}" method="POST" class="locale-options">
        @csrf
        @foreach (['id' => 'Bahasa Indonesia', 'en' => 'English'] as $locale => $label)
            <button type="submit" name="locale" value="{{ $locale }}" lang="{{ $locale }}" @if(app()->getLocale() === $locale) aria-current="true" @endif>
                {{ $label }}
            </button>
        @endforeach
    </form>
</details>
