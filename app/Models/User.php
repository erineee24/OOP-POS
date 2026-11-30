<?php

namespace App\Models;

use App\Enums\Role;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = ['name', 'email', 'employee_id', 'password', 'role', 'is_active'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'role' => Role::class,
            'is_active' => 'boolean',
        ];
    }

    public function sales(): HasMany
    {
        return $this->hasMany(Sale::class);
    }

    public function shifts(): HasMany
    {
        return $this->hasMany(StaffShift::class);
    }

    public function activeShift(): HasOne
    {
        return $this->hasOne(StaffShift::class)->whereNull('clocked_out_at')->latestOfMany('clocked_in_at');
    }

    public function isAdmin(): bool
    {
        return $this->role === Role::Admin;
    }

    public function isCashier(): bool
    {
        return $this->role === Role::Cashier;
    }

    /** What the register header shows: "C. REYES • ID: 88412". */
    public function operatorLabel(): string
    {
        return strtoupper($this->name) . ($this->employee_id ? ' • ID: ' . $this->employee_id : '');
    }

    public function scopeSearch($query, ?string $term)
    {
        if ($term === null || $term === '') {
            return $query;
        }
        $like = '%' . addcslashes($term, '%_\\') . '%';

        return $query->where(fn ($q) => $q->where('name', 'like', $like)
            ->orWhere('email', 'like', $like)
            ->orWhere('employee_id', 'like', $like));
    }
}