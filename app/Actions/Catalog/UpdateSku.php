<?php

namespace App\Actions\Catalog;

use App\Models\Sku;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class UpdateSku
{
    /**
     * Update the SKU, changing its stock only if nobody else has since the form loaded.
     *
     * When the admin left the stock as it was, the current stock is kept, so that
     * saving a price never undoes a sale made in the meantime.
     *
     * @param  array{code: string, price_cents: int, compare_at_price_cents: int|null, is_active: bool}  $attributes
     *
     * @throws ValidationException
     */
    public function handle(Sku $sku, array $attributes, int $stock, int $expectedStock, User $user): void
    {
        try {
            DB::transaction(function () use ($sku, $attributes, $stock, $expectedStock, $user): void {
                $sku = Sku::query()->lockForUpdate()->findOrFail($sku->id);
                $currentStock = $sku->stock;

                $sku->fill($attributes);

                if ($stock !== $expectedStock) {
                    if ($currentStock !== $expectedStock) {
                        throw ValidationException::withMessages([
                            'stock' => __('The stock changed to :stock while you were editing. Check it and save again.', ['stock' => $currentStock]),
                        ]);
                    }

                    $sku->stock = $stock;

                    DB::afterCommit(fn () => Log::info('Stock adjusted.', [
                        'sku_id' => $sku->id,
                        'user_id' => $user->id,
                        'from' => $currentStock,
                        'to' => $stock,
                    ]));
                }

                $sku->save();
            });
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages([
                'code' => __('validation.unique', ['attribute' => 'code']),
            ]);
        }
    }
}
