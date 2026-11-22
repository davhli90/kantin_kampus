<?php

namespace App\Policies;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\User;

class OrderPolicy
{
    public function view(User $user, Order $order): bool
    {
        return $order->user_id === $user->id || $order->seller_id === $user->id;
    }

    public function pay(User $user, Order $order): bool
    {
        return $order->user_id === $user->id
            && $order->status === OrderStatus::Pending
            && ! $order->payment()->exists();
    }

    public function cancel(User $user, Order $order): bool
    {
        return $user->isVendor() && $order->seller_id === $user->id && $order->isCancellable();
    }

    public function confirm(User $user, Order $order): bool
    {
        return $user->isVendor() && $order->seller_id === $user->id && $order->status === OrderStatus::Paid;
    }

    public function startProcessing(User $user, Order $order): bool
    {
        return $user->isVendor() && $order->seller_id === $user->id && $order->status === OrderStatus::Confirmed;
    }

    public function markReady(User $user, Order $order): bool
    {
        return $user->isVendor() && $order->seller_id === $user->id && $order->status === OrderStatus::Preparing;
    }

    public function complete(User $user, Order $order): bool
    {
        return $user->isVendor() && $order->seller_id === $user->id && $order->status === OrderStatus::Ready;
    }
}
