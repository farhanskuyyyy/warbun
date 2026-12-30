<!DOCTYPE html>
@php
    $workspaceUser = auth()->user();
    $workspaceTasks = \App\Support\WorkspaceTasks::for($workspaceUser);
    $hasWorkspaceMode = $workspaceUser->can('dashboard.view') || $workspaceTasks;
@endphp
<html lang="{{ app()->getLocale() }}" @if($hasWorkspaceMode) data-workspace-preference="warbun_workspace_mode_{{ $workspaceUser->id }}" @endif>
<head>
    @include('components.theme-init')
    @if($hasWorkspaceMode)
        <script>
            (() => {
                const page = document.documentElement;
                let mode;
                try { mode = localStorage.getItem(page.dataset.workspacePreference); } catch {}
                page.dataset.workspaceMode = ['simple', 'full'].includes(mode) ? mode : @js($workspaceUser->hasRole('cashier') && !$workspaceUser->can('reports.staff') ? 'simple' : 'full');
            })();
        </script>
    @endif
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="csrf-token" content="{{ csrf_token() }}"><title>Warbun · @yield('title', __('Dashboard'))</title>@vite(['resources/css/app.css','resources/js/app.js'])
</head>
<body class="cms-shell" data-workspace-account="{{ $workspaceUser->id }}">
<a class="skip-link" href="#main">{{ __('Skip to content') }}</a>
<aside class="desktop-sidebar">@include('components.workspace-navigation')</aside>
<dialog id="workspace-menu" class="workspace-drawer" aria-labelledby="workspace-menu-title"><div class="drawer-heading"><span id="workspace-menu-title">{{ __('Navigation') }}</span><button type="button" data-close-menu aria-label="{{ __('Close menu') }}" autofocus><x-icon name="xmark" /></button></div>@include('components.workspace-navigation')</dialog>
<div class="workspace-body">
<header class="workspace-header">
    <div class="workspace-context"><button class="mobile-menu-button" type="button" data-open-menu aria-controls="workspace-menu" aria-haspopup="dialog"><x-icon name="bars" /> <span>{{ __('Menu') }}</span></button><span class="context-label">{{ __('Workspace') }}</span><span class="context-divider">/</span><span data-workspace-title>@yield('title', __('Dashboard'))</span></div>
    <div class="header-tools">
        <a class="shop-shortcut" href="{{ route('customer.shop') }}"><x-icon name="store" /><span>{{ __('View shop') }}</span></a>
        @if($hasWorkspaceMode)
            @include('components.workspace-mode-switch')
        @endif
        @include('components.account-menu', ['workspaceShopLink' => $hasWorkspaceMode])
    </div>
</header>
<div class="workspace-toast no-print" data-workspace-toast hidden>
    <span class="workspace-toast-icon"><x-icon name="check" /></span>
    <p data-workspace-toast-text></p>
    <button type="button" data-workspace-toast-close aria-label="{{ __('Dismiss notification') }}"><x-icon name="xmark" /></button>
</div>
<p class="sr-only" role="status" aria-atomic="true" data-workspace-toast-announcement></p>
<div class="workspace-request" data-workspace-request hidden
    data-loading="{{ __('Loading page…') }}" data-saving="{{ __('Saving…') }}"
    data-failed="{{ __('Could not load the page. Try again.') }}"
    data-uncertain="{{ __('Could not confirm this change. Check the latest data before submitting again.') }}"
    data-expired="{{ __('Your session expired. Sign in again before submitting.') }}"
    data-forbidden="{{ __('Your account cannot perform this action.') }}"
    data-unavailable="{{ __('This page or record is no longer available.') }}">
    <p role="status" aria-live="polite" tabindex="-1" data-workspace-request-message></p>
    <button type="button" class="button-secondary" data-workspace-recheck hidden>{{ __('Check latest data') }}</button>
</div>
<main id="main" class="cms-content" tabindex="-1" data-workspace-page>
    <div class="page-heading">
        <h1>@if(isset($header)){{ $header }}@else @yield('header', __('Dashboard')) @endif</h1>
        @yield('heading-actions')
    </div>
    @include('components.feedback')
    @if(isset($slot)){{ $slot }}@else @yield('content') @endif
</main>
<footer class="workspace-footer"><span>Warbun · {{ __('Workspace') }}</span><a href="{{ route('customer.shop') }}">{{ __('Browse products') }} ↗</a></footer>
</div>@stack('scripts')
</body></html>
