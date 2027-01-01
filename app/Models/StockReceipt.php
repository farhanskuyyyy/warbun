<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StockReceipt extends Model
{
    protected $fillable = ['user_id', 'request_key', 'payload_hash', 'supplier_id', 'supplier_name', 'supplier_reference', 'notes'];

    protected $hidden = ['request_key', 'payload_hash'];

    public function movements()
    {
        return $this->hasMany(InventoryTransaction::class, 'source_id')->where('source_type', 'receipt');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
