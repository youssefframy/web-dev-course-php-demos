<?php

namespace Tests\Feature;

use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ProductTest extends TestCase
{
    // Every test starts with empty tables, so tests cannot affect each other.
    // The test database is SQLite in memory (see phpunit.xml), never productDB.
    use RefreshDatabase;

    /** A valid set of form fields, which a test can change one field of. */
    private function fields(array $overrides = []): array
    {
        return array_merge([
            'code' => 'GCON-SD-01',
            'name' => 'Steam Deck OLED 256GB',
            'quantity' => 20,
            'price' => 479,
            'description' => 'A handheld console.',
        ], $overrides);
    }

    public function test_the_list_shows_three_products_to_a_page(): void
    {
        Product::factory()->count(4)->create();

        $this->get('/products')
            ->assertOk()
            ->assertViewHas('products', fn ($products) => $products->count() === 3 && $products->total() === 4);

        $this->get('/products?page=2')->assertViewHas('products', fn ($products) => $products->count() === 1);
    }

    public function test_an_empty_list_says_so(): void
    {
        $this->get('/products')->assertOk()->assertSee('No Product Found!');
    }

    public function test_a_product_can_be_added(): void
    {
        $this->post('/products', $this->fields())
            ->assertRedirect('/products')
            ->assertSessionHas('success', 'New product is added successfully.');

        $this->assertDatabaseHas('products', ['code' => 'GCON-SD-01', 'quantity' => 20]);
    }

    public function test_a_visitor_cannot_choose_the_id(): void
    {
        $this->post('/products', $this->fields(['id' => 999]));

        $this->assertDatabaseMissing('products', ['id' => 999]);
        $this->assertDatabaseCount('products', 1);
    }

    #[DataProvider('invalidFields')]
    public function test_bad_fields_are_refused(string $field, mixed $value): void
    {
        $this->post('/products', $this->fields([$field => $value]))
            ->assertSessionHasErrors($field);

        $this->assertDatabaseCount('products', 0);
    }

    public static function invalidFields(): array
    {
        return [
            'code is required' => ['code', ''],
            'code is too long' => ['code', str_repeat('x', 51)],
            'name is required' => ['name', ''],
            'quantity is not a whole number' => ['quantity', '2.5'],
            'quantity is below 1' => ['quantity', 0],
            'quantity is above 10000' => ['quantity', 10001],
            'price is not a number' => ['price', 'abc'],
            'price is negative' => ['price', -1],
        ];
    }

    public function test_the_code_must_be_unique_when_adding(): void
    {
        Product::factory()->create(['code' => 'GCON-SD-01']);

        $this->post('/products', $this->fields())->assertSessionHasErrors('code');
    }

    public function test_a_product_page_shows_the_details(): void
    {
        $product = Product::factory()->create(['name' => 'Steam Deck']);

        $this->get("/products/{$product->id}")->assertOk()->assertSee('Steam Deck');
        $this->get('/products/424242')->assertNotFound();
    }

    public function test_a_product_can_be_updated_and_keeps_its_own_code(): void
    {
        $product = Product::factory()->create(['code' => 'GCON-SD-01']);

        $this->from("/products/{$product->id}/edit")
            ->put("/products/{$product->id}", $this->fields(['name' => 'Renamed']))
            ->assertRedirect("/products/{$product->id}/edit")
            ->assertSessionHas('success', 'Product is updated successfully.');

        $this->assertDatabaseHas('products', ['id' => $product->id, 'name' => 'Renamed']);
    }

    public function test_an_update_cannot_take_another_products_code(): void
    {
        Product::factory()->create(['code' => 'TAKEN']);
        $product = Product::factory()->create(['code' => 'MINE']);

        $this->put("/products/{$product->id}", $this->fields(['code' => 'TAKEN']))
            ->assertSessionHasErrors('code');

        $this->assertDatabaseHas('products', ['id' => $product->id, 'code' => 'MINE']);
    }

    public function test_a_product_can_be_deleted(): void
    {
        $product = Product::factory()->create();

        $this->delete("/products/{$product->id}")
            ->assertRedirect('/products')
            ->assertSessionHas('success', 'Product is deleted successfully.');

        $this->assertDatabaseMissing('products', ['id' => $product->id]);
    }

    public function test_search_matches_the_code_or_the_name(): void
    {
        Product::factory()->create(['code' => 'LTOP-FW-16', 'name' => 'Framework Laptop']);
        Product::factory()->create(['code' => 'GCON-SD-01', 'name' => 'Steam Deck']);

        $this->get('/products?q=deck')
            ->assertViewHas('products', fn ($products) => $products->pluck('code')->all() === ['GCON-SD-01']);

        $this->get('/products?q=LTOP')
            ->assertViewHas('products', fn ($products) => $products->pluck('code')->all() === ['LTOP-FW-16']);
    }

    public function test_page_links_keep_the_search_text(): void
    {
        Product::factory()->count(4)->create(['name' => 'Widget']);

        $this->get('/products?q=widget')->assertSee('q=widget&amp;page=2', false);
    }
}
