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
        Schema::table('employees', function (Blueprint $table): void {
            $table->dropForeign(['territorial_unit_id']);
            $table->dropColumn([
                'territorial_unit_id',
                'address_post_code',
                'address_thoroughfare',
                'address_locator_designator',
                'address_locator_name',
            ]);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('employees', function (Blueprint $table): void {
            $table->unsignedInteger('territorial_unit_id')->nullable();
            $table->string('address_post_code', 12)->nullable();
            $table->string('address_thoroughfare')->nullable();
            $table->string('address_locator_designator')->nullable();
            $table->string('address_locator_name')->nullable();
            $table->foreign('territorial_unit_id')
                ->references('system_number')
                ->on('territorial_units')
                ->nullOnDelete();
        });
    }
};
