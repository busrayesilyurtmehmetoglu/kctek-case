<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('people', function (Blueprint $table) {
            // Eksik olan indeksler
            $table->index('country', 'idx_people_country');
            $table->index('city', 'idx_people_city');
            $table->index('created_at', 'idx_people_created_at');
            
            // Composite indeksler (sık kullanılan kombinasyonlar için)
            $table->index(['first_name', 'last_name'], 'idx_people_full_name');
            $table->index(['country', 'city'], 'idx_people_country_city');
            $table->index(['created_at', 'country'], 'idx_people_created_country');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('people', function (Blueprint $table) {
            // Eksik indeksleri kaldır
            $table->dropIndex('idx_people_country');
            $table->dropIndex('idx_people_city');
            $table->dropIndex('idx_people_created_at');
            
            // Composite indeksleri kaldır
            $table->dropIndex('idx_people_full_name');
            $table->dropIndex('idx_people_country_city');
            $table->dropIndex('idx_people_created_country');
        });
        
        // Partial index'i kaldır
        DB::statement('DROP INDEX IF EXISTS idx_people_age_active');
    }
};
