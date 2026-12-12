<?php

namespace Tests\Feature\Api;

use App\Models\Ingredient;
use App\Models\Processing;
use App\Models\Purchase;
use App\Models\User;
use Database\Seeders\IngredientSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProcessingTest extends TestCase
{
    use RefreshDatabase;

    public function test_routes_require_authentication(): void
    {
        $this->getJson('/api/processings')->assertUnauthorized();
        $this->postJson('/api/processings/preview')->assertUnauthorized();
        $this->postJson('/api/processings')->assertUnauthorized();
        $this->deleteJson('/api/processings/1')->assertUnauthorized();
    }

    public function test_fixture_batch_cost_yield_and_menu_links(): void
    {
        $this->seed(IngredientSeeder::class);
        $this->actingAs(User::factory()->create());

        $list = $this->getJson('/api/processings')->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.yield_percent', '95.0000')
            ->assertJsonPath('data.0.total_cost', '200000.00000000');
        $this->getJson('/api/processings/'.$list->json('data.0.id'))->assertOk()
            ->assertJsonCount(3, 'data.menu_usages')
            ->assertJsonPath('data.output_unit_cost', '210.5263157894736842');
    }

    public function test_partial_processing_cost_is_snapshotted_and_retry_does_not_duplicate(): void
    {
        $this->actingAs(User::factory()->create());
        $raw = Ingredient::factory()->create(['name' => 'Biji kopi', 'unit' => 'gram']);
        $output = Ingredient::factory()->create(['name' => 'Bubuk kopi', 'type' => 'processed', 'unit' => 'gram']);
        $purchase = Purchase::factory()->create(['ingredient_id' => $raw->id, 'quantity' => '1000', 'total_price' => '200000']);
        $body = ['purchase_id' => $purchase->id, 'output_ingredient_id' => $output->id, 'input_quantity' => '500', 'output_quantity' => '450', 'processing_date' => '2026-12-10'];
        $headers = ['Idempotency-Key' => '5aa181d6-748e-47c2-87f9-27582fce0122'];

        $this->postJson('/api/processings/preview', $body)->assertOk()
            ->assertJsonPath('data.total_cost', '100000.00000000')
            ->assertJsonPath('data.yield_percent', '90.0000');
        $created = $this->postJson('/api/processings', $body, $headers)->assertCreated()->json();
        $this->postJson('/api/processings', $body, $headers)->assertCreated()->assertExactJson($created);
        $this->assertDatabaseCount('processings', 1);
        $purchase->update(['total_price' => '300000']);
        $this->getJson('/api/processings/'.$created['data']['id'])->assertOk()->assertJsonPath('data.total_cost', '100000.00000000');
    }

    public function test_invalid_weight_or_ingredient_type_is_rejected(): void
    {
        $this->actingAs(User::factory()->create());
        $raw = Ingredient::factory()->create(['unit' => 'gram']);
        $output = Ingredient::factory()->create(['type' => 'processed', 'unit' => 'gram']);
        $purchase = Purchase::factory()->create(['ingredient_id' => $raw->id, 'quantity' => '1000']);
        $body = ['purchase_id' => $purchase->id, 'output_ingredient_id' => $output->id, 'input_quantity' => '1001', 'output_quantity' => '900', 'processing_date' => '2026-12-10'];

        $this->postJson('/api/processings', $body)->assertUnprocessable()->assertJsonValidationErrors('input_quantity');
        $body['input_quantity'] = '500';
        $this->postJson('/api/processings', $body)->assertUnprocessable()->assertJsonValidationErrors('output_quantity');
        $body['output_quantity'] = '450';
        $body['output_ingredient_id'] = $raw->id;
        $this->postJson('/api/processings', $body)->assertUnprocessable()->assertJsonValidationErrors('output_ingredient_id');
        $body['output_ingredient_id'] = $output->id;
        $raw->update(['unit' => 'ml']);
        $this->postJson('/api/processings', $body)->assertUnprocessable()->assertJsonValidationErrors('purchase_id');
        $this->assertDatabaseCount('processings', 0);
    }

    public function test_active_recipe_source_is_blocked_and_historical_processing_can_be_deleted(): void
    {
        $this->seed(IngredientSeeder::class);
        $this->actingAs(User::factory()->create());
        $original = Processing::query()->firstOrFail();

        $this->getJson('/api/processings/'.$original->id)->assertOk()
            ->assertJsonPath('data.deletion.reason', 'active_recipe_source');
        $this->deleteJson('/api/processings/'.$original->id)->assertStatus(409)
            ->assertJsonPath('code', 'DELETE_BLOCKED');

        $replacement = Processing::factory()->create([
            'purchase_id' => $original->purchase_id,
            'output_ingredient_id' => $original->output_ingredient_id,
            'processing_date' => '2026-12-11',
        ]);
        $this->getJson('/api/processings/'.$original->id)->assertOk()->assertJsonPath('data.deletion.allowed', true);
        $this->deleteJson('/api/processings/'.$original->id)->assertNoContent();
        $this->getJson('/api/processings/'.$original->id)->assertNotFound();
        $this->getJson('/api/processings/'.$replacement->id)->assertOk()->assertJsonPath('data.is_latest', true);
    }

    public function test_unreferenced_processing_can_be_deleted_before_its_purchase(): void
    {
        $this->actingAs(User::factory()->create());
        $processing = Processing::factory()->create();

        $this->deleteJson('/api/processings/'.$processing->id)->assertNoContent();
        $this->deleteJson('/api/purchases/'.$processing->purchase_id)->assertNoContent();
        $this->assertDatabaseMissing('processings', ['id' => $processing->id]);
    }
}
