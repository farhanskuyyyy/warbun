<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Order extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'request_key', 'service_fee', 'checkout_snapshot',
        'order_number', 'customer_id', 'subtotal', 'discount', 'tax',
        'shipping_cost', 'total', 'status', 'payment_status',
        'fulfillment_type', 'shipping_address', 'notes',
        'shipping_latitude', 'shipping_longitude',
    ];

    protected $casts = [
        'service_fee' => 'decimal:2', 'checkout_snapshot' => 'array',
        'shipping_latitude' => 'decimal:7',
        'shipping_longitude' => 'decimal:7',
        'subtotal' => 'decimal:2',
        'discount' => 'decimal:2',
        'tax' => 'decimal:2',
        'shipping_cost' => 'decimal:2',
        'total' => 'decimal:2',
    ];

    public function customer()
    {
        return $this->belongsTo(Customer::class)->withTrashed();
    }

    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function refunds()
    {
        return $this->morphMany(Refund::class, 'refundable');
    }

    public function review()
    {
        return $this->hasOne(OrderReview::class);
    }

    public function payments()
    {
        return $this->morphMany(Payment::class, 'payable');
    }

    public function generateOrderNumber()
    {
        return 'ORD-'.date('Ymd').'-'.str_pad(self::whereDate('created_at', today())->count() + 1, 5, '0', STR_PAD_LEFT);
    }
}
