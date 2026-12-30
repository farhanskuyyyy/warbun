@php
    $review = session('show_shift_review') ? session('pos_shift_review') : null;
    $review = ($review['summary']['shift_id'] ?? null) === $activeShift->id ? $review : null;
    $error = $errors->first('closing_cash') ?: $errors->first('shift_review') ?: $errors->first('shift_notes');
@endphp

<details class="panel pos-shift" @if($review || $error) open @endif>
    <summary>
        <span><strong>{{ __('Active Shift') }}</strong> <time datetime="{{ $activeShift->opened_at->toAtomString() }}">{{ $activeShift->opened_at->translatedFormat('d M Y H:i') }}</time></span>
        <span class="pos-shift-action">{{ __('Close Shift') }}</span>
    </summary>
    <form action="{{ route('pos.close-shift') }}" method="POST" class="pos-close-shift" data-pos-close-shift
        data-review-error="{{ __('Could not load the cash summary. Check your connection and try again.') }}"
        data-close-error="{{ __('Could not confirm the shift closure. Check the shift status before trying again.') }}"
        data-loading="{{ __('Checking cash summary…') }}" data-closing="{{ __('Closing shift…') }}">
        @csrf
        <input type="hidden" name="shift_id" value="{{ $activeShift->id }}">
        <div class="pos-close-shift-count">
            <label class="field" for="pos-shift-cash">{{ __('Cash counted (Rp)') }}
                <input id="pos-shift-cash" name="closing_cash" type="number" min="0" max="999999999999.99" step="0.01" inputmode="decimal"
                    value="{{ old('closing_cash') }}" aria-describedby="pos-shift-cash-help" required>
            </label>
            <p id="pos-shift-cash-help">{{ __('Count the cash in the drawer at the end of the shift.') }}</p>
        </div>
        <p class="pos-scan-state is-error" role="alert" data-pos-shift-error tabindex="-1" @if(!$error) hidden @endif>{{ $error }}</p>
        <div class="pos-close-shift-result" data-pos-shift-result @if(!$review) hidden @endif>
            @if($review)
                @include('pos.shift-cash-review', $review)
            @endif
        </div>
        <label class="field pos-close-shift-note" for="pos-shift-note" data-pos-shift-note @if(!$review) hidden @endif>{{ __('Variance note (optional)') }}
            <textarea id="pos-shift-note" name="shift_notes" rows="2" maxlength="500">{{ old('shift_notes') }}</textarea>
        </label>
        <div class="pos-close-shift-actions">
            <button type="submit" class="button-primary" data-pos-shift-preview formaction="{{ route('pos.close-shift.preview') }}">{{ __('Review cash count') }}</button>
            <button type="submit" class="button-primary" data-pos-shift-confirm @if(!$review) hidden disabled @endif>{{ __('Confirm shift closure') }}</button>
            <button type="button" class="button-secondary" data-pos-shift-cancel hidden>{{ __('Cancel') }}</button>
        </div>
    </form>
</details>
