<details class="workspace-mode-switch" data-workspace-mode-switch hidden>
    <summary aria-controls="workspace-mode-options">
        <x-icon name="layer-group" class="workspace-mode-trigger-icon" />
        <span class="workspace-simple-only">{{ __('Easy mode') }}</span>
        <span class="workspace-full-only">{{ __('Full mode') }}</span>
        <x-icon name="chevron-down" class="workspace-mode-chevron" />
    </summary>
    <div class="workspace-mode-popover" id="workspace-mode-options" role="group" aria-label="{{ __('Workspace display') }}">
        <button type="button" data-workspace-mode-choice="simple" aria-pressed="false"
            aria-labelledby="workspace-mode-simple-label" aria-describedby="workspace-mode-simple-help">
            <span class="workspace-mode-option-icon"><x-icon name="cash-register" /></span>
            <span><strong id="workspace-mode-simple-label">{{ __('Easy mode') }}</strong><small id="workspace-mode-simple-help">{{ __('Large shortcuts for daily tasks.') }}</small></span>
            <x-icon name="check" class="workspace-mode-check" />
        </button>
        <button type="button" data-workspace-mode-choice="full" aria-pressed="false"
            aria-labelledby="workspace-mode-full-label" aria-describedby="workspace-mode-full-help">
            <span class="workspace-mode-option-icon"><x-icon name="layer-group" /></span>
            <span><strong id="workspace-mode-full-label">{{ __('Full mode') }}</strong><small id="workspace-mode-full-help">{{ __('All menus and reports your account can access.') }}</small></span>
            <x-icon name="check" class="workspace-mode-check" />
        </button>
    </div>
</details>
