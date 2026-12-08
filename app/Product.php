<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    protected $fillable = [
        'category_id',
        'sku',
        'name',
        'price',
        'image',
        'qty',
        'unit',
        'reorder_level',
    ];

    protected $hidden = ['created_at', 'updated_at'];

    protected $casts = [
        'price' => 'integer',
        'qty' => 'integer',
        'reorder_level' => 'integer',
    ];

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function stockMovements()
    {
        return $this->hasMany(StockMovement::class)->orderByDesc('occurred_at')->orderByDesc('id');
    }

    public function purchases()
    {
        return $this->hasMany(Purchase::class);
    }

    public function outgoing()
    {
        return $this->hasMany(OutgoingProduct::class);
    }

    public function stockStatus(): string
    {
        if ($this->qty <= 0) {
            return 'out';
        }
        if ($this->qty <= ($this->reorder_level ?? 5)) {
            return 'low';
        }

        return 'in';
    }
}
