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
        Schema::create('answers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('attempt_id')->constrained('attempts')->cascadeOnDelete();
            $table->foreignId('question_id')->constrained('questions')->cascadeOnDelete();
            $table->json('answer_value'); // Flexible storage:
                                         // boolean: true/false
                                         // single_choice: option_id
                                         // multiple_choice: [option_id1, option_id2]
                                         // number: numerical_value
                                         // text: string_value
            $table->integer('marks_obtained')->default(0);
            $table->integer('max_marks')->default(1);
            $table->boolean('is_correct')->default(false);
            $table->text('explanation')->nullable(); // Feedback for the answer
            $table->timestamps();

            $table->index('attempt_id');
            $table->index('question_id');
            $table->unique(['attempt_id', 'question_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('answers');
    }
};
