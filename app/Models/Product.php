<?php

namespace App\Models;

use App\Domain\Cart\Cart;
use App\Exceptions\InsufficientStockException;
use App\Exceptions\PosException;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * ENCAPSULATION
 * The protected invariant: stock on hand is never negative.
 *  - "stock" is NOT mass-assignable (not in $fillable).
 *  - The only ways to change it are decreaseStock() and increaseStock(),
 *    which validate first.
 *  - Even a direct `$product->stock = -3` is stopped by the setter below.
 */
class Product extends Model
{
    use SoftDeletes;

    /** Note: 'stock' is deliberately missing. */
    protected $fillable = ['category_id', 'sku', 'name', 'unit', 'price', 'reorder_level', 'is_active'];

    protected function casts(): array
    {
        return [
            'price' => 'float',
            'reorder_level' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    protected function stock(): Attribute
    {
        return Attribute::make(
            get: fn ($value) => (int) $value,
            set: function ($value) {
                if ((int) $value < 0) {
                    throw new InsufficientStockException('STOCK CANNOT BE NEGATIVE');
                }

                return (int) $value;
            },
        );
    }

    // ----- controlled stock changes -----

    public function decreaseStock(int $qty): void
    {
        if ($qty <= 0) {
            throw new PosException('QUANTITY MUST BE POSITIVE');
        }
        if ($qty > $this->stock) {
            throw new InsufficientStockException("INSUFFICIENT STOCK: {$this->name} [{$this->sku}] — only {$this->stock} left");
        }
        $this->stock = $this->stock - $qty;
    }

    public function increaseStock(int $qty): void
    {
        if ($qty <= 0) {
            throw new PosException('QUANTITY MUST BE POSITIVE');
        }
        $this->stock = $this->stock + $qty;
    }

    // ----- availability helpers -----

    /** Shelf stock minus what is already on the register. */
    public function availableFor(Cart $cart): int
    {
        return max(0, $this->stock - $cart->qty($this->id));
    }

    public function isLow(?int $available = null): bool
    {
        return ($available ?? $this->stock) <= $this->reorder_level;
    }

    /** @return 'out'|'low'|'ok' */
    public function stockStatus(?int $available = null): string
    {
        $available ??= $this->stock;

        return $available <= 0 ? 'out' : ($this->isLow($available) ? 'low' : 'ok');
    }

    // ----- relations & scopes -----

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function movements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeLowStock($query)
    {
        return $query->whereColumn('stock', '<=', 'reorder_level');
    }

    public function scopeSearch($query, ?string $term)
    {
        if ($term === null || $term === '') {
            return $query;
        }
        $like = '%' . addcslashes($term, '%_\\') . '%';

        return $query->where(fn ($q) => $q->where('name', 'like', $like)->orWhere('sku', 'like', $like));
    }

    /** Look up an active product by the code the cashier scanned or keyed in (the SKU doubles as the PLU/UPC). */
    public static function findByCode(string $code): ?self
    {
        $code = trim($code);

        return $code === '' ? null : static::query()->active()->where('sku', $code)->first();
    }

    public static function lowStockCount(): int
    {
        return static::query()->active()->lowStock()->count();
    }
}
