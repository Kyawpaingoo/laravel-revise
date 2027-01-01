<?php

use App\Models\Category;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * @param  list<list<mixed>>  $rows
 */
function importCategories(array $rows): TestResponse
{
    return test()->actingAs(User::factory()->admin()->create())
        ->post(route('admin.categories.imports.store'), [
            'file' => workbookUpload([['Name', 'Slug', 'Parent slug', 'Position', 'Active'], ...$rows]),
        ]);
}

it('requires an admin', function () {
    $this->get(route('admin.categories.imports.create'))->assertRedirect(route('login'));
    $this->post(route('admin.categories.imports.store'))->assertRedirect(route('login'));

    $this->actingAs(User::factory()->create());
    $this->get(route('admin.categories.imports.create'))->assertForbidden();
    $this->post(route('admin.categories.imports.store'))->assertForbidden();
});

it('shows the import form over the list', function () {
    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.categories.imports.create'))
        ->assertInertia(fn (Assert $page) => $page->component('admin/categories/index')->where('form', 'import'));
});

it('creates categories whatever the order of parents and children', function () {
    importCategories([
        ['Boots', null, 'shoes', 2, 'No'],
        ['Shoes', 'shoes', null, null, null],
    ])->assertRedirect(route('admin.categories.index'))->assertSessionHas('status', '2 categories created.');

    $shoes = Category::query()->where('slug', 'shoes')->sole();

    $this->assertDatabaseHas('categories', ['id' => $shoes->id, 'parent_id' => null, 'position' => 0, 'is_active' => true]);
    $this->assertDatabaseHas('categories', ['name' => 'Boots', 'slug' => 'boots', 'parent_id' => $shoes->id, 'position' => 2, 'is_active' => false]);
});

it('skips existing categories without changing them and can use them as parents', function () {
    $shoes = Category::factory()->create(['name' => 'Shoes', 'slug' => 'shoes']);

    importCategories([['New name', 'shoes', 'nowhere', 'x', 'x'], ['Boots', 'boots', 'shoes', 1, 'Yes']])
        ->assertSessionHas('status', '1 category created. Skipped 1 that already exist: shoes.');

    expect($shoes->refresh()->name)->toBe('Shoes');
    $this->assertDatabaseHas('categories', ['slug' => 'boots', 'parent_id' => $shoes->id]);
});

it('imports nothing and names the row when one is wrong', function (array $row, string $message) {
    importCategories([['Fine', 'fine', null, 0, 'Yes'], $row])
        ->assertSessionHasErrors(['rows.3' => "Row 3: {$message}"]);

    $this->assertDatabaseEmpty('categories');
})->with([
    'missing name' => [[null, 'x', null, 0, 'Yes'], 'The name field is required.'],
    'invalid slug' => [['X', 'Not A Slug', null, 0, 'Yes'], 'The slug may only contain lowercase letters, numbers and single hyphens between them.'],
    'name without a slug' => [['!!!', null, null, 0, 'Yes'], 'Enter a slug, because none can be made from this name.'],
    'slug twice' => [['X', 'fine', null, 0, 'Yes'], 'Row 2 already has the slug "fine".'],
    'unknown parent' => [['X', 'x', 'nowhere', 0, 'Yes'], 'There is no category with the slug "nowhere".'],
    'its own parent' => [['X', 'x', 'x', 0, 'Yes'], 'The parent categories form a loop.'],
    'negative position' => [['X', 'x', null, -1, 'Yes'], 'The position must be a whole number from 0.'],
    'unclear active' => [['X', 'x', null, 0, 'maybe'], 'Active must be Yes or No.'],
]);

it('rejects files it cannot use', function (Closure $file, string $message) {
    $this->actingAs(User::factory()->admin()->create())
        ->post(route('admin.categories.imports.store'), ['file' => $file()])
        ->assertSessionHasErrors(['file' => $message]);

    $this->assertDatabaseEmpty('categories');
})->with([
    'no file' => [fn () => null, 'Choose an Excel file.'],
    'another type' => [fn () => UploadedFile::fake()->create('import.csv', 1), 'The file must be an Excel workbook (.xlsx).'],
    'not really a workbook' => [fn () => UploadedFile::fake()->createWithContent('import.xlsx', 'nope'), 'The file could not be read. Save it as an Excel workbook (.xlsx) without a password.'],
    'missing headings' => [fn () => workbookUpload([['Name'], ['Shoes']]), 'The first row must contain these headings, which are missing: Slug, Parent slug. Start from the sample file.'],
    'no rows' => [fn () => workbookUpload([['Name', 'Slug', 'Parent slug']]), 'The first sheet has no rows to import.'],
    'too many rows' => [fn () => workbookUpload([['Name', 'Slug', 'Parent slug'], ...array_fill(0, 1001, ['A', 'a', null])]), 'The file has more than 1000 rows. Split it into smaller files.'],
]);

it('accepts its own sample and its own export', function () {
    $admin = User::factory()->admin()->create();
    $this->actingAs($admin);

    $sample = workbookSheets($this->get(route('admin.categories.imports.sample')))['Categories'];
    $this->post(route('admin.categories.imports.store'), ['file' => workbookUpload($sample)])->assertSessionHasNoErrors();

    $columns = ['name', 'slug', 'position', 'is_active'];
    $before = Category::query()->orderBy('slug')->get($columns)->toArray();
    expect($before)->toHaveCount(3);

    $export = workbookSheets($this->get(route('admin.categories.download')))['Categories'];
    Category::query()->delete();
    $this->post(route('admin.categories.imports.store'), ['file' => workbookUpload($export)])->assertSessionHasNoErrors();

    expect(Category::query()->orderBy('slug')->get($columns)->toArray())->toBe($before);
});
