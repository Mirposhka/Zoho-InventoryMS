<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class OutgoingProduct extends Model
{
    protected $table = 'outgoing_products';

    protected $fillable = [
        'reference_no',
        'product_id',
        'customer_id',
        'qty',
        'unit_price',
        'total_price',
        'date',
        'notes',
    ];

    protected $hidden = ['created_at', 'updated_at'];

    protected $casts = [
        'qty' => 'integer',
        'unit_price' => 'integer',
        'total_price' => 'integer',
    ];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }
}
