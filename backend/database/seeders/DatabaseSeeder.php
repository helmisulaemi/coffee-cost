<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call(IngredientSeeder::class);

        if (env('BREWCOST_DEMO_PASSWORD')) {
            User::query()->updateOrCreate(
                ['email' => env('BREWCOST_DEMO_EMAIL', 'dimas@kedaimasdimas.id')],
                ['name' => 'Mas Dimas', 'shop_name' => 'Kedai Mas Dimas', 'theme_preference' => 'light', 'password' => env('BREWCOST_DEMO_PASSWORD')],
            );
        }
    }
}
