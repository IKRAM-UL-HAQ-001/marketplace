<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\City;
use App\Models\Listing;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Listing>
 */
class ListingFactory extends Factory
{
    public function definition(): array
    {
        return [
            'seller_id' => User::factory()->seller(),
            'category_id' => fn () => Category::query()->inRandomOrder()->value('id') ?? Category::query()->create([
                'slug' => 'cat-'.fake()->unique()->numerify('###'), 'name_az' => 'Kateqoriya', 'name_en' => 'Category',
            ])->id,
            'city_id' => fn () => City::query()->inRandomOrder()->value('id') ?? City::query()->create([
                'slug' => 'city-'.fake()->unique()->numerify('###'), 'name_az' => 'Bakı', 'name_en' => 'Baku',
            ])->id,
            'title' => fake()->words(3, true),
            'description' => fake()->paragraph(),
            'price' => fake()->numberBetween(5, 900),
            'is_negotiable' => fake()->boolean(),
            'condition' => fake()->randomElement(['new', 'like_new', 'good', 'fair']),
            'district' => fake()->streetName(),
            'contact_name' => fake()->firstName(),
            'contact_phone' => '+99455'.fake()->numerify('#######'),
            'contact_email' => fake()->safeEmail(),
            'has_whatsapp' => true,
            'address' => fake()->streetAddress(),
            'status' => 'active',
            'published_at' => now()->subHours(fake()->numberBetween(1, 200)),
            'expires_at' => now()->addDays(50),
        ];
    }

    public function status(string $status): static
    {
        return $this->state(fn () => ['status' => $status]);
    }
}
