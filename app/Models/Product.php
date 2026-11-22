<?php

namespace App\Models;

use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $vendor_id
 * @property int $category_id
 * @property string $name
 * @property string|null $description
 * @property float|string $price
 * @property float|string $cost_price
 * @property int $stock
 * @property int $min_stock
 * @property string $status
 * @property string|null $image_path
 * @property bool $available
 * @property int $preparing_time
 * @property Carbon|null $deleted_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property User $vendor
 * @property Category $category
 */
#[Fillable(['vendor_id', 'category_id', 'name', 'description', 'price', 'cost_price', 'stock', 'min_stock', 'status', 'image_path', 'available', 'preparing_time'])]
class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory;

    use SoftDeletes;

    public const STATUS_ACTIVE = 'active';

    public const STATUS_DRAFT = 'draft';

    /**
     * @var array<int, string>
     */
    public const STATUSES = [self::STATUS_ACTIVE, self::STATUS_DRAFT];

    /**
     * Allowed image extensions for product photos.
     *
     * @var array<int, string>
     */
    public const IMAGE_EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp'];

    protected function casts(): array
    {
        return [
            'stock' => 'integer',
            'min_stock' => 'integer',
            'available' => 'bool',
            'preparing_time' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function vendor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'vendor_id');
    }

    /**
     * Stock movement history, newest last.
     *
     * @return HasMany<StockMovement, $this>
     */
    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class, 'product_id');
    }

    /**
     * Backend validation rules for product creation/editing.
     *
     * @return array<string, array<int, string>>
     */
    public static function validationRules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:65535'],
            'category_id' => ['required', 'exists:categories,id'],
            'price' => ['required', 'numeric', 'min:0'],
            'cost_price' => ['nullable', 'numeric', 'min:0'],
            'stock' => ['required', 'integer', 'min:0'],
            'min_stock' => ['nullable', 'integer', 'min:0'],
            'preparing_time' => ['required', 'integer', 'min:0'],
            'status' => ['nullable', 'string', 'in:'.implode(',', self::STATUSES)],
            'available' => ['nullable', 'boolean'],
            'image_path' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * Validation rules for an uploaded product photo.
     *
     * @return array<string, array<int, string>>
     */
    public static function imageValidationRules(): array
    {
        return [
            'image' => [
                'required',
                'file',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:2048',
            ],
        ];
    }

    /**
     * Whether the product has reached its low-stock threshold.
     */
    public function isLowStock(): bool
    {
        return $this->stock > 0 && $this->stock <= $this->min_stock;
    }

    /**
     * Public URL used by catalog pages, with a safe fallback.
     */
    public function imageUrl(): string
    {
        return $this->image_path ? storage_url($this->image_path) : asset('images/product-placeholder.svg');
    }

    /**
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'category_id');
    }

    /**
     * Human-readable stock status, based on the live stock value in the database.
     */
    public function stockStatusLabel(): string
    {
        if (! $this->available) {
            return __('Tidak tersedia');
        }

        if ($this->stock <= 0) {
            return __('Stok habis');
        }

        if ($this->isLowStock()) {
            return __('Stok menipis');
        }

        return __('Tersedia');
    }
}
