<?php

namespace App\Actions\Orders;

use App\Enums\NotificationType;
use App\Enums\OrderStatus;
use App\Enums\StockMovementType;
use App\Models\Notification;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\DB;

class CancelOrderAction
{
    use AuthorizesRequests;

    public function __invoke(User $user, Order $order): Order
    {
        $this->authorizeForUser($user, 'cancel', $order);

        return DB::transaction(function () use ($user, $order) {
            if ($order->status === OrderStatus::Confirmed) {
                foreach ($order->items()->with('product')->get() as $item) {
                    $product = Product::query()->lockForUpdate()->findOrFail($item->product_id);
                    $product->increment('stock', $item->quantity);
                    $product->stockMovements()->create([
                        'user_id' => $user->id,
                        'type' => StockMovementType::In,
                        'quantity' => $item->quantity,
                        'reason' => 'order_cancel_restore',
                    ]);
                }
            }

            $order->update(['status' => OrderStatus::Cancelled]);

            Notification::createForUser($order->user, NotificationType::OrderCancelled, [
                'order_id' => $order->id,
                'queue_number' => $order->queue_number,
            ]);

            return $order;
        });
    }
}
