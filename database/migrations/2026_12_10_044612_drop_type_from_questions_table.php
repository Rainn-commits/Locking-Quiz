<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('questions', 'type')) {
            Schema::table('questions', function (Blueprint $table) {
                $table->dropColumn('type');
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasColumn('questions', 'type')) {
            Schema::table('questions', function (Blueprint $table) {
                $table->string('type', 20)->default('pilihan-ganda')->after('prompt');
            });
        }
    }
};
