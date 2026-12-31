data-confirm-title="{{ $prompt }}" data-confirm-button-label="{{ $actionLabel }}"
data-confirm-record="{{ $recordName ?? '' }}" data-confirm-detail="{{ $detail ?? '' }}"
data-confirm-tone="{{ $tone ?? 'danger' }}"
onsubmit="return document.body.hasAttribute('data-confirmation-enhanced') || window.confirm(this.dataset.confirmTitle)"
