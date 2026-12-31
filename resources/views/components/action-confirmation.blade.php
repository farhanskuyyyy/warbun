<dialog id="action-confirmation" class="warbun-dialog form-dialog action-confirmation"
    aria-labelledby="action-confirmation-title" aria-describedby="action-confirmation-context">
    <x-dialog-heading title="" title-id="action-confirmation-title" />
    <div id="action-confirmation-context" class="dialog-content confirmation-context">
        <strong data-confirm-record></strong>
        <p data-confirm-detail></p>
        <dl data-confirm-values hidden></dl>
    </div>
    <form method="dialog" class="dialog-actions">
        <button type="submit" value="cancel" class="button-secondary" autofocus>{{ __('Cancel') }}</button>
        <button type="submit" value="confirm" class="button-primary" data-confirm-button>{{ __('Confirm') }}</button>
    </form>
</dialog>
