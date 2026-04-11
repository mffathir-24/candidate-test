<?php

namespace Database\Factories;

use App\Models\CltLayer;
use App\Models\CltLayup;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\CltLayer>
 */
class CltLayerFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    protected $model = CltLayer::class;

    public function definition(): array
    {
        return [
            'clt_layup_id'    => CltLayup::factory(),
            'layer_order' => 1,
            'thickness'   => $this->faker->randomElement([20, 30, 40, 45]),
            'width'       => $this->faker->randomElement([1200, 1250, 1500]),
            'angle'       => $this->faker->randomElement([0, 90]),
        ];
    }
}
