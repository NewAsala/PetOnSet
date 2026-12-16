<?php

use App\Enums\PaymentMethodEnum;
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
        Schema::create('sales', function (Blueprint $table) {
            $table->id();
            $table->string('invoice_number')->unique();
            $table->decimal('subtotal', 18, 2)->nullable();
            $table->decimal('discount', 18, 2)->nullable();
            $table->decimal('total', 18, 2)->nullable();
            $table->decimal('paid', 18, 8)->nullable();
            $table->decimal('exchange_rate', 18, 6);
            $table->decimal('remaining_amount', 18, 8)->nullable();
            $table->string('payment_method')->default(PaymentMethodEnum::CASH->value);
            $table->string('status')->nullable();

            $table->unsignedBigInteger('user_id');
            $table->foreign('user_id')->references('id')->on('users');

            $table->unsignedBigInteger('customer_id')->nullable();
            $table->foreign('customer_id')->references('id')->on('customers')->nullOnDelete();

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sales');
    }
};
