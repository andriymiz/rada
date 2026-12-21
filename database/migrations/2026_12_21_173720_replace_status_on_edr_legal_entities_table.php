<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('edr_legal_entities', function (Blueprint $table): void {
            $table->dropColumn('status');
        });

        Schema::table('edr_legal_entities', function (Blueprint $table): void {
            $table->unsignedTinyInteger('status')->after('opf')->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('edr_legal_entities', function (Blueprint $table): void {
            $table->dropColumn('status');
        });

        Schema::table('edr_legal_entities', function (Blueprint $table): void {
            $table->string('status')->after('opf')->default('невизначено');
        });
    }
};
