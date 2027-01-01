@props(['rating'])
<span class="review-score" role="img" aria-label="{{ __(':rating out of 5 stars', ['rating' => $rating]) }}">
    <span aria-hidden="true">@for($star = 1; $star <= 5; $star++){{ $star <= $rating ? '★' : '☆' }}@endfor</span>
</span>
