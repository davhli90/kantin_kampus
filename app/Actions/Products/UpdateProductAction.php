<?php

namespace App\Actions\Products;

use App\Enums\StockMovementType;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class UpdateProductAction
{
    use AuthorizesRequests;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function __invoke(User $user, int $productId, array $attributes): Product
    {
        /** @var Product $product */
        $product = Product::query()->lockForUpdate()->findOrFail($productId);

        $this->authorizeForUser($user, 'update', $product);

        $validated = Validator::make($attributes, Product::validationRules())->validate();

        return DB::transaction(function () use ($user, $product, $validated): Product {
            $oldImagePath = $product->image_path;
            $stockDelta = (int) ($validated['stock'] ?? $product->stock) - (int) $product->stock;

            $product->fill([
                ...$validated,
                'cost_price' => (float) ($validated['cost_price'] ?? $product->cost_price ?? 0),
                'min_stock' => (int) ($validated['min_stock'] ?? $product->min_stock ?? 0),
                'status' => $validated['status'] ?? $product->status ?? Product::STATUS_ACTIVE,
                'available' => (bool) ($validated['available'] ?? $product->available),
            ])->save();

            if ($stockDelta !== 0) {
                StockMovement::create([
                    'product_id' => $product->id,
                    'user_id' => $user->id,
                    'type' => $stockDelta > 0 ? StockMovementType::In : StockMovementType::Out,
                    'quantity' => abs($stockDelta),
                    'reason' => 'product_edit',
                ]);
            }

            if (array_key_exists('image_path', $validated)
                && $validated['image_path'] !== null
                && $validated['image_path'] !== $oldImagePath
                && $oldImagePath) {
                (new DeleteProductImageAction)($oldImagePath);
            }

            return $product;
        });
    }
}
