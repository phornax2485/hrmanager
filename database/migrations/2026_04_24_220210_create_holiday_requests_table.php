<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('holiday_requests', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('holiday_id')->constrained()->cascadeOnDelete();
            $table->date('requested_date')->nullable();
            $table->string('status')->default('pending')->index();
            $table->foreignId('supervisor_id')->nullable()->constrained('employees')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['user_id', 'holiday_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('holiday_requests');
    }
};
