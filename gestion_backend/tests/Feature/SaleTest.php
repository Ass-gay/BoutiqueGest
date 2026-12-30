<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SaleTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_make_a_sale_and_stock_is_decreased(): void
    {
        $user = User::factory()->create();

        $category = Category::create([
            'name' => 'Boissons',
            'description' => 'Produits de boisson',
        ]);

        $product = Product::create([
            'category_id' => $category->id,
            'reference' => 'TEST-001',
            'name' => 'Eau Kirène',
            'description' => 'Bouteille 1,5L',
            'purchase_price' => 300,
            'selling_price' => 500,
            'quantity' => 20,
            'min_stock' => 5,
            'is_active' => true,
        ]);

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/sales', [
                'payment_method' => 'cash',
                'items' => [
                    [
                        'product_id' => $product->id,
                        'quantity' => 5,
                    ],
                ],
            ]);

        $response->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'Vente enregistrée avec succès.');

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'quantity' => 15,
        ]);

        $this->assertDatabaseCount('sales', 1);
        $this->assertDatabaseCount('sale_items', 1);
    }

    public function test_sale_is_rejected_when_stock_is_insufficient(): void
    {
        $user = User::factory()->create();

        $category = Category::create([
            'name' => 'Boissons',
            'description' => 'Produits de boisson',
        ]);

        $product = Product::create([
            'category_id' => $category->id,
            'reference' => 'TEST-002',
            'name' => 'Jus de fruits',
            'description' => 'Bouteille de jus',
            'purchase_price' => 400,
            'selling_price' => 600,
            'quantity' => 3,
            'min_stock' => 5,
            'is_active' => true,
        ]);

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/sales', [
                'payment_method' => 'cash',
                'items' => [
                    [
                        'product_id' => $product->id,
                        'quantity' => 10,
                    ],
                ],
            ]);

        $response->assertUnprocessable();

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'quantity' => 3,
        ]);

        $this->assertDatabaseCount('sales', 0);
    }
}
