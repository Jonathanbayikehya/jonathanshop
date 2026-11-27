<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('debt_payments', function (Blueprint $table) {
            $table->timestamp('voided_at')->nullable()->index();
            $table->unsignedBigInteger('voided_by')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('debt_payments', function (Blueprint $table) {
            $table->dropColumn(['voided_at', 'voided_by']);
        });
    }
};
