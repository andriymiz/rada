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
        Schema::table('legal_base_acts', function (Blueprint $table) {
            $table->foreignId('group_id')
                ->nullable()
                ->constrained('legal_base_groups')
                ->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('legal_base_acts', function (Blueprint $table) {
            $table->dropConstrainedForeignId('group_id');
        });
    }
};
