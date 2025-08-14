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
        Schema::table('people', function (Blueprint $table) {
            // String location alanlarını kaldır
            $table->dropColumn(['country', 'city', 'district']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('people', function (Blueprint $table) {
            // String location alanlarını geri ekle
            $table->string('country', 100)->nullable()->comment('Ülke');
            $table->string('city', 100)->nullable()->comment('Şehir');
            $table->string('district', 100)->nullable()->comment('İlçe');
        });
    }
};
