<?php

namespace App\Actions\Products;

use App\Enums\StockMovementType;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class CreateProductAction
{
    use AuthorizesRequests;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function __invoke(User $user, array $attributes): Product
    {
        $this->authorizeForUser($user, 'create', Product::class);

        $validated = Validator::make($attributes, Product::validationRules())->validate();

        return DB::transaction(function () use ($user, $validated): Product {
            /** @var Product $product */
            $product = Product::create([
                ...$validated,
                'cost_price' => (float) ($validated['cost_price'] ?? 0),
                'min_stock' => (int) ($validated['min_stock'] ?? 0),
                'status' => $validated['status'] ?? Product::STATUS_ACTIVE,
                'available' => (bool) ($validated['available'] ?? true),
                'vendor_id' => $user->id,
            ]);

            StockMovement::create([
                'product_id' => $product->id,
                'user_id' => $user->id,
                'type' => StockMovementType::In,
                'quantity' => (int) $product->stock,
                'reason' => 'initial_stock',
            ]);

            return $product;
        });
    }
}
