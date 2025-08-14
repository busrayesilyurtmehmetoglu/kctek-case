<?php

namespace Database\Factories;

use App\Models\People;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\People>
 */
class PeopleFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = People::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $countries = ['Turkey', 'USA', 'Germany', 'France', 'UK', 'Canada', 'Australia', 'Japan'];
        $cities = ['Istanbul', 'Ankara', 'Izmir', 'Bursa', 'Antalya', 'Adana', 'Konya', 'Gaziantep'];
        $districts = ['Kadikoy', 'Besiktas', 'Sisli', 'Beyoglu', 'Uskudar', 'Maltepe', 'Pendik', 'Kartal'];
        $currencies = ['TRY', 'USD', 'EUR', 'GBP', 'CAD', 'AUD', 'JPY'];

        return [
            'first_name' => $this->faker->firstName(),
            'last_name' => $this->faker->lastName(),
            'email' => $this->faker->unique()->safeEmail(),
            'national_id' => $this->faker->unique()->numerify('###########'),
            'country' => $this->faker->randomElement($countries),
            'city' => $this->faker->randomElement($cities),
            'district' => $this->faker->randomElement($districts),
            'currency' => $this->faker->randomElement($currencies),
            'phone' => $this->faker->phoneNumber(),
            'birth_date' => $this->faker->dateTimeBetween('-80 years', '-18 years'),
            'country_id' => null,
            'city_id' => null,
            'district_id' => null,
        ];
    }

    /**
     * Indicate that the person is from Turkey.
     */
    public function turkish(): static
    {
        return $this->state(fn (array $attributes) => [
            'country' => 'Turkey',
            'currency' => 'TRY',
            'national_id' => $this->faker->unique()->numerify('###########'),
        ]);
    }

    /**
     * Indicate that the person is from Istanbul.
     */
    public function istanbul(): static
    {
        return $this->state(fn (array $attributes) => [
            'country' => 'Turkey',
            'city' => 'Istanbul',
            'currency' => 'TRY',
        ]);
    }
} 