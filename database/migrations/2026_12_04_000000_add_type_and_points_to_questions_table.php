<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('questions', function (Blueprint $table) {
            if (!Schema::hasColumn('questions', 'type')) {
                $table->string('type', 20)->default('pilihan-ganda')->after('prompt');
            }
            if (!Schema::hasColumn('questions', 'points')) {
                $table->unsignedSmallInteger('points')->default(1)->after('type');
            }
        });
    }
    public function down(): void
    {
        Schema::table('questions', function (Blueprint $table) {
            if (Schema::hasColumn('questions', 'points')) {
                $table->dropColumn('points');
            }
            if (Schema::hasColumn('questions', 'type')) {
                $table->dropColumn('type');
            }
        });
    }
};