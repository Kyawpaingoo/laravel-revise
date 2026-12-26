<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductOption;
use App\Models\ProductOptionValue;
use App\Models\Sku;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CatalogSeeder extends Seeder
{
    /**
     * Seed a small demo catalog. Products that already exist are left alone.
     */
    public function run(): void
    {
        $clothing = $this->category('Clothing');
        $shirts = $this->category('T-Shirts', $clothing);
        $accessories = $this->category('Accessories');

        $this->product($shirts, 'Classic Cotton Tee', 39000, ['Size' => ['S', 'M', 'L'], 'Color' => ['Black', 'White']]);
        $this->product($clothing, 'Everyday Hoodie', 129000, ['Size' => ['M', 'L', 'XL']]);
        $this->product($accessories, 'Canvas Tote Bag', 25000);
    }

    protected function category(string $name, ?Category $parent = null): Category
    {
        return Category::query()->firstOrCreate(
            ['slug' => Str::slug($name)],
            ['name' => $name, 'parent_id' => $parent?->id],
        );
    }

    /**
     * @param  array<string, list<string>>  $options
     */
    protected function product(Category $category, string $name, int $priceCents, array $options = []): void
    {
        $slug = Str::slug($name);

        if (Product::withTrashed()->where('slug', $slug)->exists()) {
            return;
        }

        $product = Product::factory()->active()->for($category)->create(['name' => $name, 'slug' => $slug]);

        /** @var list<list<ProductOptionValue>> $combinations */
        $combinations = [[]];

        foreach (array_keys($options) as $optionPosition => $optionName) {
            $option = ProductOption::factory()->for($product)->create(['name' => $optionName, 'position' => $optionPosition]);
            $extended = [];

            foreach ($options[$optionName] as $valuePosition => $label) {
                $value = ProductOptionValue::factory()->for($option, 'option')->create(['value' => $label, 'position' => $valuePosition]);

                foreach ($combinations as $combination) {
                    $extended[] = [...$combination, $value];
                }
            }

            $combinations = $extended;
        }

        foreach ($combinations as $values) {
            $code = Str::upper(Str::slug(implode(' ', [$slug, ...array_map(fn (ProductOptionValue $value): string => $value->value, $values)])));

            Sku::factory()->for($product)->create(['code' => $code, 'price_cents' => $priceCents])
                ->optionValues()->attach(array_map(fn (ProductOptionValue $value): int => $value->id, $values));
        }
    }
}
