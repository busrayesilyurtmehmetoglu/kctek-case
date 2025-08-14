<?php

namespace Database\Factories;

use App\Models\TwoFactorCode;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\TwoFactorCode>
 */
class TwoFactorCodeFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = TwoFactorCode::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'code' => $this->faker->numerify('######'), // 6-digit code
            'type' => $this->faker->randomElement(['email', 'sms']),
            'used' => false,
            'expires_at' => now()->addMinutes(10),
            'created_at' => now(),
            'updated_at' => now(),
        ];
    }

    /**
     * Indicate that the code is used.
     */
    public function used(): static
    {
        return $this->state(fn (array $attributes) => [
            'used' => true,
        ]);
    }

    /**
     * Indicate that the code is expired.
     */
    public function expired(): static
    {
        return $this->state(fn (array $attributes) => [
            'expires_at' => now()->subMinutes(5),
        ]);
    }

    /**
     * Indicate that the code is for email.
     */
    public function email(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => 'email',
        ]);
    }

    /**
     * Indicate that the code is for SMS.
     */
    public function sms(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => 'sms',
        ]);
    }

    /**
     * Set a specific code.
     */
    public function withCode(string $code): static
    {
        return $this->state(fn (array $attributes) => [
            'code' => $code,
        ]);
    }

    /**
     * Set a specific user.
     */
    public function forUser(User $user): static
    {
        return $this->state(fn (array $attributes) => [
            'user_id' => $user->id,
        ]);
    }
} 