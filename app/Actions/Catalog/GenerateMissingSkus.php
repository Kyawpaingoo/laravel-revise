<?php

namespace App\Actions\Catalog;

use App\Models\Product;
use App\Models\ProductOption;
use App\Models\ProductOptionValue;
use App\Models\Sku;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class GenerateMissingSkus
{
    /**
     * Create a SKU for every combination of option values that has none yet.
     *
     * Existing SKUs are left alone. A product without options gets one SKU
     * without values. Returns the number of SKUs created.
     */
    public function handle(Product $product): int
    {
        // Another product may claim one of the codes between checking and inserting.
        return retry(3, fn (): int => $this->generate($product), when: fn (\Throwable $exception): bool => $exception instanceof UniqueConstraintViolationException);
    }

    protected function generate(Product $product): int
    {
        return DB::transaction(function () use ($product): int {
            $product = Product::query()->lockForUpdate()->findOrFail($product->id);

            $existing = $product->skus()->with('optionValues')->get()
                ->mapWithKeys(fn (Sku $sku): array => [$this->combinationKey($sku->optionValues->all()) => true]);

            /** @var list<list<ProductOptionValue>> $combinations */
            $combinations = Arr::crossJoin(...$product->options()->with('values')->get()
                ->map(fn (ProductOption $option): array => $option->values->all())
                ->all());

            $missing = array_filter(
                $combinations,
                fn (array $values): bool => ! $existing->has($this->combinationKey($values)),
            );

            $prefix = $this->codePart($product->slug, 'P'.$product->id, 100);
            $takenCodes = array_fill_keys(
                Sku::query()->where('code', 'like', $prefix.'%')->pluck('code')->map(Str::upper(...))->all(),
                true,
            );

            foreach ($missing as $values) {
                $code = $this->uniqueCode($prefix, $values, $takenCodes);
                $takenCodes[$code] = true;

                $product->skus()->create(['code' => $code])
                    ->optionValues()->attach(array_column($values, 'id'));
            }

            return count($missing);
        });
    }

    /**
     * Identify a combination by its value ids, whatever order they come in.
     *
     * @param  array<int, ProductOptionValue>  $values
     */
    protected function combinationKey(array $values): string
    {
        return collect($values)->pluck('id')->sort()->join('-');
    }

    /**
     * Build a code like CLASSIC-COTTON-TEE-M-BLACK, adding a number when it is taken.
     *
     * @param  list<ProductOptionValue>  $values
     * @param  array<string, true>  $takenCodes
     */
    protected function uniqueCode(string $prefix, array $values, array $takenCodes): string
    {
        $base = implode('-', [
            $prefix,
            ...array_map(fn (ProductOptionValue $value): string => $this->codePart($value->value, 'V'.$value->id, 40), $values),
        ]);
        $code = $base;
        $suffix = 2;

        while (isset($takenCodes[$code])) {
            $code = $base.'-'.$suffix++;
        }

        return $code;
    }

    /**
     * Turn a label into an uppercase code part. Labels without any letters or
     * digits that can be written in ASCII, e.g. Thai ones, use the fallback.
     */
    protected function codePart(string $label, string $fallback, int $limit): string
    {
        $slug = Str::slug(str_replace(['.', ',', '/'], '-', $label));
        $part = Str::upper(rtrim(Str::substr($slug, 0, $limit), '-'));

        return $part === '' ? $fallback : $part;
    }
}
