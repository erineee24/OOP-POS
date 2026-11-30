<?php

namespace App\Enums;

/**
 * The life cycle of a sale. The ONLY legal moves are:
 *   Pending   -> Completed   (payment accepted, stock deducted)
 *   Completed -> Voided      (manager cancels; stock is returned)
 * Voided is final.
 */
enum SaleStatus: string
{
    case Pending = 'pending';
    case Completed = 'completed';
    case Voided = 'voided';

    public function canTransitionTo(self $next): bool
    {
        return match ($this) {
            self::Pending => $next === self::Completed,
            self::Completed => $next === self::Voided,
            self::Voided => false,
        };
    }

    public function label(): string
    {
        return ucfirst($this->value);
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Pending => 'bg-amber-100 text-amber-900',
            self::Completed => 'bg-emerald-100 text-emerald-800',
            self::Voided => 'bg-rose-100 text-rose-800',
        };
    }
}
