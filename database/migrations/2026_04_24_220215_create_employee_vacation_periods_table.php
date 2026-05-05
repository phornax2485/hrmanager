<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employee_vacation_periods', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('employee_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('period_year');
            $table->unsignedInteger('total_days')->default(10);
            $table->unsignedInteger('days_used')->default(0);
            $table->unsignedInteger('days_available')->default(10);
            $table->boolean('is_active')->default(true)->index();
            $table->date('activated_at')->nullable();
            $table->timestamps();

            $table->unique(['employee_id', 'period_year']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_vacation_periods');
    }
};
