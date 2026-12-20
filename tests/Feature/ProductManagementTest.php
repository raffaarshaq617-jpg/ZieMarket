<?php

namespace Tests\Feature;

use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ProductManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_product_list_numbers_rows_from_one_independently_of_database_ids(): void
    {
        $olderProduct = Product::create([
            'id' => 13,
            'image' => 'products/older.jpg',
            'name' => 'Older product',
            'description' => 'Description',
            'price' => 1000,
            'stock' => 5,
            'created_at' => now()->subMinute(),
        ]);
        $newerProduct = Product::create([
            'id' => 14,
            'image' => 'products/newer.jpg',
            'name' => 'Newer product',
            'description' => 'Description',
            'price' => 2000,
            'stock' => 10,
        ]);
        DB::table('products')->where('id', $olderProduct->id)->update(['created_at' => now()->subMinute()]);
        DB::table('products')->where('id', $newerProduct->id)->update(['created_at' => now()]);

        $this->get(route('products.api'))
            ->assertOk()
            ->assertJsonPath('0.id', $newerProduct->id)
            ->assertJsonPath('0.number', 1)
            ->assertJsonPath('1.id', $olderProduct->id)
            ->assertJsonPath('1.number', 2);
    }

    public function test_product_can_be_edited(): void
    {
        $product = Product::create([
            'image' => 'products/current.jpg',
            'name' => 'Old name',
            'description' => 'Old description',
            'price' => 1000,
            'stock' => 5,
        ]);

        $this->get(route('products.edit', $product))
            ->assertOk()
            ->assertSee('Edit Produk');

        $this->put(route('products.update', $product), [
            'name' => 'Updated name',
            'description' => 'Updated description',
            'price' => 2500,
            'stock' => 12,
        ])->assertRedirect(route('products.index'));

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'name' => 'Updated name',
            'description' => 'Updated description',
            'price' => 2500,
            'stock' => 12,
            'image' => 'products/current.jpg',
        ]);
    }

    public function test_product_can_be_deleted(): void
    {
        $product = Product::create([
            'image' => 'products/current.jpg',
            'name' => 'Product to delete',
            'description' => 'Description',
            'price' => 1000,
            'stock' => 5,
        ]);

        $this->get(route('products.index'))
            ->assertOk()
            ->assertSee('Hapus', false);

        $this->delete(route('products.destroy', $product))
            ->assertRedirect(route('products.index'));

        $this->assertDatabaseMissing('products', ['id' => $product->id]);
    }
}
