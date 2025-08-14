<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use App\Models\People;
use App\Models\Country;
use App\Models\City;
use App\Models\District;
use Faker\Factory as Faker;

class PeopleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $faker = Faker::create('tr_TR'); // Türkçe locale
        
        // Get existing data for realistic foreign keys
        $countries = Country::all();
        $cities = City::all();
        $districts = District::all();
        
        // Performance optimizations for large datasets
        $this->command->info("Preparing for large dataset insertion...");
        
        // Disable indexes temporarily for faster insertion
        DB::statement('SET autocommit = 0;');
        DB::statement('SET unique_checks = 0;');
        DB::statement('SET foreign_key_checks = 0;');
        DB::statement('SET session_replication_role = replica;');
        
        $batchSize = 10000; // Daha büyük batch size için performans
        $totalRecords = 10000000; // 10 milyon kayıt
        
        $this->command->info("Starting to generate {$totalRecords} people records...");
        
        // Create progress bar
        $progressBar = $this->command->getOutput()->createProgressBar($totalRecords);
        $progressBar->start();
        
        $records = [];
        $startTime = microtime(true);
        
        for ($i = 0; $i < $totalRecords; $i++) {
            $records[] = [
                'first_name' => $faker->firstName(),
                'last_name' => $faker->lastName(),
                'email' => $faker->unique()->safeEmail(),
                'national_id' => $faker->unique()->numerify('##########'), // 10 haneli TC kimlik
                'currency' => 'TRY', // Türk Lirası
                'phone' => $faker->numerify('+90 5## ### ## ##'),
                'birth_date' => $faker->dateTimeBetween('-80 years', '-18 years'),
                'country_id' => $countries->random()->id,
                'city_id' => $cities->random()->id,
                'district_id' => $districts->random()->id,
                'created_at' => now(),
                'updated_at' => now(),
            ];
            
            // Batch insert for better performance
            if (($i + 1) % $batchSize === 0) {
                People::insert($records);
                $records = [];
                
                // Update progress bar
                $progressBar->advance($batchSize);
                
                // Memory cleanup
                if (($i + 1) % 100000 === 0) {
                    gc_collect_cycles();
                    $this->command->info("\nMemory usage: " . round(memory_get_usage(true) / 1024 / 1024, 2) . " MB");
                }
            }
        }
        
        // Insert remaining records
        if (!empty($records)) {
            People::insert($records);
            $progressBar->advance(count($records));
        }
        
        $progressBar->finish();
        
        // Re-enable all checks and commit
        DB::statement('SET session_replication_role = DEFAULT;');
        DB::statement('SET foreign_key_checks = 1;');
        DB::statement('SET unique_checks = 1;');
        DB::statement('SET autocommit = 1;');
        DB::commit();
        
        $endTime = microtime(true);
        $executionTime = round($endTime - $startTime, 2);
        
        $this->command->info("\n\nSuccessfully generated {$totalRecords} people records!");
        $this->command->info("Execution time: {$executionTime} seconds");
        $this->command->info("Average speed: " . round($totalRecords / $executionTime, 0) . " records/second");
        $this->command->info("Final memory usage: " . round(memory_get_usage(true) / 1024 / 1024, 2) . " MB");
    }
}
