<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Order;
use App\Models\OrderReview;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderReviewController extends Controller
{
    public function store(Request $request, Order $order)
    {
        abort_unless($request->user()->is_active && $order->customer?->user_id === $request->user()->id, 403);
        $data = $request->validate([
            'rating' => 'required|integer|between:1,5',
            'comment' => 'required|string|max:400',
        ]);

        DB::transaction(function () use ($request, $order, $data) {
            $lockedOrder = Order::lockForUpdate()->findOrFail($order->id);
            abort_unless($lockedOrder->customer?->user_id === $request->user()->id, 403);
            if ($lockedOrder->status !== 'completed') {
                throw ValidationException::withMessages(['rating' => __('Reviews are available after your order is complete.')]);
            }
            $lockedOrder->review()->firstOrCreate([], $data);
        }, 3);

        return redirect()->route('customer.order.success', $order)->withFragment('order-review')
            ->with('success', __('Review received. The store will check it before it appears publicly.'));
    }

    public function index()
    {
        $reviews = OrderReview::with('order:id,order_number')
            ->orderByRaw('CASE WHEN published_at IS NULL THEN 0 ELSE 1 END')->latest('id')->paginate(15);

        return view('management.reviews', compact('reviews'));
    }

    public function update(Request $request, OrderReview $review)
    {
        $data = $request->validate(['published' => 'required|boolean']);
        DB::transaction(function () use ($review, $data) {
            $lockedReview = OrderReview::lockForUpdate()->findOrFail($review->id);
            $published = (bool) $data['published'];
            if ($published === ($lockedReview->published_at !== null)) {
                return;
            }

            $lockedReview->update(['published_at' => $published ? now() : null]);
            AuditLog::log('order.review_visibility_changed', $lockedReview, ['published' => ! $published], ['published' => $published]);
        }, 3);

        return back()->with('success', $data['published'] ? __('Review published.') : __('Review removed from the homepage.'));
    }
}
