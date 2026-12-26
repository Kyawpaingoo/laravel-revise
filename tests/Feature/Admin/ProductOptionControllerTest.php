<?php

use App\Models\Product;
use App\Models\ProductOption;
use App\Models\ProductOptionValue;
use App\Models\Sku;
use App\Models\User;
use Illuminate\Testing\TestResponse;

/**
 * @param  array<mixed>  $options
 */
function saveOptions(Product $product, array $options): TestResponse
{
    return test()->actingAs(User::factory()->admin()->create())
        ->from(route('admin.products.edit', $product))
        ->putJson(route('admin.products.options.update', $product), ['options' => $options], ['Accept' => 'text/html']);
}

/**
 * @param  list<string>  $values
 */
function optionWithValues(Product $product, string $name, array $values, int $position = 0): ProductOption
{
    $option = ProductOption::factory()->for($product)->create(['name' => $name, 'position' => $position]);

    foreach ($values as $valuePosition => $value) {
        ProductOptionValue::factory()->for($option, 'option')->create(['value' => $value, 'position' => $valuePosition]);
    }

    return $option->load('values');
}

/**
 * @return array<string, list<string>>
 */
function savedOptions(Product $product): array
{
    return $product->options()->with('values')->get()
        ->mapWithKeys(fn (ProductOption $option): array => [$option->name => $option->values->pluck('value')->all()])
        ->all();
}

/**
 * @return list<array{id: null, value: string}>
 */
function newValues(string ...$values): array
{
    return array_map(fn (string $value): array => ['id' => null, 'value' => $value], array_values($values));
}

it('redirects guests to the login page', function () {
    $this->put(route('admin.products.options.update', Product::factory()->create()), ['options' => []])
        ->assertRedirect(route('login'));
});

it('forbids customers', function () {
    $this->actingAs(User::factory()->create())
        ->put(route('admin.products.options.update', Product::factory()->create()), ['options' => []])
        ->assertForbidden();
});

it('creates options with trimmed values in the submitted order', function () {
    $product = Product::factory()->create();

    saveOptions($product, [
        ['id' => null, 'name' => ' Size ', 'values' => newValues('S', ' M ')],
        ['id' => null, 'name' => 'Color', 'values' => newValues('White', 'Black')],
    ])
        ->assertRedirect(route('admin.products.edit', $product))
        ->assertSessionHasNoErrors()
        ->assertSessionHas('status', 'Options saved.');

    expect(savedOptions($product))->toBe(['Size' => ['S', 'M'], 'Color' => ['White', 'Black']]);
});

it('removes every option when the set is empty', function () {
    $product = Product::factory()->create();
    optionWithValues($product, 'Size', ['S']);

    saveOptions($product, [])->assertSessionHasNoErrors();

    expect(savedOptions($product))->toBe([]);
    $this->assertDatabaseEmpty('product_option_values');
});

it('renames, reorders and adds values while SKUs exist, keeping their ids', function () {
    $product = Product::factory()->create();
    $size = optionWithValues($product, 'Size', ['S', 'M'], 0);
    $color = optionWithValues($product, 'Color', ['Black'], 1);
    $sku = Sku::factory()->for($product)->create();
    $sku->optionValues()->attach([$size->values[0]->id, $color->values[0]->id]);

    saveOptions($product, [
        ['id' => $color->id, 'name' => 'Colour', 'values' => [['id' => $color->values[0]->id, 'value' => 'Jet black'], ...newValues('White')]],
        ['id' => $size->id, 'name' => 'Size', 'values' => [['id' => $size->values[1]->id, 'value' => 'M'], ['id' => $size->values[0]->id, 'value' => 'S']]],
    ])->assertSessionHasNoErrors();

    expect(savedOptions($product))->toBe(['Colour' => ['Jet black', 'White'], 'Size' => ['M', 'S']])
        ->and($sku->optionValues()->pluck('value')->sort()->values()->all())->toBe(['Jet black', 'S']);
});

it('swaps option names and values in one save', function () {
    $product = Product::factory()->create();
    $first = optionWithValues($product, 'Size', ['S', 'M'], 0);
    $second = optionWithValues($product, 'Color', ['Black'], 1);

    saveOptions($product, [
        ['id' => $first->id, 'name' => 'Color', 'values' => [['id' => $first->values[0]->id, 'value' => 'M'], ['id' => $first->values[1]->id, 'value' => 'S']]],
        ['id' => $second->id, 'name' => 'Size', 'values' => [['id' => $second->values[0]->id, 'value' => 'Black']]],
    ])->assertSessionHasNoErrors();

    expect($first->fresh()->name)->toBe('Color')
        ->and($second->fresh()->name)->toBe('Size')
        ->and($first->values[0]->fresh()->value)->toBe('M')
        ->and($first->values[1]->fresh()->value)->toBe('S');
});

it('replaces a removed value with a new one of the same name', function () {
    $product = Product::factory()->create();
    $size = optionWithValues($product, 'Size', ['S', 'M']);

    saveOptions($product, [
        ['id' => $size->id, 'name' => 'Size', 'values' => [['id' => $size->values[0]->id, 'value' => 'M'], ...newValues('S')]],
    ])->assertSessionHasNoErrors();

    expect(savedOptions($product))->toBe(['Size' => ['M', 'S']]);
    $this->assertModelMissing($size->values[1]);
});

