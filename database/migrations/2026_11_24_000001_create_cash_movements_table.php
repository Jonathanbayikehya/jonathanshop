<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('cash_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cash_register_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->enum('type', ['opening', 'sale', 'debt_payment', 'income', 'expense'])->index();
            $table->enum('direction', ['in', 'out']);
            $table->string('label', 180);
            $table->decimal('amount', 15, 2);
            $table->enum('currency', ['CDF', 'USD']);
            $table->decimal('exchange_rate', 12, 2);
            $table->string('source_type', 40)->nullable();
            $table->unsignedBigInteger('source_id')->nullable();
            $table->timestamps();
            $table->index(['cash_register_id', 'created_at']);
            $table->index(['source_type', 'source_id']);
        });

        $rate = (float) (DB::table('settings')->value('default_usd_to_cdf_rate') ?? 2350);
        $now = now();

        foreach (DB::table('cash_registers')->orderBy('id')->get() as $register) {
            foreach ([['CDF', (float) $register->opening_cdf], ['USD', (float) $register->opening_usd]] as [$currency, $amount]) {
                if ($amount <= 0) continue;
                DB::table('cash_movements')->insert([
                    'cash_register_id' => $register->id, 'user_id' => $register->user_id,
                    'type' => 'opening', 'direction' => 'in', 'label' => 'Fond initial',
                    'amount' => $amount, 'currency' => $currency, 'exchange_rate' => $rate,
                    'source_type' => 'cash_register', 'source_id' => $register->id,
                    'created_at' => $register->opened_at, 'updated_at' => $now,
                ]);
            }
        }

        foreach (DB::table('sales')->whereNotNull('cash_register_id')->where('paid_amount', '>', 0)->orderBy('id')->get() as $sale) {
            DB::table('cash_movements')->insert([
                'cash_register_id' => $sale->cash_register_id, 'user_id' => $sale->user_id,
                'type' => 'sale', 'direction' => 'in', 'label' => 'Vente #'.str_pad((string) $sale->id, 6, '0', STR_PAD_LEFT),
                'amount' => $sale->paid_amount, 'currency' => $sale->currency, 'exchange_rate' => $sale->exchange_rate,
                'source_type' => 'sale', 'source_id' => $sale->id,
                'created_at' => $sale->sold_at, 'updated_at' => $now,
            ]);
        }

        foreach (DB::table('debt_payments')->whereNotNull('cash_register_id')->orderBy('id')->get() as $payment) {
            DB::table('cash_movements')->insert([
                'cash_register_id' => $payment->cash_register_id, 'user_id' => $payment->user_id,
                'type' => 'debt_payment', 'direction' => 'in', 'label' => 'Règlement de dette · vente #'.str_pad((string) $payment->sale_id, 6, '0', STR_PAD_LEFT),
                'amount' => $payment->amount_paid, 'currency' => $payment->currency, 'exchange_rate' => $payment->exchange_rate,
                'source_type' => 'debt_payment', 'source_id' => $payment->id,
                'created_at' => $payment->paid_at, 'updated_at' => $now,
            ]);
        }

        foreach (DB::table('expenses')->orderBy('id')->get() as $expense) {
            DB::table('cash_movements')->insert([
                'cash_register_id' => $expense->cash_register_id, 'user_id' => $expense->user_id,
                'type' => 'expense', 'direction' => 'out', 'label' => $expense->label,
                'amount' => $expense->amount, 'currency' => $expense->currency, 'exchange_rate' => $expense->exchange_rate,
                'source_type' => 'expense', 'source_id' => $expense->id,
                'created_at' => $expense->spent_at, 'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('cash_movements');
    }
};
