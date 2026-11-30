<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    protected $fillable = ['sale_id', 'method', 'amount_due', 'amount_tendered', 'change_due', 'reference', 'status'];

    protected function casts(): array
    {
        return ['amount_due' => 'float', 'amount_tendered' => 'float', 'change_due' => 'float'];
    }

    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class);
    }
}
