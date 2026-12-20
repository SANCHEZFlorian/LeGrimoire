<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('readings', function (Blueprint $table) {
            if (!Schema::hasColumn('readings', 'sub_genres')) {
                $table->json('sub_genres')->nullable();
            }
            if (!Schema::hasColumn('readings', 'era')) {
                $table->string('era', 120)->nullable();
            }
            if (!Schema::hasColumn('readings', 'moods')) {
                $table->json('moods')->nullable();
            }
        });

        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'custom_taxonomies')) {
                $table->json('custom_taxonomies')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('readings', function (Blueprint $table) {
            foreach (['sub_genres', 'era', 'moods'] as $col) {
                if (Schema::hasColumn('readings', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'custom_taxonomies')) {
                $table->dropColumn('custom_taxonomies');
            }
        });
    }
};
