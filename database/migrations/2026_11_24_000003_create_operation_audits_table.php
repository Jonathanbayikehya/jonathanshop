<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        DB::statement("ALTER TABLE sales MODIFY status ENUM('paid','credit','cancelled') NOT NULL");
        DB::statement("ALTER TABLE cash_movements MODIFY type ENUM('opening','sale','debt_payment','income','expense','refund','adjustment') NOT NULL");
        Schema::table('cash_movements', function (Blueprint $table) {
            $table->timestamp('voided_at')->nullable()->after('source_id');
            $table->unsignedBigInteger('voided_by')->nullable()->after('voided_at');
        });
        Schema::create('operation_audits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('operation_type', 50);
            $table->unsignedBigInteger('operation_id')->nullable();
            $table->string('action', 30);
            $table->string('summary', 255);
            $table->string('reason', 500)->nullable();
            $table->json('before_values')->nullable();
            $table->json('after_values')->nullable();
            $table->timestamps();
            $table->index(['operation_type', 'operation_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('operation_audits');
        Schema::table('cash_movements', function (Blueprint $table) {
            $table->dropColumn(['voided_at', 'voided_by']);
        });
        DB::statement("ALTER TABLE cash_movements MODIFY type ENUM('opening','sale','debt_payment','income','expense','refund') NOT NULL");
        DB::statement("ALTER TABLE sales MODIFY status ENUM('paid','credit') NOT NULL");
    }
};
