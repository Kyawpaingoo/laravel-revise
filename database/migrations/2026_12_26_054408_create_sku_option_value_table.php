<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('sku_option_value', function (Blueprint $table) {
            $table->foreignId('sku_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_option_value_id')->index()->constrained()->cascadeOnDelete();

            $table->primary(['sku_id', 'product_option_value_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sku_option_value');
    }
};
