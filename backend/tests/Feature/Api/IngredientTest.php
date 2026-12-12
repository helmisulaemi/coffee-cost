<?php

namespace Tests\Feature\Api;

use App\Models\Ingredient;
use App\Models\Purchase;
use App\Models\User;
use Database\Seeders\IngredientSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class IngredientTest extends TestCase
{
    use RefreshDatabase;

    public function test_ingredient_routes_require_authentication(): void
    {
        $this->getJson('/api/ingredients')->assertUnauthorized();
        $this->postJson('/api/ingredients', ['name' => 'Susu'])->assertUnauthorized();
    }

    public function test_create_filter_update_and_delete_unreferenced_ingredient(): void
    {
        $this->actingAs(User::factory()->create());
        $created = $this->postJson('/api/ingredients', ['name' => 'Tepung', 'type' => 'raw', 'unit' => 'gram'])
            ->assertCreated()->assertJsonPath('data.unit_cost', null)->json('data');
        $this->getJson('/api/ingredients?search=Tepung&type=raw&unit=gram&cost=missing')
            ->assertOk()->assertJsonCount(1, 'data');
        $this->putJson('/api/ingredients/'.$created['id'], ['name' => 'Tepung beras', 'type' => 'raw', 'unit' => 'gram'])
            ->assertOk()->assertJsonPath('data.name', 'Tepung beras');
        $this->deleteJson('/api/ingredients/'.$created['id'])->assertNoContent();
        $this->assertDatabaseMissing('ingredients', ['id' => $created['id']]);
    }

    public function test_referenced_ingredient_cannot_change_unit_or_be_deleted(): void
    {
        $this->actingAs(User::factory()->create());
        $ingredient = Ingredient::factory()->create();
        Purchase::factory()->create(['ingredient_id' => $ingredient->id]);
        $this->putJson('/api/ingredients/'.$ingredient->id, ['name' => $ingredient->name, 'type' => 'raw', 'unit' => 'ml'])
            ->assertUnprocessable();
        $this->deleteJson('/api/ingredients/'.$ingredient->id)->assertUnprocessable();
        $this->assertDatabaseHas('ingredients', ['id' => $ingredient->id, 'unit' => 'gram']);
    }

    public function test_cost_fields_cannot_be_set_from_ingredient_form(): void
    {
        $this->actingAs(User::factory()->create());
        $created = $this->postJson('/api/ingredients', ['name' => 'Susu', 'type' => 'raw', 'unit' => 'ml', 'unit_cost' => 1])->assertCreated()->json('data');
        $this->assertNull($created['unit_cost']);
    }

    public function test_fixture_contains_latest_milk_cost_and_two_purchase_records(): void
    {
        $this->seed(IngredientSeeder::class);
        $this->actingAs(User::factory()->create());
        $milk = Ingredient::query()->where('name', 'Susu')->firstOrFail();
        $this->getJson('/api/ingredients/'.$milk->id)->assertOk()
            ->assertJsonPath('data.unit_cost', '30.0000000000000000')
            ->assertJsonPath('data.cost_history.0.cost', '30.0000000000000000')
            ->assertJsonPath('data.cost_history.1.cost', '20.0000000000000000');
    }

    public function test_list_keeps_pagination_metadata_after_service_mapping(): void
    {
        $this->seed(IngredientSeeder::class);
        $this->actingAs(User::factory()->create());

        $this->getJson('/api/ingredients')->assertOk()->assertJsonCount(8, 'data')
            ->assertJsonPath('meta.total', 8)
            ->assertJsonPath('data.0.name', 'Air');
    }

    public function test_detail_loads_menu_costs_without_queries_per_menu(): void
    {
        $this->seed(IngredientSeeder::class);
        $this->actingAs(User::factory()->create());
        $milk = Ingredient::query()->where('name', 'Susu')->firstOrFail();

        DB::enableQueryLog();
        DB::flushQueryLog();
        $response = $this->getJson('/api/ingredients/'.$milk->id);
        $queryCount = count(DB::getQueryLog());
        DB::disableQueryLog();

        $response->assertOk()->assertJsonCount(4, 'data.menu_usages')
            ->assertJsonPath('data.menu_usages.3.status', 'Belum lengkap');
        $this->assertLessThanOrEqual(12, $queryCount);
    }

    public function test_repeating_the_same_submission_replays_the_original_response(): void
    {
        $this->actingAs(User::factory()->create());
        $headers = ['Idempotency-Key' => '5aa181d6-748e-47c2-87f9-27582fce0101'];
        $body = ['name' => 'Tepung', 'type' => 'raw', 'unit' => 'gram'];

        $first = $this->postJson('/api/ingredients', $body, $headers)->assertCreated()->json();
        $this->postJson('/api/ingredients', $body, $headers)->assertCreated()->assertExactJson($first);
        $this->assertDatabaseCount('ingredients', 1);
        $this->getJson('/api/idempotency-requests/'.$headers['Idempotency-Key'])
            ->assertOk()->assertJsonPath('state', 'confirmed')
            ->assertJsonPath('response.data.name', 'Tepung');

        $this->postJson('/api/ingredients', ['name' => 'Gula', 'type' => 'raw', 'unit' => 'gram'], $headers)
            ->assertStatus(409);
    }

    public function test_fixture_cost_and_profit_status_derive_from_transactions(): void
    {
        $this->seed(IngredientSeeder::class);
        $this->actingAs(User::factory()->create());
        $coffee = Ingredient::query()->where('name', 'Bubuk kopi')->firstOrFail();
        $this->getJson('/api/ingredients/'.$coffee->id)->assertOk()
            ->assertJsonPath('data.cost_source', 'Pengolahan')
            ->assertJsonPath('data.cost_history.0.description', 'Pengolahan 1.000 g biji kopi menjadi 950 g bubuk kopi.')
            ->assertJsonPath('data.menu_usages.0.status', 'Untung');

        $matcha = Ingredient::query()->where('name', 'Bubuk matcha')->firstOrFail();
        $this->getJson('/api/ingredients/'.$matcha->id)->assertOk()
            ->assertJsonPath('data.unit_cost', null)
            ->assertJsonPath('data.menu_usages.0.status', 'Belum lengkap');

        $this->getJson('/api/ingredients?cost=available')->assertOk()->assertJsonCount(7, 'data');
        $this->getJson('/api/ingredients?cost=missing')->assertOk()->assertJsonCount(1, 'data');
    }

    public function test_delete_retry_replays_no_content_after_record_is_gone(): void
    {
        $this->actingAs(User::factory()->create());
        $ingredient = Ingredient::factory()->create();
        $headers = ['Idempotency-Key' => '5aa181d6-748e-47c2-87f9-27582fce0102'];

        $this->deleteJson('/api/ingredients/'.$ingredient->id, [], $headers)->assertNoContent();
        $this->deleteJson('/api/ingredients/'.$ingredient->id, [], $headers)->assertNoContent();
        $this->assertDatabaseCount('ingredients', 0);
    }

    public function test_update_retry_preserves_first_result_and_rejects_changed_payload(): void
    {
        $this->actingAs(User::factory()->create());
        $ingredient = Ingredient::factory()->create(['name' => 'Tepung']);
        $headers = ['Idempotency-Key' => '5aa181d6-748e-47c2-87f9-27582fce0103'];
        $body = ['name' => 'Tepung beras', 'type' => 'raw', 'unit' => 'gram'];

        $first = $this->putJson('/api/ingredients/'.$ingredient->id, $body, $headers)->assertOk()->json();
        $this->putJson('/api/ingredients/'.$ingredient->id, $body, $headers)->assertOk()->assertExactJson($first);
        $this->putJson('/api/ingredients/'.$ingredient->id, ['name' => 'Tepung lain', 'type' => 'raw', 'unit' => 'gram'], $headers)
            ->assertStatus(409);
        $this->assertDatabaseHas('ingredients', ['id' => $ingredient->id, 'name' => 'Tepung beras']);
    }
}
