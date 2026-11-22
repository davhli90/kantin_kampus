<?php

namespace App\Models;

use App\Enums\OrderStatus;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * @property int $id
 * @property int $user_id
 * @property int $seller_id
 * @property int|null $payment_id
 * @property string|null $queue_number
 * @property OrderStatus $status
 * @property float $total_amount
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property CarbonImmutable $estimate_ready_at
 * @property User $user
 * @property User $seller
 * @property Payment|null $payment
 * @property Collection<int, OrderItem> $items
 */
#[Fillable(['user_id', 'seller_id', 'payment_id', 'queue_number', 'status', 'total_amount'])]
class Order extends Model
{
    /**
     * Supported payment methods.
     *
     * @var array<int, string>
     */
    public const PAYMENT_METHODS = ['qris', 'transfer', 'cash'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => OrderStatus::class,
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function seller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'seller_id');
    }

    /**
     * @return BelongsTo<Payment, $this>
     */
    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class, 'payment_id');
    }

    /**
     * @return HasMany<OrderItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /**
     * Recompute the total from the item snapshots (the price source of truth).
     */
    public function totalAmount(): float
    {
        return (float) $this->items()->get()->sum(fn (OrderItem $item) => $item->price * $item->quantity);
    }

    public function isPaid(): bool
    {
        return $this->status === OrderStatus::Paid;
    }

    public function isCancellable(): bool
    {
        return $this->status->vendorCanCancel();
    }

    /**
     * Minutes needed to finish this order based on its items and each product's preparing time.
     */
    public function estimateTotalMinutes(): int
    {
        return (int) $this->items()
            ->with(['product'])
            ->get()
            ->sum(fn (OrderItem $item) => $item->quantity * $item->product->preparing_time);
    }

    /**
     * Orders of the same seller still ahead in the queue (pending or confirmed, earlier by id).
     *
     * @return Collection<int, Order>
     */
    public function sellerOrdersAhead(): Collection
    {
        return static::where('seller_id', $this->seller_id)
            ->whereIn('status', [OrderStatus::Pending, OrderStatus::Confirmed])
            ->where('id', '<', $this->id)
            ->get();
    }

    /**
     * Estimated time the order becomes ready, based on this order and the queued-ahead orders.
     */
    public function estimateReadyAt(): CarbonImmutable
    {
        $ahead = $this->sellerOrdersAhead()->sum(fn (Order $order) => $order->estimateTotalMinutes());

        return now()->addMinutes($this->estimateTotalMinutes() + $ahead);
    }
}
