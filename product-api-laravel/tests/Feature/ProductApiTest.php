<?php

namespace Tests\Feature;

use App\Models\Product;
use Database\Seeders\ProductSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductApiTest extends TestCase
{
    use RefreshDatabase;

    private array $auth = ['Authorization' => 'Bearer test-key'];

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.api_key' => 'test-key']);
        // on ne suppose pas que des donnees existent : on les cree
        $this->seed(ProductSeeder::class);
    }

    public function test_health_is_public(): void
    {
        $this->getJson('/health')->assertOk()->assertExactJson(['status' => 'UP']);
    }

    public function test_list_returns_plain_array(): void
    {
        $this->getJson('/api/products', $this->auth)
            ->assertOk()
            ->assertJsonCount(3)
            ->assertJsonStructure(['*' => ['id', 'name', 'price']]);
    }

    public function test_create_returns_201(): void
    {
        $this->postJson('/api/products', ['name' => 'Clavier mécanique', 'price' => 79.99], $this->auth)
            ->assertCreated()
            ->assertJsonPath('name', 'Clavier mécanique')
            ->assertJsonPath('price', 79.99)
            ->assertJsonStructure(['id', 'name', 'price']);

        $this->assertDatabaseHas('products', ['name' => 'Clavier mécanique']);
    }

    public function test_validation_returns_400_even_without_accept_header(): void
    {
        $this->post('/api/products', ['name' => '', 'price' => -1], $this->auth)
            ->assertStatus(400)
            ->assertJsonPath('message', 'Validation failed')
            ->assertJsonStructure(['status', 'message', 'errors' => ['name', 'price']]);
    }

    public function test_unknown_id_returns_404_json(): void
    {
        $this->getJson('/api/products/999999', $this->auth)
            ->assertNotFound()
            ->assertJsonPath('status', 404)
            ->assertJsonPath('message', 'Product 999999 not found');
    }

    public function test_update_and_patch_price(): void
    {
        $product = Product::factory()->create(['name' => 'Clavier', 'price' => 49.9]);

        $this->putJson("/api/products/{$product->id}", ['name' => 'Clavier RGB', 'price' => 59.9], $this->auth)
            ->assertOk()
            ->assertJsonPath('name', 'Clavier RGB');

        $this->patchJson("/api/products/{$product->id}/price", ['price' => 39.5], $this->auth)
            ->assertOk()
            ->assertJsonPath('price', 39.5);

        $this->patchJson("/api/products/{$product->id}/price", ['price' => 'abc'], $this->auth)
            ->assertStatus(400);
    }

    public function test_delete_returns_204_then_404(): void
    {
        $product = Product::factory()->create();

        $this->deleteJson("/api/products/{$product->id}", [], $this->auth)->assertNoContent();
        $this->getJson("/api/products/{$product->id}", $this->auth)->assertNotFound();
    }

    public function test_missing_or_wrong_key_returns_401(): void
    {
        $this->getJson('/api/products')->assertUnauthorized()->assertJsonPath('status', 401);
        $this->getJson('/api/products', ['Authorization' => 'Bearer wrong'])->assertUnauthorized();
    }
}
