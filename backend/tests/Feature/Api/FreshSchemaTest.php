<?php

namespace Tests\Feature\Api;

use App\Models\User;
use Database\Seeders\IngredientSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class FreshSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_fresh_schema_contains_erd_tables_without_legacy_ingredient_columns(): void
    {
        foreach (['ingredients', 'purchases', 'processings', 'menus', 'recipes', 'idempotency_requests', 'costing_settings', 'sales'] as $table) {
            $this->assertTrue(Schema::hasTable($table), $table);
        }

        $this->assertTrue(Schema::hasColumns('users', ['shop_name', 'theme_preference']));
        $this->assertTrue(Schema::hasColumns('sales', ['menu_name_snapshot', 'selling_price_snapshot', 'unit_cost_snapshot']));
        $this->assertTrue(Schema::hasColumns('ingredients', ['name', 'type', 'unit', 'created_at', 'updated_at']));
        foreach (['unit_cost', 'cost_source', 'cost_date', 'cost_history', 'menu_usages', 'is_referenced', 'display_order'] as $column) {
            $this->assertFalse(Schema::hasColumn('ingredients', $column), $column);
        }

        $this->assertSame('system', User::factory()->create()->refresh()->theme_preference);
    }

    public function test_clean_fixture_populates_related_tables(): void
    {
        $this->seed(IngredientSeeder::class);

        $this->assertDatabaseCount('ingredients', 8);
        $this->assertDatabaseCount('purchases', 7);
        $this->assertDatabaseCount('processings', 1);
        $this->assertDatabaseCount('menus', 5);
        $this->assertDatabaseCount('recipes', 16);
    }
}
