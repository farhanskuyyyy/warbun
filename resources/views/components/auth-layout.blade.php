@props(['title' => __('Login')])
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>@include('components.theme-init')
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Warbun · {{ $title }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="auth-shell">
    <a class="skip-link" href="#main">{{ __('Skip to content') }}</a>
    @include('components.store-header')
    <main id="main" class="auth-main" tabindex="-1">
        <section class="auth-story" aria-label="{{ __('Warbun') }}">
            <h2>{{ __('Everyday shopping, a little easier.') }}</h2>
            <p class="auth-story-description">{{ __('Pickup or delivery. Your choice.') }}</p>
            <x-storefront-illustration />
        </section>
        <section class="auth-form-section" aria-label="{{ $title }}">
            <div class="auth-form-container">
                @include('components.feedback')
                @if(session('status'))<p class="auth-session-status" role="status">{{ session('status') === 'verification-link-sent' ? __('A new verification link has been sent to the email address you provided during registration.') : __(session('status')) }}</p>@endif
                {{ $slot }}
            </div>
        </section>
    </main>
    <footer class="auth-footer"><span>© {{ date('Y') }} Warbun</span></footer>
</body></html>
