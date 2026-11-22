<?php

namespace App\Actions\Orders;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class PayOrderAction
{
    use AuthorizesRequests;

    public function __invoke(User $user, Order $order, string $method): Payment
    {
        $this->authorizeForUser($user, 'pay', $order);

        $validated = Validator::make([
            'method' => $method,
        ], [
            'method' => ['required', Rule::in(Order::PAYMENT_METHODS)],
        ])->validate();

        $payment = Payment::create([
            'order_id' => $order->id,
            'user_id' => $user->id,
            'amount' => $order->totalAmount(),
            'method' => $validated['method'],
            'status' => PaymentStatus::Paid,
            'paid_at' => now(),
        ]);

        $order->update([
            'status' => OrderStatus::Paid,
            'payment_id' => $payment->id,
        ]);

        return $payment;
    }
}
