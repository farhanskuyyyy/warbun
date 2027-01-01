<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrderReview extends Model
{
    protected $fillable = ['rating', 'comment', 'published_at'];

    protected $casts = ['rating' => 'integer', 'published_at' => 'datetime'];

    public function order()
    {
        return $this->belongsTo(Order::class);
    }
}
