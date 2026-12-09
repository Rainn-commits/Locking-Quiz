<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('quiz_attempts', 'violation_offset')) {
            Schema::table('quiz_attempts', function (Blueprint $table) {
                $table->unsignedInteger('violation_offset')->default(0)->after('points_total');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('quiz_attempts', 'violation_offset')) {
            Schema::table('quiz_attempts', function (Blueprint $table) {
                $table->dropColumn('violation_offset');
            });
        }
    }
};
