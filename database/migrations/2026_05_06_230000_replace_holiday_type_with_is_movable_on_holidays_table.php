<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('holidays', function (Blueprint $table): void {
            $table->boolean('is_movable')->default(true)->after('name')->index();
        });

        DB::table('holidays')
            ->where('holiday_type', 'movable')
            ->update(['is_movable' => true]);

        DB::table('holidays')
            ->where('holiday_type', 'fixed')
            ->update(['is_movable' => false]);

        Schema::table('holidays', function (Blueprint $table): void {
            $table->dropIndex(['holiday_type']);
            $table->dropColumn('holiday_type');
        });
    }

    public function down(): void
    {
        Schema::table('holidays', function (Blueprint $table): void {
            $table->string('holiday_type')->default('movable')->index();
        });

        DB::table('holidays')
            ->where('is_movable', true)
            ->update(['holiday_type' => 'movable']);

        DB::table('holidays')
            ->where('is_movable', false)
            ->update(['holiday_type' => 'fixed']);

        Schema::table('holidays', function (Blueprint $table): void {
            $table->dropIndex(['is_movable']);
            $table->dropColumn('is_movable');
        });
    }
};
