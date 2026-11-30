<?php

namespace App\Policies;

use App\Models\Sale;
use App\Models\User;

class SalePolicy
{
    public function viewAny(User $user): bool
    {
        return true;   // the list itself is filtered to the cashier's own sales in SaleController
    }

    /** Admins see every sale; a cashier only sees their own. */
    public function view(User $user, Sale $sale): bool
    {
        return $user->isAdmin() || $sale->user_id === $user->id;
    }

    /** Controlled cancellation: admins only. */
    public function void(User $user, Sale $sale): bool
    {
        return $user->isAdmin();
    }
}
