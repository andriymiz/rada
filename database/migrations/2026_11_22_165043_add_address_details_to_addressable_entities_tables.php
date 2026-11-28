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
        foreach (['organizations', 'organization_units', 'deputies', 'employees'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table): void {
                $table->string('address_post_code', 12)->nullable();
                $table->string('address_thoroughfare')->nullable();
                $table->string('address_locator_designator')->nullable();
                $table->string('address_locator_name')->nullable();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        foreach (['organizations', 'organization_units', 'deputies', 'employees'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table): void {
                $table->dropColumn([
                    'address_post_code',
                    'address_thoroughfare',
                    'address_locator_designator',
                    'address_locator_name',
                ]);
            });
        }
    }
};
