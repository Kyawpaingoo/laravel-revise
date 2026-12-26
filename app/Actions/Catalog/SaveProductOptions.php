<?php

namespace App\Actions\Catalog;

use App\Models\Product;
use App\Models\ProductOption;
use App\Models\ProductOptionValue;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * @phpstan-type OptionData array{id: int|null, name: string, values: list<array{id: int|null, value: string}>}
 */
class SaveProductOptions
{
    /**
     * Replace the product's options and values with the given set, in the given order.
     *
     * The product row is locked, as it is when generating SKUs, so options cannot
     * change while SKUs are being made from them.
     *
     * @param  list<OptionData>  $options
     *
     * @throws ValidationException
     */
    public function handle(Product $product, array $options): void
    {
        DB::transaction(function () use ($product, $options): void {
            $product = Product::query()->lockForUpdate()->findOrFail($product->id);
            $existing = $product->options()
                ->with(['values' => fn ($query) => $query->withExists('skus')])
                ->get()
                ->keyBy('id');

            $this->ensureChangesAreAllowed($existing, $options, $product->skus()->exists());

            $this->deleteRemoved($existing, $options);
            $this->releaseChangedLabels($existing, $options);

            foreach ($options as $position => $data) {
                $option = $existing->get($data['id'] ?? 0) ?? $product->options()->make();
                $option->fill(['name' => $data['name'], 'position' => $position])->save();
                $values = $option->values->keyBy('id');

                foreach ($data['values'] as $valuePosition => $valueData) {
                    $value = $values->get($valueData['id'] ?? 0) ?? $option->values()->make();
                    $value->fill(['value' => $valueData['value'], 'position' => $valuePosition])->save();
                }
            }
        });
    }

    /**
     * @param  Collection<int, ProductOption>  $existing
     * @param  list<OptionData>  $options
     *
     * @throws ValidationException
     */
    protected function ensureChangesAreAllowed(Collection $existing, array $options, bool $hasSkus): void
    {
        $errors = [];

        foreach ($options as $index => $data) {
            $option = $existing->get($data['id'] ?? 0);

            if ($data['id'] !== null && $option === null) {
                $errors["options.$index.id"] = __('This option no longer exists. Reload the page and try again.');

                continue;
            }

            if ($option === null && $hasSkus) {
                $errors["options.$index.name"] = __("Delete this product's SKUs before adding an option.");
            }

            $values = $option->values ?? new Collection;
            $keptIds = array_column($data['values'], 'id');

            foreach ($data['values'] as $valueIndex => $valueData) {
                if ($valueData['id'] !== null && ! $values->contains('id', $valueData['id'])) {
                    $errors["options.$index.values.$valueIndex.id"] = __('This value no longer exists. Reload the page and try again.');
                }
            }

            $usedLabels = $values
                ->filter(fn (ProductOptionValue $value): bool => (bool) $value->getAttribute('skus_exists') && ! in_array($value->id, $keptIds, true))
                ->pluck('value');

            if ($usedLabels->isNotEmpty()) {
                $errors["options.$index.values"] = __('Delete the SKUs that use :values before removing it.', [
                    'values' => $usedLabels->join(', '),
                ]);
            }
        }

        $removed = $existing->except(array_filter(array_column($options, 'id')));

        if ($hasSkus && $removed->isNotEmpty()) {
            $errors['options'] = __("Delete this product's SKUs before removing the option :names.", [
                'names' => $removed->pluck('name')->join(', '),
            ]);
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }

    /**
     * @param  Collection<int, ProductOption>  $existing
     * @param  list<OptionData>  $options
     */
    protected function deleteRemoved(Collection $existing, array $options): void
    {
        $keptOptionIds = array_column($options, 'id');
        $keptValueIds = array_column(array_merge(...array_column($options, 'values')), 'id');

        foreach ($existing as $option) {
            if (! in_array($option->id, $keptOptionIds, true)) {
                $option->delete();

                continue;
            }

            $option->values
                ->reject(fn (ProductOptionValue $value): bool => in_array($value->id, $keptValueIds, true))
                ->each(fn (ProductOptionValue $value) => $value->delete());
        }
    }

    /**
     * Give renamed rows a temporary label first, so that labels can be swapped
     * without breaking the unique indexes halfway through.
     *
     * @param  Collection<int, ProductOption>  $existing
     * @param  list<OptionData>  $options
     */
    protected function releaseChangedLabels(Collection $existing, array $options): void
    {
        foreach ($options as $data) {
            $option = $existing->get($data['id'] ?? 0);

            if ($option === null) {
                continue;
            }

            if ($option->name !== $data['name']) {
                $option->update(['name' => (string) Str::uuid()]);
            }

            foreach ($data['values'] as $valueData) {
                $value = $option->values->firstWhere('id', $valueData['id']);

                if ($value !== null && $value->value !== $valueData['value']) {
                    $value->update(['value' => (string) Str::uuid()]);
                }
            }
        }
    }
}
