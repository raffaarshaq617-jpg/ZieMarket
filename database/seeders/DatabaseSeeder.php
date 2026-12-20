<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Member;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Seed Users
        $admin = User::firstOrCreate(
            ['email' => 'admin@ziemarket.test'],
            [
                'name' => 'Admin ZieMarket',
                'role' => 'admin',
                'password' => 'password',
            ]
        );

        $kasir = User::firstOrCreate(
            ['email' => 'kasir@ziemarket.test'],
            [
                'name' => 'Kasir Utama',
                'role' => 'kasir',
                'password' => 'password',
            ]
        );

        User::firstOrCreate(
            ['email' => 'staff@ziemarket.test'],
            [
                'name' => 'Staff Gudang',
                'role' => 'staff',
                'password' => 'password',
            ]
        );

        // Seed Categories
        $categoryNames = [
            'Makanan' => 'Snack, roti, mie instan, dan makanan ringan',
            'Minuman' => 'Air mineral, teh, kopi, dan minuman kemasan',
            'Sembako' => 'Beras, minyak goreng, gula, dan kebutuhan pokok',
            'Kebersihan' => 'Sabun, deterjen, dan perlengkapan rumah tangga',
            'Alat Tulis' => 'Buku, pulpen, dan perlengkapan sekolah/kantor',
        ];

        $categories = [];
        foreach ($categoryNames as $name => $desc) {
            $categories[$name] = Category::firstOrCreate(
                ['slug' => Str::slug($name)],
                [
                    'name' => $name,
                    'description' => $desc,
                ]
            );
        }

        // Seed Members
        $membersData = [
            ['member_code' => 'MBR-0001', 'name' => 'Budi Santoso', 'email' => 'budi@example.com', 'phone' => '081234567801', 'address' => 'Jl. Merdeka No. 10, Bandung', 'points' => 45],
            ['member_code' => 'MBR-0002', 'name' => 'Siti Aminah', 'email' => 'siti@example.com', 'phone' => '081234567802', 'address' => 'Jl. Sudirman No. 25, Bandung', 'points' => 80],
            ['member_code' => 'MBR-0003', 'name' => 'Andi Pratama', 'email' => 'andi@example.com', 'phone' => '081234567803', 'address' => 'Jl. Asia Afrika No. 7, Bandung', 'points' => 25],
            ['member_code' => 'MBR-0004', 'name' => 'Rina Kartika', 'email' => 'rina@example.com', 'phone' => '081234567804', 'address' => 'Jl. Braga No. 12, Bandung', 'points' => 120],
            ['member_code' => 'MBR-0005', 'name' => 'Dedi Kurniawan', 'email' => 'dedi@example.com', 'phone' => '081234567805', 'address' => 'Jl. Dago No. 88, Bandung', 'points' => 15],
        ];

        $members = [];
        foreach ($membersData as $m) {
            $members[] = Member::firstOrCreate(['member_code' => $m['member_code']], $m);
        }

        // Seed Products (assign categories to existing uncategorized products or create sample products)
        if (Product::count() === 0) {
            $sampleProducts = [
                ['name' => 'Indomie Goreng Original', 'category' => 'Makanan', 'price' => 3500, 'stock' => 120, 'description' => 'Mie instan goreng rasa original 85g', 'image' => 'assets/assets/img/prod-1.jpg'],
                ['name' => 'Chitato Sapi Panggang', 'category' => 'Makanan', 'price' => 12000, 'stock' => 40, 'description' => 'Keripik kentang rasa sapi panggang 68g', 'image' => 'assets/assets/img/prod-2.jpg'],
                ['name' => 'Aqua Botol 600ml', 'category' => 'Minuman', 'price' => 4000, 'stock' => 150, 'description' => 'Air mineral pegunungan 600ml', 'image' => 'assets/assets/img/prod-3.jpg'],
                ['name' => 'Teh Pucuk Harum 350ml', 'category' => 'Minuman', 'price' => 4500, 'stock' => 85, 'description' => 'Minuman teh melati siap minum', 'image' => 'assets/assets/img/prod-4.jpg'],
                ['name' => 'Beras Pandan Wangi 5kg', 'category' => 'Sembako', 'price' => 75000, 'stock' => 20, 'description' => 'Beras premium pulen kemasan 5kg', 'image' => 'assets/assets/img/prod-5.jpg'],
                ['name' => 'Minyak Goreng 2L', 'category' => 'Sembako', 'price' => 36000, 'stock' => 8, 'description' => 'Minyak goreng kelapa sawit pouch 2 liter', 'image' => 'assets/assets/img/prod-1.jpg'],
                ['name' => 'Sabun Lifebuoy Cair 450ml', 'category' => 'Kebersihan', 'price' => 24000, 'stock' => 30, 'description' => 'Sabun mandi cair antibakteri refill', 'image' => 'assets/assets/img/prod-2.jpg'],
                ['name' => 'Buku Tulis Sidu 38 Lembar', 'category' => 'Alat Tulis', 'price' => 5000, 'stock' => 6, 'description' => 'Buku tulis kualitas bagus isi 38 lembar', 'image' => 'assets/assets/img/prod-3.jpg'],
            ];

            foreach ($sampleProducts as $item) {
                Product::create([
                    'category_id' => $categories[$item['category']]->id,
                    'name' => $item['name'],
                    'description' => $item['description'],
                    'price' => $item['price'],
                    'stock' => $item['stock'],
                    'image' => $item['image'],
                ]);
            }
        } else {
            // Link existing uncategorized products to categories evenly so UI looks rich
            $catIds = collect($categories)->pluck('id')->values();
            Product::whereNull('category_id')->get()->each(function (Product $p, int $idx) use ($catIds) {
                $p->update(['category_id' => $catIds[$idx % $catIds->count()]]);
            });
        }

        // Seed Sample Transactions if none exist
        if (Transaction::count() === 0 && Product::count() >= 2) {
            $products = Product::take(4)->get();

            $trx1 = Transaction::create([
                'invoice_number' => 'INV-' . now()->format('Ymd') . '-0001',
                'member_id' => $members[0]->id,
                'user_id' => $kasir->id,
                'transaction_date' => now()->subHours(2),
                'total_amount' => ($products[0]->price * 2) + $products[1]->price,
                'paid_amount' => ($products[0]->price * 2) + $products[1]->price + 5000,
                'change_amount' => 5000,
                'payment_method' => 'cash',
                'status' => 'completed',
                'notes' => 'Transaksi contoh 1',
            ]);

            $trx1->items()->create([
                'product_id' => $products[0]->id,
                'product_name' => $products[0]->name,
                'price' => $products[0]->price,
                'quantity' => 2,
                'subtotal' => $products[0]->price * 2,
            ]);

            $trx1->items()->create([
                'product_id' => $products[1]->id,
                'product_name' => $products[1]->name,
                'price' => $products[1]->price,
                'quantity' => 1,
                'subtotal' => $products[1]->price,
            ]);

            $trx2 = Transaction::create([
                'invoice_number' => 'INV-' . now()->format('Ymd') . '-0002',
                'member_id' => $members[1]->id,
                'user_id' => $admin->id,
                'transaction_date' => now()->subHour(),
                'total_amount' => $products[1]->price * 3,
                'paid_amount' => $products[1]->price * 3,
                'change_amount' => 0,
                'payment_method' => 'qris',
                'status' => 'completed',
                'notes' => 'Pembayaran via QRIS',
            ]);

            $trx2->items()->create([
                'product_id' => $products[1]->id,
                'product_name' => $products[1]->name,
                'price' => $products[1]->price,
                'quantity' => 3,
                'subtotal' => $products[1]->price * 3,
            ]);
        }
    }
}
