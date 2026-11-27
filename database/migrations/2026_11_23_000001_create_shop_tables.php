<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('shop_name')->default('Jonathan Shop');
            $table->decimal('default_usd_to_cdf_rate', 12, 2)->default(2350);
            $table->unsignedInteger('low_stock_threshold')->default(3);
            $table->timestamps();
        });

        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('name')->index();
            $table->enum('category', ['accessory', 'sandal']);
            $table->string('attribute_1')->nullable();
            $table->string('attribute_2')->nullable();
            $table->decimal('purchase_price', 15, 2);
            $table->decimal('sale_price', 15, 2);
            $table->enum('currency', ['CDF', 'USD'])->default('CDF');
            $table->unsignedInteger('stock_qty')->default(0);
            $table->unsignedInteger('min_stock_alert')->default(3);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('cash_registers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->decimal('opening_cdf', 15, 2)->default(0);
            $table->decimal('opening_usd', 15, 2)->default(0);
            $table->decimal('expected_cdf', 15, 2)->default(0);
            $table->decimal('expected_usd', 15, 2)->default(0);
            $table->decimal('actual_cdf', 15, 2)->nullable();
            $table->decimal('actual_usd', 15, 2)->nullable();
            $table->enum('status', ['open', 'closed'])->default('open')->index();
            $table->unsignedTinyInteger('open_lock')->nullable()->unique();
            $table->timestamp('opened_at')->index();
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->enum('type', ['in', 'out', 'adjustment']);
            $table->unsignedInteger('quantity');
            $table->decimal('unit_cost', 15, 2)->nullable();
            $table->enum('currency', ['CDF', 'USD'])->default('CDF');
            $table->string('note')->nullable();
            $table->timestamps();
        });

        Schema::create('sales', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('cash_register_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('customer_name')->nullable();
            $table->string('customer_phone')->nullable();
            $table->decimal('total_amount', 15, 2);
            $table->decimal('discount', 15, 2)->default(0);
            $table->decimal('paid_amount', 15, 2)->default(0);
            $table->decimal('due_amount', 15, 2)->default(0);
            $table->enum('currency', ['CDF', 'USD']);
            $table->decimal('exchange_rate', 12, 2);
            $table->enum('status', ['paid', 'credit'])->index();
            $table->timestamp('sold_at')->index();
            $table->timestamps();
        });

        Schema::create('sale_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sale_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->string('product_name');
            $table->unsignedInteger('quantity');
            $table->decimal('unit_price', 15, 2);
            $table->decimal('purchase_price_snapshot', 15, 2);
            $table->decimal('subtotal', 15, 2);
            $table->timestamps();
        });

        Schema::create('debt_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sale_id')->constrained()->restrictOnDelete();
            $table->foreignId('cash_register_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->decimal('amount_paid', 15, 2);
            $table->decimal('applied_amount', 15, 2);
            $table->enum('currency', ['CDF', 'USD']);
            $table->decimal('exchange_rate', 12, 2);
            $table->timestamp('paid_at')->index();
            $table->timestamps();
        });

        Schema::create('expenses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cash_register_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('label');
            $table->decimal('amount', 15, 2);
            $table->enum('currency', ['CDF', 'USD']);
            $table->decimal('exchange_rate', 12, 2);
            $table->timestamp('spent_at')->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('expenses');
        Schema::dropIfExists('debt_payments');
        Schema::dropIfExists('sale_items');
        Schema::dropIfExists('sales');
        Schema::dropIfExists('stock_movements');
        Schema::dropIfExists('cash_registers');
        Schema::dropIfExists('products');
        Schema::dropIfExists('settings');
    }
};
