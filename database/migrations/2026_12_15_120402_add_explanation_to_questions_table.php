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
    // Pakai pengecekan karena folder migration tidak sepenuhnya mencerminkan database asli.
    if (! Schema::hasColumn('questions', 'explanation')) {
        Schema::table('questions', function (Blueprint $table) {
            $table->text('explanation')->nullable()->after('image_path');
        });
    }
}

   public function down(): void
{
    if (Schema::hasColumn('questions', 'explanation')) {
        Schema::table('questions', function (Blueprint $table) {
            $table->dropColumn('explanation');
        });
    }
}
};
