@props(['title' => __('Login'), 'heading' => null, 'description' => null, 'inlineErrors' => []])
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
        <figure class="auth-story">
            <x-storefront-illustration />
            <figcaption>{{ __('Pickup or delivery. Your choice.') }}</figcaption>
        </figure>
        <section class="auth-form-section" @if($heading) aria-labelledby="auth-heading" @else aria-label="{{ $title }}" @endif>
            <div class="auth-form-container">
                @if($heading)
                    <header class="auth-form-header">
                        <h1 id="auth-heading">{{ $heading }}</h1>
                        @if($description)<p class="auth-form-description">{{ $description }}</p>@endif
                    </header>
                @endif
                @include('components.feedback', ['inlineErrors' => $inlineErrors])
                @if(session('status'))
                    <p class="auth-session-status" role="status">{{ session('status') === 'verification-link-sent' ? __('A new verification link has been sent to the email address you provided during registration.') : __(session('status')) }}</p>
                @endif
                {{ $slot }}
            </div>
        </section>
    </main>
</body></html>
