<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('edr_legal_entities', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 510);
            $table->string('short_name', 510)->nullable();
            $table->string('edrpou', 8)->index();
            $table->string('opf');
            $table->string('status');
            $table->string('registration')->nullable();
            $table->text('purpose')->nullable();
            $table->json('founders')->nullable();
            $table->json('signers')->nullable();
            $table->text('managing_paper')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('edr_legal_entities');
    }
};
