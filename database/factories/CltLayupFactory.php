<?php

namespace Database\Factories;

use App\Models\CltLayup;
use App\Models\Supplier;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\CltLayup>
 */
class CltLayupFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    protected $model = CltLayup::class;

    public function definition(): array
    {
        $names = [
            'Panel Dinding 3-Lapis Standar',
            'Panel Lantai Beban Berat',
            'Balok Bentang Kustom',
            'Panel Lantai 3-Lapis Standar',
            'Panel Dinding Kedap Suara',
            'Panel Atap Struktural',
            'Partisi Interior Ringan',
        ];

        return [
            'supplier_id' => Supplier::factory(),
            'name'        => $this->faker->unique()->randomElement($names) . ' ' . $this->faker->numberBetween(100, 999),
        ];
    }
}
