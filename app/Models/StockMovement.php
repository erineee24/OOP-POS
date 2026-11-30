<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockMovement extends Model
{
    public const INITIAL = 'initial';
    public const RESTOCK = 'restock';
    public const SALE = 'sale';
    public const VOID_RETURN = 'void_return';

    protected $fillable = ['product_id', 'user_id', 'sale_id', 'type', 'quantity', 'stock_after', 'note'];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class);
    }
}