it('does not add an option while SKUs exist', function () {
    $product = Product::factory()->create();
    Sku::factory()->for($product)->create();

    saveOptions($product, [['id' => null, 'name' => 'Size', 'values' => newValues('S')]])
        ->assertSessionHasErrors(['options.0.name' => "Delete this product's SKUs before adding an option."]);

    expect(savedOptions($product))->toBe([]);
});

it('does not remove an option while SKUs exist', function () {
    $product = Product::factory()->create();
    optionWithValues($product, 'Size', ['S']);
    Sku::factory()->for($product)->create();

    saveOptions($product, [])
        ->assertSessionHasErrors(['options' => "Delete this product's SKUs before removing the option Size."]);

    expect(savedOptions($product))->toBe(['Size' => ['S']]);
});

it('only removes values that no SKU uses', function () {
    $product = Product::factory()->create();
    $size = optionWithValues($product, 'Size', ['S', 'M', 'L']);
    Sku::factory()->for($product)->create()->optionValues()->attach($size->values[0]);

    saveOptions($product, [['id' => $size->id, 'name' => 'Size', 'values' => [['id' => $size->values[1]->id, 'value' => 'M']]]])
        ->assertSessionHasErrors(['options.0.values' => 'Delete the SKUs that use S before removing it.']);
    expect(savedOptions($product))->toBe(['Size' => ['S', 'M', 'L']]);

    saveOptions($product, [['id' => $size->id, 'name' => 'Size', 'values' => [['id' => $size->values[0]->id, 'value' => 'S']]]])
        ->assertSessionHasNoErrors();
    expect(savedOptions($product))->toBe(['Size' => ['S']]);
});

it('rejects ids that belong to another product or option', function () {
    $product = Product::factory()->create();
    $size = optionWithValues($product, 'Size', ['S'], 0);
    $color = optionWithValues($product, 'Color', ['Black'], 1);
    $foreign = optionWithValues(Product::factory()->create(), 'Material', ['Cotton']);

    saveOptions($product, [
        ['id' => $foreign->id, 'name' => 'Stolen', 'values' => newValues('X')],
        ['id' => $size->id, 'name' => 'Size', 'values' => [['id' => $color->values[0]->id, 'value' => 'S']]],
        ['id' => $color->id, 'name' => 'Color', 'values' => [['id' => $foreign->values[0]->id, 'value' => 'Black']]],
    ])->assertSessionHasErrors(['options.0.id', 'options.1.values.0.id', 'options.2.values.0.id']);

    expect(savedOptions($product))->toBe(['Size' => ['S'], 'Color' => ['Black']])
        ->and($foreign->fresh()->name)->toBe('Material');
});

it('rejects invalid options', function (array $options, string $field, string $message) {
    $product = Product::factory()->create();

    saveOptions($product, $options)->assertSessionHasErrors([$field => $message]);

    expect(savedOptions($product))->toBe([]);
})->with([
    'four options' => fn () => [
        array_map(fn (int $number): array => ['id' => null, 'name' => "Option $number", 'values' => newValues('A')], range(1, 4)),
        'options', 'A product can have at most 3 options.',
    ],
    'no values' => fn () => [[['id' => null, 'name' => 'Size', 'values' => []]], 'options.0.values', 'Add at least one value.'],
    '21 values' => fn () => [
        [['id' => null, 'name' => 'Size', 'values' => newValues(...array_map(strval(...), range(1, 21)))]],
        'options.0.values', 'An option can have at most 20 values.',
    ],
    '101 or more combinations' => fn () => [
        [
            ['id' => null, 'name' => 'Size', 'values' => newValues(...array_map(strval(...), range(1, 17)))],
            ['id' => null, 'name' => 'Color', 'values' => newValues('A', 'B', 'C', 'D', 'E', 'F')],
        ],
        'options', 'These options make 102 combinations. The most a product can have is 100.',
    ],
    'blank name' => fn () => [[['id' => null, 'name' => '  ', 'values' => newValues('S')]], 'options.0.name', 'The option name field is required.'],
    'blank value' => fn () => [[['id' => null, 'name' => 'Size', 'values' => newValues('S', ' ')]], 'options.0.values.1.value', 'The value field is required.'],
    'names differing in case' => fn () => [
        [['id' => null, 'name' => 'Size', 'values' => newValues('S')], ['id' => null, 'name' => 'SIZE ', 'values' => newValues('M')]],
        'options.1.name', 'Another option already has this name.',
    ],
    'values differing in case' => fn () => [
        [['id' => null, 'name' => 'Color', 'values' => newValues('Été', 'ÉTÉ ')]],
        'options.0.values.1.value', 'This option already has this value.',
    ],
]);

it('rejects the same id twice', function () {
    $product = Product::factory()->create();
    $size = optionWithValues($product, 'Size', ['S']);
    $value = ['id' => $size->values[0]->id, 'value' => 'S'];

    saveOptions($product, [['id' => $size->id, 'name' => 'Size', 'values' => [$value, ['id' => $value['id'], 'value' => 'M']]]])
        ->assertSessionHasErrors('options.0.values.1.id');
});

it('accepts exactly 100 combinations', function () {
    $product = Product::factory()->create();

    saveOptions($product, [
        ['id' => null, 'name' => 'Size', 'values' => newValues(...array_map(strval(...), range(1, 20)))],
        ['id' => null, 'name' => 'Color', 'values' => newValues('A', 'B', 'C', 'D', 'E')],
    ])->assertSessionHasNoErrors();

    $this->assertDatabaseCount('product_option_values', 25);
});
