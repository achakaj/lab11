<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Seeder;

// donnees de depart, uniquement si la table est vide
class ProductSeeder extends Seeder
{
    public function run(): void
    {
        if (Product::query()->exists()) {
            return;
        }

        foreach ([
            ['name' => 'Souris sans fil', 'price' => 24.90],
            ['name' => 'Ecran 27 pouces', 'price' => 229.00],
            ['name' => 'Casque audio', 'price' => 59.99],
        ] as $row) {
            Product::create($row);
        }
    }
}
