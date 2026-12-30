<?php

namespace Database\Seeders;

use App\Enums\ProductStatus;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductOptionValue;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class DemoProductSeeder extends Seeder
{
    /**
     * The number of photos downloaded for each product.
     */
    public const int IMAGES_PER_PRODUCT = 2;

    /**
     * Seed 20 demo products with options, SKUs and photos from picsum.photos.
     *
     * Uses no factories, because Faker is not installed in production.
     * Products that already exist are skipped, so it is safe to run again.
     */
    public function run(): void
    {
        foreach ($this->products() as [$categoryName, $name, $priceKyat, $options]) {
            $slug = Str::slug($name);

            if (Product::withTrashed()->where('slug', $slug)->exists()) {
                $this->command?->line("Skipped {$name}, it already exists.");

                continue;
            }

            $photos = $this->downloadPhotos($slug);

            DB::transaction(fn () => $this->createProduct($categoryName, $name, $slug, $priceKyat, $options, $photos));

            $this->command?->line("Added {$name}.");
        }
    }

    /**
     * @param  array<string, list<string>>  $options
     * @param  list<string>  $photos
     */
    protected function createProduct(string $categoryName, string $name, string $slug, int $priceKyat, array $options, array $photos): void
    {
        $category = Category::query()->firstOrCreate(['slug' => Str::slug($categoryName)], ['name' => $categoryName]);

        $product = $category->products()->create([
            'name' => $name,
            'slug' => $slug,
            'description' => "{$name} from our demo catalog.",
            'status' => ProductStatus::Active,
        ]);

        /** @var list<list<ProductOptionValue>> $combinations */
        $combinations = [[]];

        foreach (array_keys($options) as $optionPosition => $optionName) {
            $option = $product->options()->create(['name' => $optionName, 'position' => $optionPosition]);
            $extended = [];

            foreach ($options[$optionName] as $valuePosition => $label) {
                $value = $option->values()->create(['value' => $label, 'position' => $valuePosition]);

                foreach ($combinations as $combination) {
                    $extended[] = [...$combination, $value];
                }
            }

            $combinations = $extended;
        }

        foreach ($combinations as $values) {
            $labels = array_map(fn (ProductOptionValue $value): string => $value->value, $values);

            $product->skus()->create([
                'code' => Str::upper(Str::slug(implode(' ', [$slug, ...$labels]))),
                'price_cents' => $priceKyat * 100,
                'stock' => random_int(0, 40),
                'is_active' => true,
            ])->optionValues()->attach(array_map(fn (ProductOptionValue $value): int => $value->id, $values));
        }

        foreach ($photos as $position => $photo) {
            $path = 'products/'.$product->id.'/'.Str::random(40).'.jpg';

            Storage::disk(ProductImage::disk())->put($path, $photo, ['CacheControl' => 'public, max-age=31536000, immutable']);

            $product->images()->create(['path' => $path, 'position' => $position]);
        }
    }

    /**
     * Download the product's photos before anything is saved, so a failed download saves nothing.
     *
     * @return list<string>
     */
    protected function downloadPhotos(string $slug): array
    {
        return array_map(
            fn (int $number): string => Http::timeout(30)->retry(3, 1000)
                ->get("https://picsum.photos/seed/{$slug}-{$number}/800/800")
                ->body(),
            range(1, self::IMAGES_PER_PRODUCT),
        );
    }

    /**
     * Category, name, price in kyat, and options. Each option combination becomes a SKU.
     *
     * @return list<array{string, string, int, array<string, list<string>>}>
     */
    protected function products(): array
    {
        return [
            ['Clothing', 'Linen Button-Up Shirt', 45000, ['Size' => ['S', 'M', 'L'], 'Color' => ['White', 'Navy']]],
            ['Clothing', 'Slim Chino Pants', 52000, ['Waist' => ['30', '32', '34'], 'Color' => ['Khaki', 'Black']]],
            ['Clothing', 'Graphic Print Tee', 22000, ['Size' => ['S', 'M', 'L', 'XL']]],
            ['Clothing', 'Zip-Up Fleece Jacket', 85000, ['Size' => ['M', 'L', 'XL'], 'Color' => ['Grey', 'Olive']]],
            ['Clothing', 'Cotton Longyi', 28000, ['Pattern' => ['Green Check', 'Blue Check', 'Plain Brown']]],
            ['Shoes', 'Everyday Running Shoes', 120000, ['Size' => ['40', '41', '42', '43']]],
            ['Shoes', 'Canvas Sneakers', 65000, ['Size' => ['39', '40', '41', '42'], 'Color' => ['White', 'Black']]],
            ['Shoes', 'Leather Sandals', 48000, ['Size' => ['40', '41', '42']]],
            ['Shoes', 'Velvet Slippers', 18000, ['Size' => ['38', '40', '42'], 'Color' => ['Black', 'Maroon']]],
            ['Bags', 'Laptop Backpack', 95000, ['Color' => ['Black', 'Grey']]],
            ['Bags', 'Leather Crossbody Bag', 110000, ['Color' => ['Brown', 'Black']]],
            ['Bags', 'Gym Duffel Bag', 70000, []],
            ['Accessories', 'Steel Analog Watch', 180000, ['Color' => ['Silver', 'Gold']]],
            ['Accessories', 'Polarized Sunglasses', 55000, ['Frame' => ['Black', 'Tortoise']]],
            ['Accessories', 'Baseball Cap', 15000, ['Color' => ['Black', 'Beige', 'Navy']]],
            ['Accessories', 'Leather Wallet', 35000, []],
            ['Home', 'Ceramic Coffee Mug', 12000, ['Color' => ['White', 'Sage']]],
            ['Home', 'Stainless Water Bottle', 25000, ['Size' => ['500 ml', '750 ml']]],
            ['Home', 'Scented Soy Candle', 20000, ['Scent' => ['Jasmine', 'Lemongrass']]],
            ['Home', 'Cotton Bath Towel', 30000, ['Color' => ['White', 'Grey']]],
        ];
    }
}
