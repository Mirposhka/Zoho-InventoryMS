<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class StockMovement extends Model
{
    protected $table = 'stock_movements';

    protected $fillable = [
        'product_id',
        'user_id',
        'type',
        'qty_change',
        'qty_before',
        'qty_after',
        'reason',
        'reference_type',
        'reference_id',
        'occurred_at',
    ];

    protected $casts = [
        'qty_change' => 'integer',
        'qty_before' => 'integer',
        'qty_after' => 'integer',
    ];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public static function record(
        int $productId,
        string $type,
        int $qtyChange,
        int $qtyBefore,
        int $qtyAfter,
        ?string $reason = null,
        ?string $referenceType = null,
        ?int $referenceId = null,
        ?string $occurredAt = null
    ): self {
        return self::create([
            'product_id' => $productId,
            'user_id' => Auth::id(),
            'type' => $type,
            'qty_change' => $qtyChange,
            'qty_before' => $qtyBefore,
            'qty_after' => $qtyAfter,
            'reason' => $reason,
            'reference_type' => $referenceType,
            'reference_id' => $referenceId,
            'occurred_at' => $occurredAt ?? now()->toDateString(),
        ]);
    }
}
