<?php

namespace App\Http\Controllers;

use App\Models\Member;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TransactionController extends Controller
{
    public function index()
    {
        return view('transactions.index');
    }

    public function apiData()
    {
        $transactions = Transaction::with(['member', 'user'])
            ->withCount('items')
            ->latest('transaction_date')
            ->latest('id')
            ->get()
            ->values()
            ->map(function (Transaction $transaction, int $index) {
                return [
                    'id' => $transaction->id,
                    'number' => $index + 1,
                    'invoice_number' => $transaction->invoice_number,
                    'transaction_date' => $transaction->transaction_date?->format('Y-m-d H:i') ?? '-',
                    'member_name' => $transaction->member?->name ?? 'Umum',
                    'cashier_name' => $transaction->user?->name ?? '-',
                    'items_count' => $transaction->items_count,
                    'total_amount' => (int) $transaction->total_amount,
                    'paid_amount' => (int) $transaction->paid_amount,
                    'change_amount' => (int) $transaction->change_amount,
                    'payment_method' => strtoupper($transaction->payment_method),
                    'status' => $transaction->status,
                ];
            });

        return response()->json($transactions);
    }

    public function create()
    {
        $products = Product::with('category')
            ->orderBy('name')
            ->get();
        $members = Member::orderBy('name')->get();
        $users = User::orderBy('name')->get();

        return view('transactions.create', compact('products', 'members', 'users'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'member_id' => 'nullable|exists:members,id',
            'user_id' => 'nullable|exists:users,id',
            'payment_method' => 'required|in:cash,qris,transfer,debit',
            'paid_amount' => 'required|numeric|min:0',
            'notes' => 'nullable|string|max:1000',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity' => 'required|integer|min:1',
        ], [
            'items.required' => 'Tambahkan minimal satu produk ke keranjang.',
            'items.min' => 'Tambahkan minimal satu produk ke keranjang.',
        ]);

        // Gabungkan item jika ada product_id yang sama
        $groupedQuantities = [];
        foreach ($validated['items'] as $item) {
            $productId = (int) $item['product_id'];
            $groupedQuantities[$productId] = ($groupedQuantities[$productId] ?? 0) + (int) $item['quantity'];
        }

        $transaction = DB::transaction(function () use ($validated, $groupedQuantities) {
            $products = Product::whereIn('id', array_keys($groupedQuantities))
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $lineItems = [];
            $totalAmount = 0;

            foreach ($groupedQuantities as $productId => $quantity) {
                $product = $products->get($productId);

                if (! $product) {
                    throw ValidationException::withMessages([
                        'items' => 'Salah satu produk tidak ditemukan.',
                    ]);
                }

                if ($product->stock < $quantity) {
                    throw ValidationException::withMessages([
                        'items' => "Stok produk \"{$product->name}\" tidak mencukupi (tersedia: {$product->stock}, diminta: {$quantity}).",
                    ]);
                }

                $subtotal = (int) $product->price * $quantity;
                $totalAmount += $subtotal;

                $lineItems[] = [
                    'product' => $product,
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'price' => (int) $product->price,
                    'quantity' => $quantity,
                    'subtotal' => $subtotal,
                ];
            }

            $paidAmount = (int) round((float) $validated['paid_amount']);
            if ($paidAmount < $totalAmount) {
                throw ValidationException::withMessages([
                    'paid_amount' => 'Nominal bayar kurang dari total belanja (Rp ' . number_format($totalAmount, 0, ',', '.') . ').',
                ]);
            }

            $transaction = Transaction::create([
                'invoice_number' => $this->generateInvoiceNumber(),
                'member_id' => $validated['member_id'] ?? null,
                'user_id' => $validated['user_id'] ?? null,
                'transaction_date' => now(),
                'total_amount' => $totalAmount,
                'paid_amount' => $paidAmount,
                'change_amount' => $paidAmount - $totalAmount,
                'payment_method' => $validated['payment_method'],
                'status' => 'completed',
                'notes' => $validated['notes'] ?? null,
            ]);

            foreach ($lineItems as $line) {
                $transaction->items()->create([
                    'product_id' => $line['product_id'],
                    'product_name' => $line['product_name'],
                    'price' => $line['price'],
                    'quantity' => $line['quantity'],
                    'subtotal' => $line['subtotal'],
                ]);

                $line['product']->decrement('stock', $line['quantity']);
            }

            if (! empty($validated['member_id'])) {
                $earnedPoints = intdiv($totalAmount, 10000);
                if ($earnedPoints > 0) {
                    Member::where('id', $validated['member_id'])->increment('points', $earnedPoints);
                }
            }

            return $transaction;
        });

        return redirect()
            ->route('transactions.show', $transaction)
            ->with('success', "Transaksi {$transaction->invoice_number} berhasil disimpan.");
    }

    public function show(Transaction $transaction)
    {
        $transaction->load(['member', 'user', 'items.product']);

        return view('transactions.show', compact('transaction'));
    }

    public function update(Request $request, Transaction $transaction)
    {
        $validated = $request->validate([
            'status' => 'required|in:completed,pending,cancelled',
            'notes' => 'nullable|string|max:1000',
        ]);

        DB::transaction(function () use ($transaction, $validated) {
            $oldStatus = $transaction->status;
            $newStatus = $validated['status'];

            $transaction->load('items.product');

            // Kembalikan stok jika transaksi yang sudah selesai dibatalkan
            if ($oldStatus === 'completed' && $newStatus === 'cancelled') {
                foreach ($transaction->items as $item) {
                    if ($item->product) {
                        $item->product->increment('stock', $item->quantity);
                    }
                }
            }

            // Kurangi stok kembali jika transaksi dibatalkan lalu diaktifkan ke completed
            if ($oldStatus === 'cancelled' && $newStatus === 'completed') {
                foreach ($transaction->items as $item) {
                    if ($item->product && $item->product->stock < $item->quantity) {
                        throw ValidationException::withMessages([
                            'status' => "Stok produk \"{$item->product_name}\" tidak cukup untuk mengaktifkan transaksi ini kembali.",
                        ]);
                    }
                }

                foreach ($transaction->items as $item) {
                    if ($item->product) {
                        $item->product->decrement('stock', $item->quantity);
                    }
                }
            }

            $transaction->update([
                'status' => $newStatus,
                'notes' => $validated['notes'] ?? $transaction->notes,
            ]);
        });

        return redirect()
            ->route('transactions.show', $transaction)
            ->with('success', 'Status transaksi berhasil diperbarui.');
    }

    public function destroy(Transaction $transaction)
    {
        DB::transaction(function () use ($transaction) {
            $transaction->load('items.product');

            if ($transaction->status === 'completed') {
                foreach ($transaction->items as $item) {
                    if ($item->product) {
                        $item->product->increment('stock', $item->quantity);
                    }
                }
            }

            $transaction->delete();
        });

        return redirect()
            ->route('transactions.index')
            ->with('success', 'Transaksi berhasil dihapus.');
    }

    private function generateInvoiceNumber(): string
    {
        $prefix = 'INV-' . now()->format('Ymd') . '-';
        $countToday = Transaction::where('invoice_number', 'like', $prefix . '%')->count();
        $sequence = $countToday + 1;

        do {
            $invoice = $prefix . str_pad((string) $sequence, 4, '0', STR_PAD_LEFT);
            $sequence++;
        } while (Transaction::where('invoice_number', $invoice)->exists());

        return $invoice;
    }
}
