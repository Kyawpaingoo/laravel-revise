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
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('gateway');
            $table->string('status')->default('pending');
            $table->bigInteger('amount_cents');
            $table->string('currency', 3);
            $table->string('invoice_no', 20)->unique();
            $table->text('payment_token')->nullable();
            $table->text('payment_url')->nullable();
            $table->string('tran_ref')->nullable();
            $table->string('resp_code')->nullable();
            $table->string('channel_code')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->json('response')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
