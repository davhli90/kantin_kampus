<?php

namespace App\Actions\Orders;

use App\Enums\NotificationType;
use App\Enums\OrderStatus;
use App\Models\Notification;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;

class StartProcessingAction
{
    use AuthorizesRequests;

    public function __invoke(User $user, Order $order): Order
    {
        $this->authorizeForUser($user, 'startProcessing', $order);

        $order->update(['status' => OrderStatus::Preparing]);

        Notification::createForUser($order->user, NotificationType::OrderStarted, [
            'order_id' => $order->id,
            'queue_number' => $order->queue_number,
        ]);

        return $order;
    }
}
