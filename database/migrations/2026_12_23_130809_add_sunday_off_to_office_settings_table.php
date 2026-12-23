<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasTable('office_settings')) {
            Schema::table('office_settings', function (Blueprint $table) {
                if (!Schema::hasColumn('office_settings', 'sunday_off')) {
                    $table->boolean('sunday_off')->default(false);
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('office_settings')) {
            Schema::table('office_settings', function (Blueprint $table) {
                if (Schema::hasColumn('office_settings', 'sunday_off')) {
                    $table->dropColumn('sunday_off');
                }
            });
        }
    }
};
