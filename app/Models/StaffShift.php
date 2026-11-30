<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StaffShift extends Model
{
    protected $fillable = [
        'user_id',
        'register_no',
        'opening_cash',
        'closing_cash',
        'clocked_in_at',
        'clocked_out_at',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'opening_cash' => 'decimal:2',
            'closing_cash' => 'decimal:2',
            'clocked_in_at' => 'datetime',
            'clocked_out_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function sales(): HasMany
    {
        return $this->hasMany(Sale::class, 'user_id', 'user_id')
            ->where('created_at', '>=', $this->clocked_in_at)
            ->when($this->clocked_out_at, fn ($q) => $q->where('created_at', '<=', $this->clocked_out_at));
    }

    public function isActive(): bool
    {
        return is_null($this->clocked_out_at);
    }
}