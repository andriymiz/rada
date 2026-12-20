<?php

use App\Enums\LegalBaseActStatus;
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
        Schema::create('legal_base_acts', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('order')->default(0)->index();
            $table->string('title', 500);
            $table->string('number', 100)->index();
            $table->date('date');
            $table->text('publication');
            $table->unsignedTinyInteger('type');
            $table->string('adopter_name');
            $table->string('adopter_id', 100);
            $table->unsignedTinyInteger('status')->default(LegalBaseActStatus::NotDefined->value);
            $table->string('url');
            $table->longText('text')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('legal_base_acts');
    }
};
