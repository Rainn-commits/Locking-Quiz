<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('question_options', function (Blueprint $table) {
            // Pilihan jawaban boleh berupa teks, gambar, atau keduanya.
            $table->string('image_path')->nullable()->after('option_text');
            $table->string('option_text')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('question_options', function (Blueprint $table) {
            $table->dropColumn('image_path');
        });
    }
};
