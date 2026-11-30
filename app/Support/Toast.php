<?php

namespace App\Support;

/**
 * Queue a toast message for the next page render.
 * $type: scan | warning | error     $beep: scan | error | null
 */
final class Toast
{
    public static function add(string $message, string $type = 'scan', ?string $beep = null): void
    {
        session()->push('toasts', ['msg' => $message, 'type' => $type, 'beep' => $beep]);
    }

    public static function ok(string $message): void
    {
        self::add($message, 'scan', 'scan');
    }

    public static function warn(string $message): void
    {
        self::add($message, 'warning', 'error');
    }

    public static function error(string $message): void
    {
        self::add($message, 'error', 'error');
    }
}
