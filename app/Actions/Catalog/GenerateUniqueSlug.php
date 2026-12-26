<?php

namespace App\Actions\Catalog;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Str;

class GenerateUniqueSlug
{
    /**
     * Build a slug from a name, adding a number when it is already taken.
     *
     * Deleted products keep their slug, so they count as taken too.
     *
     * @param  class-string<Category|Product>  $model
     */
    public function handle(string $model, string $name): string
    {
        $base = Str::limit(Str::slug($name), 240, '') ?: Str::lower(Str::random(8));
        $slug = $base;
        $suffix = 2;

        while ($model::query()->withoutGlobalScope(SoftDeletingScope::class)->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$suffix++;
        }

        return $slug;
    }
}
