<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        DB::statement("ALTER TABLE cash_movements MODIFY type ENUM('opening','sale','debt_payment','income','expense','refund') NOT NULL");
        Schema::create('sale_edits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sale_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('reason', 500);
            $table->json('before_values');
            $table->json('after_values');
            $table->timestamps();
            $table->index(['sale_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sale_edits');
        DB::statement("ALTER TABLE cash_movements MODIFY type ENUM('opening','sale','debt_payment','income','expense') NOT NULL");
    }
};
