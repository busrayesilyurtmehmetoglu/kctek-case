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
        Schema::create('cities', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->comment('Şehir adı');
            $table->foreignId('country_id')->constrained('countries')->onDelete('cascade');
            $table->timestamps();
            
            // Indexes
            $table->index('name');
            $table->index('country_id');
            
            // Unique constraint for city name within a country
            $table->unique(['name', 'country_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('cities');
    }
};
