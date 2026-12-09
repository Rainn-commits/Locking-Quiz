<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('quiz_attempts', function (Blueprint $table) {
            if (! Schema::hasColumn('quiz_attempts', 'points_earned')) {
                $table->unsignedInteger('points_earned')->nullable()->after('correct_answers');
            }
            if (! Schema::hasColumn('quiz_attempts', 'points_total')) {
                $table->unsignedInteger('points_total')->nullable()->after('points_earned');
            }
        });
    }

    public function down(): void
    {
        Schema::table('quiz_attempts', function (Blueprint $table) {
            $table->dropColumn(['points_earned', 'points_total']);
        });
    }
};
