<?php

namespace Database\Factories;

use App\Models\ShortUrl;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class ShortUrlFactory extends Factory
{
    protected $model = ShortUrl::class;

    public function definition(): array
    {
        return [
            'original_url' => fake()->url(),
            'short_code'   => Str::random(6),
            'title'        => fake()->sentence(3),
            'clicks'       => 0,
        ];
    }
}
