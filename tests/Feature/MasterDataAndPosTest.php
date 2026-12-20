<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Member;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MasterDataAndPosTest extends TestCase
{
    use RefreshDatabase;

    public function test_categories_crud_and_api_work(): void
    {
        $this->get(route('categories.index'))->assertOk()->assertSee('Categories');
        $this->get(route('categories.create'))->assertOk()->assertSee('Tambah Kategori');

        $this->post(route('categories.store'), [
            'name' => 'Minuman Dingin',
            'description' => 'Aneka minuman dingin',
        ])->assertRedirect(route('categories.index'));

        $category = Category::where('name', 'Minuman Dingin')->firstOrFail();
        $this->assertSame('minuman-dingin', $category->slug);

        $this->get(route('categories.api'))
            ->assertOk()
            ->assertJsonPath('0.name', 'Minuman Dingin')
            ->assertJsonPath('0.number', 1);

        $this->get(route('categories.edit', $category))->assertOk()->assertSee('Edit Kategori');

        $this->put(route('categories.update', $category), [
            'name' => 'Minuman Segar',
            'slug' => '',
            'description' => 'Updated',
        ])->assertRedirect(route('categories.index'));

        $this->assertDatabaseHas('categories', [
            'id' => $category->id,
            'name' => 'Minuman Segar',
            'slug' => 'minuman-segar',
        ]);

        $this->delete(route('categories.destroy', $category))
            ->assertRedirect(route('categories.index'));

        $this->assertDatabaseMissing('categories', ['id' => $category->id]);
    }

    public function test_members_crud_and_api_work(): void
    {
        $this->get(route('members.index'))->assertOk()->assertSee('Members');
        $this->get(route('members.create'))->assertOk()->assertSee('Tambah Member');

        $this->post(route('members.store'), [
            'name' => 'Budi Santoso',
            'email' => 'budi@example.com',
            'phone' => '081234567890',
            'address' => 'Bandung',
            'points' => 20,
        ])->assertRedirect(route('members.index'));

        $member = Member::where('email', 'budi@example.com')->firstOrFail();
        $this->assertStringStartsWith('MBR-', $member->member_code);

        $this->get(route('members.api'))
            ->assertOk()
            ->assertJsonPath('0.name', 'Budi Santoso')
            ->assertJsonPath('0.number', 1);

        $this->get(route('members.edit', $member))->assertOk()->assertSee('Edit Member');

        $this->put(route('members.update', $member), [
            'member_code' => $member->member_code,
            'name' => 'Budi Updated',
            'email' => 'budi@example.com',
            'phone' => '089999999999',
            'address' => 'Jakarta',
            'points' => 50,
        ])->assertRedirect(route('members.index'));

        $this->assertDatabaseHas('members', [
            'id' => $member->id,
            'name' => 'Budi Updated',
            'points' => 50,
        ]);

        $this->delete(route('members.destroy', $member))
            ->assertRedirect(route('members.index'));

        $this->assertDatabaseMissing('members', ['id' => $member->id]);
    }

    public function test_products_create_with_category_works(): void
    {
        $category = Category::factory()->create(['name' => 'Snack']);

        $this->get(route('products.create'))->assertOk()->assertSee('Tambah Produk');

        $this->post(route('products.store'), [
            'category_id' => $category->id,
            'name' => 'Keripik Singkong',
            'description' => 'Renyah dan gurih',
            'price' => 15000,
            'stock' => 25,
        ])->assertRedirect(route('products.index'));

        $this->assertDatabaseHas('products', [
            'category_id' => $category->id,
            'name' => 'Keripik Singkong',
            'price' => 15000,
            'stock' => 25,
        ]);

        $this->get(route('products.api'))
            ->assertOk()
            ->assertJsonPath('0.category_name', 'Snack');
    }

    public function test_users_crud_and_api_work(): void
    {
        $this->get(route('users.index'))->assertOk()->assertSee('Users');
        $this->get(route('users.create'))->assertOk()->assertSee('Tambah User');

        $this->post(route('users.store'), [
            'name' => 'Kasir Satu',
            'email' => 'kasir1@example.com',
            'role' => 'kasir',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ])->assertRedirect(route('users.index'));

        $user = User::where('email', 'kasir1@example.com')->firstOrFail();

        $this->get(route('users.api'))
            ->assertOk()
            ->assertJsonPath('0.email', 'kasir1@example.com')
            ->assertJsonMissingPath('0.password');

        $this->get(route('users.edit', $user))->assertOk()->assertSee('Edit User');

        $this->put(route('users.update', $user), [
            'name' => 'Admin Utama',
            'email' => 'kasir1@example.com',
            'role' => 'admin',
            'password' => '',
            'password_confirmation' => '',
        ])->assertRedirect(route('users.index'));

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'Admin Utama',
            'role' => 'admin',
        ]);

        $this->delete(route('users.destroy', $user))
            ->assertRedirect(route('users.index'));

        $this->assertDatabaseMissing('users', ['id' => $user->id]);
    }

    public function test_transactions_pos_flow_updates_stock_member_points_and_reports(): void
    {
        $category = Category::factory()->create(['name' => 'Sembako']);
        $product = Product::create([
            'category_id' => $category->id,
            'image' => 'assets/assets/img/prod-1.jpg',
            'name' => 'Beras 5kg',
            'description' => 'Beras wangi',
            'price' => 50000,
            'stock' => 10,
        ]);
        $member = Member::factory()->create(['points' => 5]);
        $cashier = User::factory()->create(['role' => 'kasir']);

        $this->get(route('transactions.create'))->assertOk()->assertSee('Order / Kasir (POS)');

        // Stock validation check
        $this->post(route('transactions.store'), [
            'member_id' => $member->id,
            'user_id' => $cashier->id,
            'payment_method' => 'cash',
            'paid_amount' => 1000000,
            'items' => [
                ['product_id' => $product->id, 'quantity' => 50],
            ],
        ])->assertSessionHasErrors('items');

        // Valid transaction
        $response = $this->post(route('transactions.store'), [
            'member_id' => $member->id,
            'user_id' => $cashier->id,
            'payment_method' => 'cash',
            'paid_amount' => 120000,
            'notes' => 'Test POS',
            'items' => [
                ['product_id' => $product->id, 'quantity' => 2],
            ],
        ]);

        $transaction = Transaction::firstOrFail();
        $response->assertRedirect(route('transactions.show', $transaction));

        $this->assertSame(100000, (int) $transaction->total_amount);
        $this->assertSame(20000, (int) $transaction->change_amount);
        $this->assertSame(8, $product->fresh()->stock);
        $this->assertSame(15, $member->fresh()->points); // 5 + floor(100000 / 10000)

        // History, API, Show, Reports
        $this->get(route('transactions.index'))->assertOk();
        $this->get(route('transactions.api'))
            ->assertOk()
            ->assertJsonPath('0.invoice_number', $transaction->invoice_number);
        $this->get(route('transactions.show', $transaction))
            ->assertOk()
            ->assertSee($transaction->invoice_number);

        $this->get(route('reports.transactions'))->assertOk()->assertSee($transaction->invoice_number);
        $this->get(route('reports.products'))->assertOk()->assertSee('Beras 5kg');
        $this->get(route('reports.members'))->assertOk()->assertSee($member->name);

        // Cancel restores stock
        $this->put(route('transactions.update', $transaction), [
            'status' => 'cancelled',
        ])->assertRedirect(route('transactions.show', $transaction));
        $this->assertSame(10, $product->fresh()->stock);

        // Delete transaction
        $this->delete(route('transactions.destroy', $transaction))
            ->assertRedirect(route('transactions.index'));
        $this->assertDatabaseMissing('transactions', ['id' => $transaction->id]);
    }
}
