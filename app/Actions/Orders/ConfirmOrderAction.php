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

class ConfirmOrderAction
{
    use AuthorizesRequests;

    public function __invoke(User $user, Order $order): Order
    {
        $this->authorizeForUser($user, 'confirm', $order);

        return DB::transaction(function () use ($user, $order) {
            foreach ($order->items()->with('product')->get() as $item) {
                $product = Product::query()->lockForUpdate()->findOrFail($item->product_id);

                if ($product->stock < $item->quantity) {
                    abort(422, __('Stok untuk :name tidak mencukupi.', ['name' => $product->name]));
                }

                $product->decrement('stock', $item->quantity);
                $product->stockMovements()->create([
                    'user_id' => $user->id,
                    'type' => StockMovementType::Out,
                    'quantity' => $item->quantity,
                    'reason' => 'order_confirm',
                ]);
            }

            $order->update(['status' => OrderStatus::Confirmed]);

            Notification::createForUser($order->user, NotificationType::OrderConfirmed, [
                'order_id' => $order->id,
                'queue_number' => $order->queue_number,
            ]);

            return $order;
        });
    }
}
