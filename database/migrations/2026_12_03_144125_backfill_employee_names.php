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
        $employees = \App\Models\Employee::all();

        foreach ($employees as $employee) {
            $fullName = $employee->full_name;

            if ($fullName === null || $fullName === '') {
                continue;
            }

            // Check if full_name contains Devanagari (Nepali) characters
            if (preg_match('/\p{Devanagari}/u', $fullName)) {
                // Nepali name - populate full_name_ne
                \App\Models\Employee::where('id', $employee->id)->update([
                    'full_name_ne' => $fullName,
                    'full_name_en' => '',  // Keep empty since full_name is Nepali
                ]);
            } else {
                // English name - populate full_name_en
                \App\Models\Employee::where('id', $employee->id)->update([
                    'full_name_en' => $fullName,
                    'full_name_ne' => '',  // Keep empty since full_name is English
                ]);
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            //
        });
    }
};
