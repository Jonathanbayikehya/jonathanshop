<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('offline_action_receipts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->uuid('client_action_id');
            $table->string('request_hash', 64);
            $table->unsignedSmallInteger('response_status')->nullable();
            $table->text('response_location')->nullable();
            $table->longText('response_body')->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'client_action_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('offline_action_receipts');
    }
};
