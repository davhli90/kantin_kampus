<?php

namespace App\Actions\Stock;

use App\Enums\StockMovementType;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class AdjustStockAction
{
    use AuthorizesRequests;

    public function __invoke(User $user, int $productId, int $amount, string $reason = ''): Product
    {
        /** @var Product $product */
        $product = Product::query()->lockForUpdate()->findOrFail($productId);

        $this->authorizeForUser($user, 'adjustStock', $product);

        $validated = Validator::make([
            'amount' => $amount,
            'reason' => $reason,
        ], [
            'amount' => ['required', 'integer', 'not_in:0'],
            'reason' => ['required', 'string', 'max:100'],
        ])->validate();

        return DB::transaction(function () use ($user, $product, $validated): Product {
            $fresh = Product::query()->lockForUpdate()->findOrFail($product->id);

            if ($fresh->stock + $validated['amount'] < 0) {
                abort(422, __('Stok tidak boleh negatif.'));
            }

            $fresh->stock = $fresh->stock + $validated['amount'];
            $fresh->save();

            StockMovement::create([
                'product_id' => $fresh->id,
                'user_id' => $user->id,
                'type' => StockMovementType::Adjust,
                'quantity' => $validated['amount'],
                'reason' => $validated['reason'],
            ]);

            return $fresh;
        });
    }
}
