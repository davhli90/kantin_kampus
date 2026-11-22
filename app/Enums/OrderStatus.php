<?php

namespace App\Enums;

enum OrderStatus: string
{
    case Pending = 'pending';
    case Paid = 'paid';
    case Confirmed = 'confirmed';
    case Preparing = 'preparing';
    case Ready = 'ready';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pending',
            self::Paid => 'Paid',
            self::Confirmed => 'Confirmed',
            self::Preparing => 'Preparing',
            self::Ready => 'Ready',
            self::Completed => 'Completed',
            self::Cancelled => 'Cancelled',
        };
    }

    /**
     * Determine whether the vendor is allowed to cancel the order in this status.
     */
    public function vendorCanCancel(): bool
    {
        return in_array($this, [self::Pending, self::Paid, self::Confirmed], true);
    }

    public function labelColor(): string
    {
        return match ($this) {
            self::Pending => 'text-amber-600 dark:text-amber-400',
            self::Paid => 'text-sky-600 dark:text-sky-400',
            self::Confirmed => 'text-blue-600 dark:text-blue-400',
            self::Preparing => 'text-orange-600 dark:text-orange-400',
            self::Ready => 'text-emerald-600 dark:text-emerald-400',
            self::Completed => 'text-emerald-600 dark:text-emerald-400',
            self::Cancelled => 'text-red-600 dark:text-red-400',
        };
    }
}
