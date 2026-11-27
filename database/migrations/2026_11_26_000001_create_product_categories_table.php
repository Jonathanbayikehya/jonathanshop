<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80)->unique();
            $table->string('legacy_key', 32)->nullable()->unique();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::table('products', function (Blueprint $table) {
            $table->foreignId('category_id')->nullable()->after('category')->constrained('categories')->nullOnDelete();
        });

        $now = now();
        $accessoryId = DB::table('categories')->insertGetId([
            'name' => 'Accessoire téléphone', 'legacy_key' => 'accessory', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now,
        ]);
        $sandalId = DB::table('categories')->insertGetId([
            'name' => 'Sandale', 'legacy_key' => 'sandal', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now,
        ]);

        DB::table('products')->where('category', 'accessory')->update(['category_id' => $accessoryId]);
        DB::table('products')->where('category', 'sandal')->update(['category_id' => $sandalId]);
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropConstrainedForeignId('category_id');
        });

        Schema::dropIfExists('categories');
    }
};
