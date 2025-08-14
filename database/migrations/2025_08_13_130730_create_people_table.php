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
        Schema::create('people', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('first_name', 100)->comment('Ad');
            $table->string('last_name', 100)->comment('Soyad');
            $table->string('email', 255)->comment('E-posta adresi'); // unique kısıtlaması kaldırıldı
            $table->string('national_id', 50)->nullable()->comment('TC Kimlik No'); // unique kısıtlaması kaldırıldı
            $table->string('currency', 10)->nullable()->comment('Para birimi');
            $table->string('phone', 20)->nullable()->comment('Telefon numarası');
            $table->date('birth_date')->nullable()->comment('Doğum tarihi');
            $table->timestamps();
            
            // Foreign key relationships
            $table->foreignId('country_id')->nullable()->constrained('countries')->onDelete('set null');
            $table->foreignId('city_id')->nullable()->constrained('cities')->onDelete('set null');
            $table->foreignId('district_id')->nullable()->constrained('districts')->onDelete('set null');
            
            // Basic indexes for better performance
            $table->index('first_name');
            $table->index('last_name');
            $table->index('email');
            $table->index('national_id');
            $table->index('country_id');
            $table->index('city_id');
            $table->index('district_id');
            $table->index('birth_date');
            $table->index('created_at');
            
            // Composite indexes for common queries
            $table->index(['first_name', 'last_name'], 'idx_people_full_name');
            $table->index(['country_id', 'city_id'], 'idx_people_country_city');
            $table->index(['created_at', 'country_id'], 'idx_people_created_country');
        });
        
        // Add check constraints using raw SQL (only for PostgreSQL)
        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE people ADD CONSTRAINT check_email_format CHECK (email ~* '^[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+\\.[A-Za-z]{2,}$')");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('people');
    }
};
