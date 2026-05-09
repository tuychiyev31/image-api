<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class ImageFactory extends Factory
{
    public function definition(): array
    {
        $hash = Str::random(64);
        $filename = $hash . '.webp';

        return [
            'user_id' => User::factory(),
            'original_filename' => $this->faker->word() . '.jpg',
            'stored_filename' => $filename,
            'file_hash' => $hash,
            'file_size' => $this->faker->numberBetween(10000, 4000000),
            'mime_type' => 'image/webp',
            'path' => 'images/' . $filename,
        ];
    }
}
