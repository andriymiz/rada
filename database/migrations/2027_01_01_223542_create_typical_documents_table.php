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
        Schema::create('typical_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('section_id')
                ->constrained('typical_document_sections')
                ->restrictOnDelete();
            $table->foreignId('subsection_id')
                ->nullable()
                ->constrained('typical_document_sections')
                ->nullOnDelete();
            $table->unsignedSmallInteger('number')->unique();
            $table->text('description');
            $table->string('retention_naf')->nullable();
            $table->string('retention_non_naf')->nullable();
            $table->text('note')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('typical_documents');
    }
};
