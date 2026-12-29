<?php

namespace App\Models;

use App\Enums\ProductStatus;
use App\Observers\CatalogObserver;
use Database\Factories\SkuFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $product_id
 * @property string $code
 * @property int $price_cents
 * @property int|null $compare_at_price_cents
 * @property int $stock
 * @property bool $is_active
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Product $product
 * @property-read Collection<int, ProductOptionValue> $optionValues
 */
#[ObservedBy(CatalogObserver::class)]
#[Fillable(['code', 'price_cents', 'compare_at_price_cents', 'stock', 'is_active'])]
class Sku extends Model
{
    /** @use HasFactory<SkuFactory> */
    use HasFactory;

    /**
     * The model's default attribute values.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'price_cents' => 0,
        'stock' => 0,
        'is_active' => false,
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'price_cents' => 'integer',
            'compare_at_price_cents' => 'integer',
            'stock' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Get the product the SKU belongs to.
     *
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * Get the option values that identify the SKU (e.g. M and Red).
     *
     * @return BelongsToMany<ProductOptionValue, $this>
     */
    public function optionValues(): BelongsToMany
    {
        return $this->belongsToMany(ProductOptionValue::class, 'sku_option_value');
    }

    /**
     * Determine whether customers can buy the SKU, whatever its stock.
     *
     * Follows the same rules as the product page.
     *
     * @param  list<int>  $visibleCategoryIds
     */
    public function isPurchasableIn(array $visibleCategoryIds): bool
    {
        return $this->is_active
            && ! $this->product->trashed()
            && $this->product->status === ProductStatus::Active
            && in_array($this->product->category_id, $visibleCategoryIds, true);
    }

    /**
     * Get the option values with their option names, in display order.
     *
     * @return list<array{name: string, value: string}>
     */
    public function optionLabels(): array
    {
        return array_values($this->optionValues
            ->sortBy([
                fn (ProductOptionValue $a, ProductOptionValue $b): int => $a->option->position <=> $b->option->position,
                fn (ProductOptionValue $a, ProductOptionValue $b): int => $a->option->id <=> $b->option->id,
            ])
            ->map(fn (ProductOptionValue $value): array => [
                'name' => $value->option->name,
                'value' => $value->value,
            ])->all());
    }
}
