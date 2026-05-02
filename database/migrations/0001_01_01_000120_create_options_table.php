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
        Schema::create('options', function (Blueprint $table) {
            $table->id();
            $table->foreignId('question_id')->constrained('questions')->cascadeOnDelete();
            $table->longText('option_text')->nullable(); // Can be null for image-only options
            $table->string('image_url')->nullable(); // Option image
            $table->boolean('is_correct')->default(false); // For single/multiple choice and boolean
            $table->integer('order')->default(0); // For option ordering
            $table->timestamps();
            $table->softDeletes();

            $table->index('question_id');
            $table->index('is_correct');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('options');
    }
};
