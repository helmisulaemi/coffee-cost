<?php

namespace Tests\Feature\Api;

use App\Models\Ingredient;
use App\Models\Purchase;
use App\Models\User;
use Database\Seeders\IngredientSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_requires_authentication(): void
    {
        $this->getJson('/api/dashboard')->assertUnauthorized();
    }

    public function test_dashboard_matches_fixture_and_does_not_invent_sales(): void
    {
        $this->seed(IngredientSeeder::class);
        $this->actingAs(User::factory()->create());

        $response = $this->getJson('/api/dashboard')->assertOk()
            ->assertJsonPath('data.recorded_date', '2026-12-11')
            ->assertJsonPath('data.summary.ingredients', 8)
            ->assertJsonPath('data.summary.menus', 5)
            ->assertJsonPath('data.summary.profit', 2)
            ->assertJsonPath('data.summary.loss', 1)
            ->assertJsonPath('data.summary.break_even', 1)
            ->assertJsonPath('data.summary.incomplete', 1)
            ->assertJsonCount(4, 'data.margins')
            ->assertJsonCount(2, 'data.attention')
            ->assertJsonCount(3, 'data.latest_purchases')
            ->assertJsonPath('data.cost_change.ingredient.name', 'Susu')
            ->assertJsonPath('data.cost_change.previous_unit_cost', '20.0000000000000000')
            ->assertJsonPath('data.cost_change.current_unit_cost', '30.0000000000000000')
            ->assertJsonPath('data.cost_change.difference_percent', '50.0000');

        $this->assertSame('Americano', $response->json('data.margins.0.name'));
        $this->assertSame('Caramel Latte', $response->json('data.attention.0.name'));
        $this->assertSame('Matcha Latte', $response->json('data.attention.1.name'));
        $this->assertTrue(array_is_list($response->json('data.latest_purchases')));
        $this->assertSame(['Susu', 'Susu', 'Biji kopi'], array_column(array_column($response->json('data.latest_purchases'), 'ingredient'), 'name'));
        $this->assertArrayNotHasKey('revenue', $response->json('data'));
    }

    public function test_dashboard_handles_empty_data_and_zero_previous_cost(): void
    {
        $this->actingAs(User::factory()->create());
        $this->getJson('/api/dashboard')->assertOk()
            ->assertJsonPath('data.summary.ingredients', 0)
            ->assertJsonPath('data.summary.menus', 0)
            ->assertJsonCount(0, 'data.margins')
            ->assertJsonPath('data.cost_change', null);

        $susu = Ingredient::factory()->create(['name' => 'Susu', 'type' => 'raw', 'unit' => 'ml']);
        Purchase::factory()->create(['ingredient_id' => $susu->id, 'purchase_date' => '2026-12-10', 'quantity' => '1000', 'total_price' => '0']);
        Purchase::factory()->create(['ingredient_id' => $susu->id, 'purchase_date' => '2026-12-11', 'quantity' => '1000', 'total_price' => '30000']);
        $this->getJson('/api/dashboard')->assertOk()
            ->assertJsonPath('data.cost_change.previous_unit_cost', '0.0000000000000000')
            ->assertJsonPath('data.cost_change.difference_percent', null);
    }
}
