<?php

declare(strict_types=1);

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
        Schema::create('attendance_logs', function (Blueprint $table): void {
            $table->id();
            $table->string('device_sn')->index();
            $table->string('emp_pin')->index();
            $table->dateTime('punch_time')->index();
            $table->unsignedTinyInteger('punch_state')->default(0);
            $table->unsignedTinyInteger('verify_mode')->default(1);
            $table->string('work_code')->nullable();
            $table->timestamps();

            $table->unique(['device_sn', 'emp_pin', 'punch_time']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('attendance_logs');
    }
};
