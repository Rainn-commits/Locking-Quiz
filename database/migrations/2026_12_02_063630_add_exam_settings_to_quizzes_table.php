<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('quizzes', function (Blueprint $table) {
            if (! Schema::hasColumn('quizzes', 'access_code')) {
                $table->string('access_code', 10)->nullable()->unique()->after('status');
            }
            if (! Schema::hasColumn('quizzes', 'max_violations')) {
                $table->unsignedTinyInteger('max_violations')->default(3)->after('access_code');
            }
        });
    }

    public function down(): void
    {
        Schema::table('quizzes', function (Blueprint $table) {
            if (Schema::hasColumn('quizzes', 'access_code')) {
                $table->dropUnique(['access_code']);
                $table->dropColumn('access_code');
            }
            if (Schema::hasColumn('quizzes', 'max_violations')) {
                $table->dropColumn('max_violations');
            }
        });
    }
};
