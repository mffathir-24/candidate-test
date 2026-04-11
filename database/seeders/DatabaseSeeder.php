<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\CltLayer;
use App\Models\CltLayup;
use App\Models\Supplier;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        User::factory()->create([
            'name'     => 'Fathir Farhansyah',
            'email'    => 'fathirfarhansyah24@gmail.com',
            'password' => bcrypt('password'),
        ]);

        $suppliers = [
            [
                'name' => 'PT Akaze Kayu Makmur',
            ],
            [
                'name' => 'CV TechTive Struktur',
            ],
            [
                'name' => 'PT Fathir Timber Nusantara',
            ],
        ];

        foreach ($suppliers as $supplierData) {
            $supplier = Supplier::create($supplierData);

            $this->seedLayupsForSupplier($supplier);
        }

        Supplier::factory(3)
            ->has(
                CltLayup::factory(2)
                    ->afterCreating(fn($layup) => $this->createLayers($layup)),
                'layups'
            )
            ->create();
    }

    protected function seedLayupsForSupplier(Supplier $supplier): void
    {
        $layups = [
            [
                'name'   => 'Panel Dinding Standar Tipe A',
                'layers' => [
                    ['layer_order' => 1, 'thickness' => 40, 'width' => 1200, 'angle' => 0],
                    ['layer_order' => 2, 'thickness' => 20, 'width' => 1200, 'angle' => 90],
                    ['layer_order' => 3, 'thickness' => 40, 'width' => 1200, 'angle' => 0],
                ],
            ],
            [
                'name'   => 'Panel Lantai Ekstra Kuat 5-Lapis',
                'layers' => [
                    ['layer_order' => 1, 'thickness' => 40, 'width' => 1200, 'angle' => 0],
                    ['layer_order' => 2, 'thickness' => 20, 'width' => 1200, 'angle' => 90],
                    ['layer_order' => 3, 'thickness' => 40, 'width' => 1200, 'angle' => 0],
                    ['layer_order' => 4, 'thickness' => 20, 'width' => 1200, 'angle' => 90],
                    ['layer_order' => 5, 'thickness' => 40, 'width' => 1200, 'angle' => 0],
                ],
            ],
        ];

        foreach ($layups as $layupData) {
            $layers    = $layupData['layers'];
            $layupData = array_diff_key($layupData, ['layers' => null]);

            $layup = $supplier->layups()->create($layupData);

            foreach ($layers as $layer) {
                $layup->layers()->create($layer);
            }
        }
    }

    protected function createLayers(CltLayup $layup): void
    {
        $patterns = [
            [
                ['layer_order' => 1, 'thickness' => 40, 'width' => 1200, 'angle' => 0],
                ['layer_order' => 2, 'thickness' => 20, 'width' => 1200, 'angle' => 90],
                ['layer_order' => 3, 'thickness' => 40, 'width' => 1200, 'angle' => 0],
            ],
        ];

        foreach ($patterns[0] as $layer) {
            $layup->layers()->create($layer);
        }
    }
}