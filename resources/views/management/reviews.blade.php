@extends('layouts.app')
@section('title', __('Customer reviews'))
@section('header', __('Customer reviews'))
@section('heading-actions')
    <a class="button-secondary record-heading-action" href="{{ route('settings.index') }}">{{ __('Store settings') }}</a>
@endsection

@section('content')
<div class="record-table-frame">
    <table class="record-table" aria-label="{{ __('Customer reviews') }}">
        <thead><tr><th scope="col">{{ __('Order') }}</th><th scope="col">{{ __('Review') }}</th><th scope="col">{{ __('Status') }}</th><th scope="col">{{ __('Actions') }}</th></tr></thead>
        <tbody>
            @forelse($reviews as $review)
                <tr>
                    <td>{{ $review->order?->order_number ?? '—' }}<div class="record-reference">{{ $review->created_at->translatedFormat('d M Y') }}</div></td>
                    <td><x-review-score :rating="$review->rating" /><p class="review-comment">{{ $review->comment }}</p></td>
                    <td>{{ $review->published_at ? __('Published') : __('Unpublished') }}</td>
                    <td>@can('settings.update')
                        <form action="{{ route('settings.reviews.update', $review) }}" method="POST">
                            @csrf
                            <input type="hidden" name="published" value="{{ $review->published_at ? 0 : 1 }}">
                            <button type="submit" class="button-secondary">{{ $review->published_at ? __('Hide review') : __('Publish review') }}</button>
                        </form>
                    @endcan</td>
                </tr>
            @empty
                <tr><td colspan="4" class="record-empty">{{ __('No customer reviews yet.') }}</td></tr>
            @endforelse
        </tbody>
    </table>
    {{ $reviews->links() }}
</div>
@endsection
