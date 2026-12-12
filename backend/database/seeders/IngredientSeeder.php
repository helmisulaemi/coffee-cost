<?php

namespace Database\Seeders;

use App\Models\Ingredient;
use App\Models\Menu;
use App\Models\Processing;
use App\Models\Purchase;
use App\Models\Recipe;
use Illuminate\Database\Seeder;

class IngredientSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $ingredients = [];
        foreach ([
            ['Biji kopi', 'raw', 'gram'], ['Bubuk kopi', 'processed', 'gram'],
            ['Susu', 'raw', 'ml'], ['Gula', 'raw', 'gram'],
            ['Gelas plastik', 'raw', 'pcs'], ['Sirup karamel', 'raw', 'ml'],
            ['Air', 'raw', 'ml'], ['Bubuk matcha', 'raw', 'gram'],
        ] as [$name, $type, $unit]) {
            $ingredients[$name] = Ingredient::query()->firstOrCreate(['name' => $name], ['type' => $type, 'unit' => $unit]);
        }

        $purchases = [];
        foreach ([
            ['Biji kopi', '2026-12-09', '1000', '200000'],
            ['Gula', '2026-12-09', '1000', '15000'],
            ['Gelas plastik', '2026-12-09', '100', '100000'],
            ['Susu', '2026-12-10', '1000', '20000'],
            ['Sirup karamel', '2026-12-10', '500', '100000'],
            ['Air', '2026-12-10', '1000', '1000'],
            ['Susu', '2026-12-11', '1000', '30000'],
        ] as [$name, $date, $quantity, $price]) {
            $purchases[$name.'-'.$date] = Purchase::query()->firstOrCreate([
                'ingredient_id' => $ingredients[$name]->id,
                'purchase_date' => $date,
                'quantity' => $quantity,
                'total_price' => $price,
            ]);
        }

        Processing::query()->firstOrCreate([
            'purchase_id' => $purchases['Biji kopi-2026-12-09']->id,
            'output_ingredient_id' => $ingredients['Bubuk kopi']->id,
            'processing_date' => '2026-12-10',
        ], ['input_quantity' => '1000', 'output_quantity' => '950', 'total_cost' => '200000']);

        foreach ([
            'Kopi Susu' => ['18000', ['Bubuk kopi' => 18, 'Susu' => 150, 'Gula' => 15, 'Gelas plastik' => 1]],
            'Americano' => ['12000', ['Bubuk kopi' => 18, 'Air' => 200, 'Gelas plastik' => 1]],
            'Caramel Latte' => ['15000', ['Bubuk kopi' => 19, 'Susu' => 240, 'Sirup karamel' => 20, 'Gelas plastik' => 1]],
            'Es Susu' => ['7000', ['Susu' => 200, 'Gelas plastik' => 1]],
            'Matcha Latte' => ['20000', ['Bubuk matcha' => 8, 'Susu' => 150, 'Gelas plastik' => 1]],
        ] as $name => [$price, $recipe]) {
            $menu = Menu::query()->firstOrCreate(['name' => $name], ['selling_price' => $price]);
            foreach ($recipe as $ingredientName => $quantity) {
                Recipe::query()->firstOrCreate([
                    'menu_id' => $menu->id,
                    'ingredient_id' => $ingredients[$ingredientName]->id,
                ], ['quantity' => $quantity]);
            }
        }
    }
}
