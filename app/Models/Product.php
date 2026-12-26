<?php

namespace App\Models;

use App\Enums\ProductStatus;
use App\Observers\CatalogObserver;
use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int|null $category_id
 * @property string $name
 * @property string $slug
 * @property string|null $description
 * @property ProductStatus $status
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 * @property-read Category|null $category
 * @property-read Collection<int, ProductImage> $images
 * @property-read Collection<int, ProductOption> $options
 * @property-read Collection<int, Sku> $skus
 */
#[ObservedBy(CatalogObserver::class)]
#[Fillable(['category_id', 'name', 'slug', 'description', 'status'])]
class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory, SoftDeletes;

    /**
     * The model's default attribute values.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'draft',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => ProductStatus::class,
        ];
    }

    /**
     * Get the category the product is listed in.
     *
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * Get the product's images in display order.
     *
     * @return HasMany<ProductImage, $this>
     */
    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('position')->orderBy('id');
    }

    /**
     * Get the product's options (e.g. Size, Color) in display order.
     *
     * @return HasMany<ProductOption, $this>
     */
    public function options(): HasMany
    {
        return $this->hasMany(ProductOption::class)->orderBy('position')->orderBy('id');
    }

    /**
     * Get the product's sellable units.
     *
     * @return HasMany<Sku, $this>
     */
    public function skus(): HasMany
    {
        return $this->hasMany(Sku::class)->orderBy('id');
    }

    /**
     * Get the SKUs that customers can see and buy.
     *
     * @return HasMany<Sku, $this>
     */
    public function activeSkus(): HasMany
    {
        return $this->skus()->where('is_active', true);
    }

    /**
     * Limit to products customers can see: active, with an active SKU, and in
     * one of the given categories.
     *
     * @param  Builder<Product>  $query
     * @param  list<int>  $categoryIds
     */
    #[Scope]
    protected function visibleIn(Builder $query, array $categoryIds): void
    {
        $query->where('status', ProductStatus::Active)
            ->whereIn('category_id', $categoryIds)
            ->whereHas('activeSkus');
    }
}
