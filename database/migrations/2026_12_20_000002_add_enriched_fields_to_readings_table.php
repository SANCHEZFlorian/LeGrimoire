<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('readings', function (Blueprint $table) {
            if (!Schema::hasColumn('readings', 'price')) {
                $table->decimal('price', 8, 2)->nullable();
            }
            if (!Schema::hasColumn('readings', 'purchase_url')) {
                $table->string('purchase_url', 500)->nullable();
            }
            if (!Schema::hasColumn('readings', 'favorite_character')) {
                $table->string('favorite_character', 255)->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('readings', function (Blueprint $table) {
            foreach (['price', 'purchase_url', 'favorite_character'] as $col) {
                if (Schema::hasColumn('readings', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
