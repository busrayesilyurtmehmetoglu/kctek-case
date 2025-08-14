<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\People;
use App\Models\Country;
use App\Models\City;
use App\Models\District;
use Faker\Factory as Faker;

class CreateTestDataCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'test:create-data {count=10 : Number of test records to create}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Create test people data for dashboard testing';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $count = (int) $this->argument('count');
        
        $this->info("Creating {$count} test people records...");
        
        // Check if we have countries, cities, districts
        $countries = Country::all();
        $cities = City::all();
        $districts = District::all();
        
        if ($countries->isEmpty()) {
            $this->error('No countries found. Please run: php artisan db:seed --class=CountrySeeder');
            return 1;
        }
        
        if ($cities->isEmpty()) {
            $this->error('No cities found. Please run: php artisan db:seed --class=CitySeeder');
            return 1;
        }
        
        if ($districts->isEmpty()) {
            $this->error('No districts found. Please run: php artisan db:seed --class=DistrictSeeder');
            return 1;
        }
        
        $faker = Faker::create('tr_TR');
        
        $bar = $this->output->createProgressBar($count);
        $bar->start();
        
        for ($i = 0; $i < $count; $i++) {
            People::create([
                'first_name' => $faker->firstName(),
                'last_name' => $faker->lastName(),
                'email' => $faker->unique()->safeEmail(),
                'national_id' => $faker->unique()->numerify('##########'), // 10 haneli TC kimlik
                'currency' => 'TRY',
                'phone' => $faker->numerify('+90 5## ### ## ##'),
                'birth_date' => $faker->dateTimeBetween('-80 years', '-18 years'),
                'country_id' => $countries->random()->id,
                'city_id' => $cities->random()->id,
                'district_id' => $districts->random()->id,
            ]);
            
            $bar->advance();
        }
        
        $bar->finish();
        $this->newLine();
        $this->info("Successfully created {$count} test people records!");
        
        return 0;
    }
} 