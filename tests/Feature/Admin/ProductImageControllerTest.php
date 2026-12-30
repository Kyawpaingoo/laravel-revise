<?php

use App\Actions\Catalog\DeleteProductImage;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\User;
use Aws\CommandInterface;
use Aws\Result;
use GuzzleHttp\Promise\Create;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake(ProductImage::disk());
});

describe('store', function () {
    it('redirects guests to the login page', function () {
        $product = Product::factory()->create();

        $this->post(route('admin.products.images.store', $product), [
            'image' => UploadedFile::fake()->image('shirt.jpg'),
        ])->assertRedirect(route('login'));

        $this->assertDatabaseEmpty('product_images');
        Storage::disk(ProductImage::disk())->assertEmpty();
    });

    it('forbids customers', function () {
        $product = Product::factory()->create();

        $this->actingAs(User::factory()->create())
            ->post(route('admin.products.images.store', $product), [
                'image' => UploadedFile::fake()->image('shirt.jpg'),
            ])->assertForbidden();

        $this->assertDatabaseEmpty('product_images');
        Storage::disk(ProductImage::disk())->assertEmpty();
    });

    it('stores the file and appends it after the last position', function () {
        $product = Product::factory()->create();
        ProductImage::factory()->for($product)->create(['position' => 4]);
        $file = UploadedFile::fake()->image('shirt.jpg');

        $this->actingAs(User::factory()->admin()->create())
            ->from(route('admin.products.edit', $product))
            ->post(route('admin.products.images.store', $product), ['image' => $file])
            ->assertRedirect(route('admin.products.edit', $product))
            ->assertSessionHas('status', 'Image uploaded.');

        $this->assertDatabaseHas('product_images', [
            'product_id' => $product->id,
            'path' => "products/{$product->id}/{$file->hashName()}",
            'position' => 5,
        ]);
        Storage::disk(ProductImage::disk())->assertExists("products/{$product->id}/{$file->hashName()}");
    });

    it('stores the file in the configured bucket without asking for public access', function () {
        $commands = [];
        config([
            'shop.images_disk' => 'images',
            'filesystems.disks.images' => [
                'driver' => 's3',
                'key' => 'key',
                'secret' => 'secret',
                'region' => 'auto',
                'bucket' => 'shop',
                'url' => 'https://images.example.com',
                'handler' => function (CommandInterface $command) use (&$commands) {
                    $commands[] = $command;

                    return Create::promiseFor(new Result);
                },
            ],
        ]);

        $this->actingAs(User::factory()->admin()->create())
            ->post(route('admin.products.images.store', Product::factory()->create()), [
                'image' => UploadedFile::fake()->image('shirt.jpg'),
            ])->assertSessionHasNoErrors();

        $image = ProductImage::sole();
        expect($commands)->toHaveCount(1)
            ->and($commands[0]->getName())->toBe('PutObject')
            ->and($commands[0]['Key'])->toBe($image->path)
            ->and($commands[0]['CacheControl'])->toBe('public, max-age=31536000, immutable')
            ->and($commands[0]['ACL'])->not->toBe('public-read')
            ->and($image->url())->toBe("https://images.example.com/{$image->path}");
    });

    it('accepts every supported type and starts at position 0', function (string $name) {
        $product = Product::factory()->create();

        $this->actingAs(User::factory()->admin()->create())
            ->post(route('admin.products.images.store', $product), [
                'image' => UploadedFile::fake()->image($name),
            ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('product_images', ['product_id' => $product->id, 'position' => 0]);
    })->with(['photo.jpg', 'photo.jpeg', 'photo.png', 'photo.webp']);

    it('rejects an invalid file', function (?Closure $makeFile, string $message) {
        $product = Product::factory()->create();

        $this->actingAs(User::factory()->admin()->create())
            ->post(route('admin.products.images.store', $product), [
                'image' => $makeFile === null ? null : $makeFile(),
            ])->assertSessionHasErrors(['image' => $message]);

        $this->assertDatabaseEmpty('product_images');
        Storage::disk(ProductImage::disk())->assertEmpty();
    })->with([
        'missing' => [null, 'The image field is required.'],
        'gif' => [fn () => UploadedFile::fake()->image('photo.gif'), 'The image must be a JPG, PNG or WebP file.'],
        'svg' => [
            fn () => UploadedFile::fake()->createWithContent('photo.svg', '<svg xmlns="http://www.w3.org/2000/svg"></svg>'),
            'The image must be a JPG, PNG or WebP file.',
        ],
        'larger than 2048 KB' => [
            fn () => UploadedFile::fake()->image('photo.jpg')->size(2049),
            'The image must not be larger than 2 MB.',
        ],
    ]);

    it('rejects a file whose contents are not an image, whatever its name', function () {
        $product = Product::factory()->create();
        $path = tempnam(sys_get_temp_dir(), 'image');
        file_put_contents($path, 'This is plain text.');

        // A real UploadedFile: the fake one derives its type from the name.
        $file = new UploadedFile($path, 'photo.jpg', 'image/jpeg', test: true);

        $this->actingAs(User::factory()->admin()->create())
            ->post(route('admin.products.images.store', $product), ['image' => $file])
            ->assertSessionHasErrors(['image' => 'The image must be a JPG, PNG or WebP file.']);

        unlink($path);
        $this->assertDatabaseEmpty('product_images');
    });

    it('accepts a file of exactly 2048 KB', function () {
        $product = Product::factory()->create();

        $this->actingAs(User::factory()->admin()->create())
            ->post(route('admin.products.images.store', $product), [
                'image' => UploadedFile::fake()->image('photo.jpg')->size(2048),
            ])->assertSessionHasNoErrors();

        $this->assertDatabaseCount('product_images', 1);
    });

    it('accepts the 10th image and rejects the 11th without leaving its file behind', function () {
        $product = Product::factory()->has(ProductImage::factory()->count(9), 'images')->create();
        ProductImage::factory()->create();
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post(route('admin.products.images.store', $product), [
                'image' => UploadedFile::fake()->image('tenth.jpg'),
            ])->assertSessionHasNoErrors();
        $this->actingAs($admin)
            ->post(route('admin.products.images.store', $product), [
                'image' => UploadedFile::fake()->image('eleventh.jpg'),
            ])->assertSessionHasErrors(['image' => 'A product can have at most 10 images.']);

        expect($product->images()->count())->toBe(10);
        Storage::disk(ProductImage::disk())->assertCount("products/{$product->id}", 1);
    });

    it('removes the file when the database write fails', function () {
        $product = Product::factory()->create();
        ProductImage::creating(fn () => throw new RuntimeException('Write failed.'));

        $this->actingAs(User::factory()->admin()->create())
            ->post(route('admin.products.images.store', $product), [
                'image' => UploadedFile::fake()->image('shirt.jpg'),
            ])->assertInternalServerError();

        $this->assertDatabaseEmpty('product_images');
        expect(Storage::disk(ProductImage::disk())->allFiles())->toBeEmpty();
    });
});

describe('reorder', function () {
    it('redirects guests to the login page', function () {
        $image = ProductImage::factory()->create();

        $this->put(route('admin.products.images.reorder', $image->product), ['images' => [$image->id]])
            ->assertRedirect(route('login'));
    });

    it('forbids customers', function () {
        $image = ProductImage::factory()->create(['position' => 3]);

        $this->actingAs(User::factory()->create())
            ->put(route('admin.products.images.reorder', $image->product), ['images' => [$image->id]])
            ->assertForbidden();

        expect($image->refresh()->position)->toBe(3);
    });

    it('saves the order as positions from 0', function () {
        $product = Product::factory()->create();
        [$first, $second, $third] = ProductImage::factory()->for($product)->count(3)
            ->sequence(['position' => 1], ['position' => 4], ['position' => 7])
            ->create();

        $this->actingAs(User::factory()->admin()->create())
            ->from(route('admin.products.edit', $product))
            ->put(route('admin.products.images.reorder', $product), [
                'images' => [$third->id, $first->id, $second->id],
            ])
            ->assertRedirect(route('admin.products.edit', $product))
            ->assertSessionHas('status', 'Image order saved.');

        expect($product->images()->pluck('position', 'id')->all())->toBe([
            $third->id => 0,
            $first->id => 1,
            $second->id => 2,
        ]);
    });

    it('rejects ids that are not exactly the images of the product', function (Closure $makeIds) {
        $product = Product::factory()->create();
        [$first, $second] = ProductImage::factory()->for($product)->count(2)
            ->sequence(['position' => 0], ['position' => 1])
            ->create();
        $foreign = ProductImage::factory()->create(['position' => 5]);

        $this->actingAs(User::factory()->admin()->create())
            ->put(route('admin.products.images.reorder', $product), [
                'images' => $makeIds($first->id, $second->id, $foreign->id),
            ])->assertSessionHasErrors('images');

        expect($first->refresh()->position)->toBe(0)
            ->and($second->refresh()->position)->toBe(1)
            ->and($foreign->refresh()->position)->toBe(5);
    })->with([
        'empty' => [fn (int $first, int $second, int $foreign) => []],
        'missing id' => [fn (int $first, int $second, int $foreign) => [$second]],
        'duplicate id' => [fn (int $first, int $second, int $foreign) => [$second, $first, $first]],
        'duplicate instead of an id' => [fn (int $first, int $second, int $foreign) => [$second, $second]],
        'additional foreign id' => [fn (int $first, int $second, int $foreign) => [$second, $first, $foreign]],
        'foreign instead of an id' => [fn (int $first, int $second, int $foreign) => [$second, $foreign]],
    ]);

    it('rejects ids that are not integers', function () {
        $image = ProductImage::factory()->create();

        $this->actingAs(User::factory()->admin()->create())
            ->put(route('admin.products.images.reorder', $image->product), ['images' => ["{$image->id}abc"]])
            ->assertSessionHasErrors('images.0');
    });
});

describe('destroy', function () {
    it('redirects guests to the login page', function () {
        $image = ProductImage::factory()->create();

        $this->delete(route('admin.products.images.destroy', [$image->product, $image]))
            ->assertRedirect(route('login'));

        $this->assertModelExists($image);
    });

    it('forbids customers', function () {
        $image = ProductImage::factory()->create();

        $this->actingAs(User::factory()->create())
            ->delete(route('admin.products.images.destroy', [$image->product, $image]))
            ->assertForbidden();

        $this->assertModelExists($image);
    });

    it('deletes the image and its file', function () {
        $image = ProductImage::factory()->create(['path' => 'products/1/shirt.jpg']);
        Storage::disk(ProductImage::disk())->put('products/1/shirt.jpg', 'contents');
        Storage::disk(ProductImage::disk())->put('products/1/other.jpg', 'contents');

        $this->actingAs(User::factory()->admin()->create())
            ->from(route('admin.products.edit', $image->product))
            ->delete(route('admin.products.images.destroy', [$image->product, $image]))
            ->assertRedirect(route('admin.products.edit', $image->product))
            ->assertSessionHas('status', 'Image deleted.');

        $this->assertModelMissing($image);
        Storage::disk(ProductImage::disk())->assertMissing('products/1/shirt.jpg');
        Storage::disk(ProductImage::disk())->assertExists('products/1/other.jpg');
    });

    it('returns 404 for an image of another product', function () {
        $product = Product::factory()->create();
        $image = ProductImage::factory()->create(['path' => 'products/1/shirt.jpg']);
        Storage::disk(ProductImage::disk())->put('products/1/shirt.jpg', 'contents');

        $this->actingAs(User::factory()->admin()->create())
            ->delete(route('admin.products.images.destroy', [$product, $image]))
            ->assertNotFound();

        $this->assertModelExists($image);
        Storage::disk(ProductImage::disk())->assertExists('products/1/shirt.jpg');
    });

    it('keeps the file when the transaction is rolled back', function () {
        $image = ProductImage::factory()->create(['path' => 'products/1/shirt.jpg']);
        Storage::disk(ProductImage::disk())->put('products/1/shirt.jpg', 'contents');

        expect(fn () => DB::transaction(function () use ($image) {
            app(DeleteProductImage::class)->handle($image);

            throw new RuntimeException('Rolled back.');
        }))->toThrow(RuntimeException::class, 'Rolled back.');

        $this->assertDatabaseHas('product_images', ['id' => $image->id]);
        Storage::disk(ProductImage::disk())->assertExists('products/1/shirt.jpg');
    });
});
