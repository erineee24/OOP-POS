<?php

namespace App\Enums;

enum Role: string
{
    case Admin = 'admin';
    case Cashier = 'cashier';

    public function label(): string
    {
        return ucfirst($this->value);
    }
}
