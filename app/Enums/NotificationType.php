<?php

namespace App\Enums;

enum NotificationType: string
{
    case OrderConfirmed = 'order_confirmed';
    case OrderStarted = 'order_started';
    case OrderReady = 'order_ready';
    case OrderCompleted = 'order_completed';
    case OrderCancelled = 'order_cancelled';

    public function label(): string
    {
        return match ($this) {
            self::OrderConfirmed => 'Pesanan dikonfirmasi',
            self::OrderStarted => 'Pesanan mulai diproses',
            self::OrderReady => 'Pesanan siap diambil',
            self::OrderCompleted => 'Pesanan selesai',
            self::OrderCancelled => 'Pesanan dibatalkan',
        };
    }
}
