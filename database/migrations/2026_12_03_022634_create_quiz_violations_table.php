<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('quiz_violations')) {
            return;
        }

        Schema::create('quiz_violations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quiz_attempt_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('type', 30);
            $table->string('detail', 255)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['quiz_attempt_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quiz_violations');
    }
};
