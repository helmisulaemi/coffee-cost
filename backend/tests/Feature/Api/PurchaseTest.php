<?php

namespace Tests\Feature\Api;

use App\Models\Ingredient;
use App\Models\Processing;
use App\Models\Purchase;
use App\Models\User;
use Database\Seeders\IngredientSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PurchaseTest extends TestCase
{
    use RefreshDatabase;

    public function test_routes_require_authentication(): void
    {
        $this->getJson('/api/purchases')->assertUnauthorized();
        $this->postJson('/api/purchases/preview')->assertUnauthorized();
        $this->postJson('/api/purchases')->assertUnauthorized();
        $this->deleteJson('/api/purchases/1')->assertUnauthorized();
    }

    public function test_fixture_list_filters_and_totals_are_consistent(): void
    {
        $this->seed(IngredientSeeder::class);
        $this->actingAs(User::factory()->create());

        $this->getJson('/api/purchases')->assertOk()->assertJsonCount(7, 'data')
            ->assertJsonPath('summary.total_spend', '466000')
            ->assertJsonPath('data.0.ingredient.name', 'Susu')
            ->assertJsonPath('data.1.ingredient.name', 'Susu')
            ->assertJsonPath('data.2.ingredient.name', 'Sirup karamel')
            ->assertJsonPath('data.0.is_latest', true);
        $this->getJson('/api/purchases?search=Susu&date_from=2026-12-10&date_to=2026-12-10')
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('summary.total_spend', '20000');
    }

    public function test_preview_and_creation_use_latest_business_date_with_idempotent_retry(): void
    {
        $this->travelTo(now('Asia/Jakarta')->setDate(2026, 12, 12));
        $this->actingAs(User::factory()->create());
        $milk = Ingredient::factory()->create(['name' => 'Susu', 'unit' => 'ml']);
        Purchase::factory()->create(['ingredient_id' => $milk->id, 'purchase_date' => '2026-12-10', 'total_price' => '20000']);
        $body = ['ingredient_id' => $milk->id, 'purchase_date' => '2026-12-11', 'quantity' => '1000', 'total_price' => '30000'];
        $headers = ['Idempotency-Key' => '5aa181d6-748e-47c2-87f9-27582fce0121'];

        $this->postJson('/api/purchases/preview', $body)->assertOk()
            ->assertJsonPath('data.previous_cost', '20.0000000000000000')
            ->assertJsonPath('data.new_cost', '30.0000000000000000')
            ->assertJsonPath('data.will_be_latest', true);
        $created = $this->postJson('/api/purchases', $body, $headers)->assertCreated()->json();
        $this->postJson('/api/purchases', $body, $headers)->assertCreated()->assertExactJson($created);
        $this->postJson('/api/purchases', array_merge($body, ['total_price' => '40000']), $headers)->assertStatus(409);
        $this->assertDatabaseCount('purchases', 2);
        $this->getJson('/api/idempotency-requests/'.$headers['Idempotency-Key'])
            ->assertOk()->assertJsonPath('response.data.unit_cost', '30.0000000000000000');

        $older = ['ingredient_id' => $milk->id, 'purchase_date' => '2026-12-09', 'quantity' => '1000', 'total_price' => '10000'];
        $this->postJson('/api/purchases/preview', $older)->assertOk()
            ->assertJsonPath('data.will_be_latest', false)
            ->assertJsonPath('data.current_cost_after_save', '30.0000000000000000');
    }

    public function test_invalid_purchase_does_not_create_record(): void
    {
        $this->actingAs(User::factory()->create());
        $ingredient = Ingredient::factory()->create(['type' => 'processed']);

        $this->postJson('/api/purchases', ['ingredient_id' => $ingredient->id, 'purchase_date' => '2026-12-09', 'quantity' => '1000', 'total_price' => '1000'])
            ->assertUnprocessable()->assertJsonValidationErrors('ingredient_id');
        $this->postJson('/api/purchases', ['ingredient_id' => $ingredient->id, 'purchase_date' => '2099-01-01', 'quantity' => '0', 'total_price' => '-1'])
            ->assertUnprocessable()->assertJsonValidationErrors(['purchase_date', 'quantity', 'total_price']);
        $this->assertDatabaseCount('purchases', 0);
    }

    public function test_same_day_source_uses_later_record_even_when_list_shows_recording_order(): void
    {
        $this->actingAs(User::factory()->create());
        $milk = Ingredient::factory()->create(['name' => 'Susu', 'unit' => 'ml']);
        Purchase::factory()->create(['ingredient_id' => $milk->id, 'purchase_date' => '2026-12-10', 'total_price' => '20000']);
        Purchase::factory()->create(['ingredient_id' => $milk->id, 'purchase_date' => '2026-12-10', 'total_price' => '30000']);

        $this->getJson('/api/purchases')->assertOk()
            ->assertJsonPath('data.0.is_latest', false)
            ->assertJsonPath('data.1.is_latest', true);
        $this->getJson('/api/ingredients/'.$milk->id)->assertOk()
            ->assertJsonPath('data.unit_cost', '30.0000000000000000');
    }

    public function test_active_recipe_source_is_blocked_but_historical_purchase_can_be_deleted(): void
    {
        $this->seed(IngredientSeeder::class);
        $this->actingAs(User::factory()->create());
        $milk = Ingredient::query()->where('name', 'Susu')->firstOrFail();
        $latest = $milk->purchases()->firstOrFail();
        $historical = $milk->purchases()->skip(1)->firstOrFail();

        $this->getJson('/api/purchases/'.$latest->id)->assertOk()
            ->assertJsonPath('data.deletion.allowed', false)
            ->assertJsonPath('data.deletion.reason', 'active_recipe_source');
        $this->deleteJson('/api/purchases/'.$latest->id)->assertStatus(409)
            ->assertJsonPath('code', 'DELETE_BLOCKED')
            ->assertJsonFragment(['message' => 'Pembelian ini menjadi sumber biaya terkini untuk menu Kopi Susu, Caramel Latte, Es Susu, Matcha Latte. Catat pembelian pengganti terlebih dahulu.']);
        $this->getJson('/api/purchases/'.$historical->id)->assertOk()->assertJsonPath('data.deletion.allowed', true);
        $this->deleteJson('/api/purchases/'.$historical->id)->assertNoContent();
        $this->getJson('/api/purchases')->assertOk()->assertJsonPath('summary.total_spend', '446000');
        $this->getJson('/api/ingredients/'.$milk->id)->assertOk()->assertJsonPath('data.unit_cost', '30.0000000000000000');
    }

    public function test_purchase_used_by_processing_is_blocked_even_without_recipe(): void
    {
        $this->actingAs(User::factory()->create());
        $purchase = Purchase::factory()->create();
        Processing::factory()->create(['purchase_id' => $purchase->id]);

        $this->getJson('/api/purchases/'.$purchase->id)->assertOk()
            ->assertJsonPath('data.deletion.reason', 'used_in_processing');
        $this->deleteJson('/api/purchases/'.$purchase->id)->assertStatus(409)
            ->assertJsonPath('code', 'DELETE_BLOCKED');
        $this->assertDatabaseHas('purchases', ['id' => $purchase->id]);
    }

    public function test_unreferenced_purchase_can_be_deleted(): void
    {
        $this->actingAs(User::factory()->create());
        $purchase = Purchase::factory()->create();

        $this->deleteJson('/api/purchases/'.$purchase->id)->assertNoContent();
        $this->getJson('/api/purchases/'.$purchase->id)->assertNotFound();
        $this->assertDatabaseMissing('purchases', ['id' => $purchase->id]);
    }
}
