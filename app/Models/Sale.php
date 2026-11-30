<?php

namespace App\Models;

use App\Enums\SaleStatus;
use App\Exceptions\InvalidSaleTransitionException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * A sale. Its status can only change through transitionTo(), which asks
 * SaleStatus whether the move is legal — so a voided sale can never be
 * "completed" again, and a pending sale can never be voided.
 */
class Sale extends Model
{
    /** 'status' is deliberately not fillable. */
    protected $fillable = [
        'user_id', 'subtotal', 'discount_type', 'discount_value', 'discount_amount',
        'vat_enabled', 'tax', 'total',
    ];

    protected function casts(): array
    {
        return [
            'status' => SaleStatus::class,
            'subtotal' => 'float',
            'discount_value' => 'float',
            'discount_amount' => 'float',
            'tax' => 'float',
            'total' => 'float',
            'vat_enabled' => 'boolean',
            'completed_at' => 'datetime',
            'voided_at' => 'datetime',
        ];
    }

    /** Start a new sale in the Pending state. */
    public static function openFor(User $cashier, array $attributes): static
    {
        $sale = new static($attributes);
        $sale->user_id = $cashier->id;
        $sale->status = SaleStatus::Pending;

        return $sale;
    }

    public function transitionTo(SaleStatus $next): static
    {
        if (!$this->status->canTransitionTo($next)) {
            throw new InvalidSaleTransitionException(
                "A {$this->status->value} sale cannot become {$next->value}."
            );
        }
        $this->status = $next;
        if ($next === SaleStatus::Completed) {
            $this->completed_at = now();
        }
        if ($next === SaleStatus::Voided) {
            $this->voided_at = now();
        }

        return $this;
    }

    public function getTxnNoAttribute(): string
    {
        return 'CRC-' . (100100 + $this->id);
    }

    public static function nextTxnNo(): string
    {
        return 'CRC-' . (100100 + ((int) static::max('id') + 1));
    }

    public function cashier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function voidedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'voided_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(SaleItem::class);
    }

    public function payment(): HasOne
    {
        return $this->hasOne(Payment::class);
    }

    public function scopeCompleted($query)
    {
        return $query->where('status', SaleStatus::Completed->value);
    }
}
