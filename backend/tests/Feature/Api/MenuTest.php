<?php

namespace Tests\Feature\Api;

use App\Models\Ingredient;
use App\Models\Menu;
use App\Models\Purchase;
use App\Models\User;
use Database\Seeders\IngredientSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MenuTest extends TestCase
{
    use RefreshDatabase;

    public function test_routes_require_authentication(): void
    {
        $this->getJson('/api/menus')->assertUnauthorized();
        $this->postJson('/api/menus/preview')->assertUnauthorized();
    }

    public function test_fixture_costs_and_status(): void
    {
        $this->seed(IngredientSeeder::class);
        $this->actingAs(User::factory()->create());

        $list = $this->getJson('/api/menus')->assertOk()->assertJsonCount(5, 'data')
            ->assertJsonPath('summary.profit', 2)
            ->assertJsonPath('summary.loss', 1)
            ->assertJsonPath('summary.break_even', 1)
            ->assertJsonPath('summary.incomplete', 1);
        $kopi = collect($list->json('data'))->firstWhere('name', 'Kopi Susu');
        $this->assertSame('9514.4736842105263156', $kopi['cost']);
        $this->assertSame('8485.5263157894736844', $kopi['profit']);
        $this->assertSame('PROFIT', $kopi['status']);
        $this->getJson('/api/menus/'.$kopi['id'])->assertOk()->assertJsonCount(4, 'data.recipes');
        $matcha = collect($list->json('data'))->firstWhere('name', 'Matcha Latte');
        $this->assertNull($matcha['cost']);
        $this->assertSame('INCOMPLETE', $matcha['status']);
        $this->getJson('/api/menus/analysis')->assertNotFound();
    }

    public function test_menu_validation_preview_and_idempotent_update(): void
    {
        $this->seed(IngredientSeeder::class);
        $this->actingAs(User::factory()->create());
        $susu = Ingredient::query()->where('name', 'Susu')->firstOrFail();
        $body = ['name' => 'Susu hangat', 'selling_price' => '6000', 'recipes' => [['ingredient_id' => $susu->id, 'quantity' => '100']]];
        $this->postJson('/api/menus/preview', ['selling_price' => '6000', 'recipes' => $body['recipes']])->assertOk()
            ->assertJsonPath('data.cost', '3000.0000000000000000');
        $this->postJson('/api/menus', ['name' => 'X', 'selling_price' => '0', 'recipes' => []])->assertUnprocessable()
            ->assertJsonValidationErrors(['selling_price', 'recipes']);
        $this->postJson('/api/menus', ['name' => 'X', 'selling_price' => '6000', 'recipes' => [$body['recipes'][0], $body['recipes'][0]]])->assertUnprocessable()
            ->assertJsonValidationErrors('recipes.0.ingredient_id');
        $headers = ['Idempotency-Key' => '5aa181d6-748e-47c2-87f9-27582fce0456'];
        $created = $this->postJson('/api/menus', $body, $headers)->assertCreated()->json();
        $this->postJson('/api/menus', $body, $headers)->assertCreated()->assertExactJson($created);
        $this->assertDatabaseCount('menus', 6);
        $body['selling_price'] = '7000';
        $this->postJson('/api/menus', $body, $headers)->assertStatus(409);
        $menuId = $created['data']['id'];
        $this->putJson('/api/menus/'.$menuId, $body, ['Idempotency-Key' => '5aa181d6-748e-47c2-87f9-27582fce0457'])
            ->assertOk()->assertJsonPath('data.profit', '4000.0000000000000000');
        $this->assertSame(1, Menu::query()->findOrFail($menuId)->recipes()->count());
    }

    public function test_new_purchase_recalculates_menu_and_confirmed_zero_cost_is_valid(): void
    {
        $this->seed(IngredientSeeder::class);
        $this->actingAs(User::factory()->create());
        $menu = Menu::query()->where('name', 'Kopi Susu')->firstOrFail();
        $susu = Ingredient::query()->where('name', 'Susu')->firstOrFail();
        Purchase::factory()->create([
            'ingredient_id' => $susu->id, 'purchase_date' => '2026-12-12',
            'quantity' => '1000', 'total_price' => '40000',
        ]);
        $this->getJson('/api/menus/'.$menu->id)->assertOk()
            ->assertJsonPath('data.cost', '11014.4736842105263156')
            ->assertJsonPath('data.profit', '6985.5263157894736844');

        $free = Ingredient::factory()->create(['name' => 'Air gratis', 'type' => 'raw', 'unit' => 'ml']);
        Purchase::factory()->create(['ingredient_id' => $free->id, 'quantity' => '1000', 'total_price' => '0']);
        $this->postJson('/api/menus/preview', [
            'selling_price' => '1000', 'recipes' => [['ingredient_id' => $free->id, 'quantity' => '100']],
        ])->assertOk()->assertJsonPath('data.cost', '0.0000000000000000')
            ->assertJsonPath('data.profit', '1000.0000000000000000')
            ->assertJsonPath('data.status', 'PROFIT');
    }
}
