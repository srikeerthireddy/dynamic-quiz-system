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
        Schema::create('questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quiz_id')->constrained('quizzes')->cascadeOnDelete();
            $table->string('type'); // 'boolean', 'single_choice', 'multiple_choice', 'number', 'text'
            $table->longText('question_text'); // Supports HTML/Rich text
            $table->string('image_url')->nullable(); // Local storage path or URL
            $table->string('video_url')->nullable(); // YouTube or video URL
            $table->integer('marks')->default(1);
            $table->integer('order')->default(0); // For question ordering
            $table->json('metadata')->nullable(); // Type-specific config (e.g., correct answer range for number)
            $table->timestamps();
            $table->softDeletes();

            $table->index('quiz_id');
            $table->index('type');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('questions');
    }
};
