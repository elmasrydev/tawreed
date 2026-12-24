<?php

namespace Database\Factories;

use App\Models\Banner;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Banner>
 */
class BannerFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'title_ar' => 'إعلان '.fake()->word(),
            'title_en' => fake()->sentence(4),
            'button_label_ar' => 'اعرف المزيد',
            'button_label_en' => 'Learn more',
            'button_url' => '/rfqs',
            'image_path' => 'banners/'.fake()->uuid().'.jpg',
            'is_active' => true,
            'sort' => 0,
        ];
    }
}
