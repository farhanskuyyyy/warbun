<button type="button" class="theme-toggle{{ ($inMenu ?? false) ? ' theme-toggle-menu' : '' }}" data-theme-toggle aria-label="{{ __('Dark mode') }}" aria-pressed="false"><svg class="theme-moon" width="20" height="20" viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M21 13a9 9 0 1 1-10-10 7 7 0 0 0 10 10Z"/></svg><svg class="theme-sun" width="20" height="20" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="4" fill="currentColor"/><path d="M12 1v3m0 16v3M1 12h3m16 0h3M4 4l2 2m12 12 2 2M4 20l2-2M18 6l2-2" stroke="currentColor" stroke-width="2"/></svg>
    @if($inMenu ?? false)
        <span>{{ __('Dark mode') }}</span>
        <span class="theme-switch" aria-hidden="true"></span>
    @endif
</button>
