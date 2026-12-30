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
<body class="cms-shell">
<a class="skip-link" href="#main">{{ __('Skip to content') }}</a>
<aside class="desktop-sidebar">@include('components.workspace-navigation')</aside>
<dialog id="workspace-menu" class="workspace-drawer" aria-labelledby="workspace-menu-title"><div class="drawer-heading"><span id="workspace-menu-title">{{ __('Navigation') }}</span><button type="button" data-close-menu aria-label="{{ __('Close menu') }}" autofocus><x-icon name="xmark" /></button></div>@include('components.workspace-navigation')</dialog>
<div class="workspace-body">
<header class="workspace-header">
    <div class="workspace-context"><button class="mobile-menu-button" type="button" data-open-menu aria-controls="workspace-menu" aria-haspopup="dialog"><x-icon name="bars" /> <span>{{ __('Menu') }}</span></button><span class="context-label">{{ __('Workspace') }}</span><span class="context-divider">/</span><span>@yield('title', __('Dashboard'))</span></div>
    <div class="header-tools"><a class="shop-shortcut" href="{{ route('customer.shop') }}"><x-icon name="store" /><span>{{ __('View shop') }}</span></a>@include('components.account-menu')</div>
    @if($hasWorkspaceMode)
        <div class="workspace-mode-switch" role="group" aria-label="{{ __('Workspace display') }}" data-workspace-mode-switch hidden>
            <button type="button" data-workspace-mode-choice="simple" aria-pressed="false">{{ __('Easy mode') }}</button>
            <button type="button" data-workspace-mode-choice="full" aria-pressed="false">{{ __('Full mode') }}</button>
        </div>
    @endif
</header>
<main id="main" class="cms-content" tabindex="-1">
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
