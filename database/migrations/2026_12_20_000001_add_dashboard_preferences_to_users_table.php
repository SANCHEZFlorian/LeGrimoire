<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'dashboard_widgets')) {
                $table->json('dashboard_widgets')->nullable();
            }
            if (!Schema::hasColumn('users', 'enable_theme_effects')) {
                $table->boolean('enable_theme_effects')->default(true);
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'dashboard_widgets')) {
                $table->dropColumn('dashboard_widgets');
            }
            if (Schema::hasColumn('users', 'enable_theme_effects')) {
                $table->dropColumn('enable_theme_effects');
            }
        });
    }
};
