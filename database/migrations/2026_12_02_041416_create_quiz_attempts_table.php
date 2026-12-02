<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('quiz_attempts')) {
            Schema::create('quiz_attempts', function (Blueprint $table) {
                $table->id();
                $table->foreignId('quiz_id')->constrained()->cascadeOnDelete();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->timestamp('started_at');
                $table->timestamp('submitted_at')->nullable();
                $table->unsignedSmallInteger('score')->nullable();
                $table->boolean('is_passed')->nullable();
                $table->unsignedSmallInteger('total_questions');
                $table->unsignedSmallInteger('correct_answers')->default(0);
                $table->timestamps();

                $table->index(['quiz_id', 'user_id']);
                $table->index(['quiz_id', 'submitted_at']);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('quiz_attempts');
    }
};
