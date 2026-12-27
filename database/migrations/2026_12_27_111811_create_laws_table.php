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
        Schema::create('law_organizations', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('short_name');
            $table->string('genitive_name')->nullable();
            $table->string('edrpou', 8)->nullable();
            $table->timestamps();
        });

        Schema::create('laws', function (Blueprint $table) {
            $table->id();
            $table->string('number', 20)->index();
            $table->text('title');
            $table->unsignedTinyInteger('status');
            $table->unsignedSmallInteger('type');
            $table->foreignId('adopter_id');
            $table->foreign('adopter_id')
                ->references('id')
                ->on('law_organizations')
                ->restrictOnDelete();
            $table->date('adopter_date')->nullable();
            $table->string('adopter_number', 100)->nullable();
            $table->date('current_edition_date')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('laws');
        Schema::dropIfExists('law_organizations');
    }
};
