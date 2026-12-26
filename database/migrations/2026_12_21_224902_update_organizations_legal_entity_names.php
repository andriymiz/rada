<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::table('organizations')
            ->whereNull('short_name')
            ->update(['short_name' => DB::raw('full_name')]);

        Schema::table('organizations', function (Blueprint $table) {
            $table->renameColumn('short_name', 'internal_name');
        });

        Schema::table('organizations', function (Blueprint $table) {
            $table->string('internal_name')->nullable(false)->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('organizations', function (Blueprint $table) {
            $table->renameColumn('internal_name', 'short_name');
        });

        Schema::table('organizations', function (Blueprint $table) {
            $table->string('short_name')->nullable()->change();
        });
    }
};
