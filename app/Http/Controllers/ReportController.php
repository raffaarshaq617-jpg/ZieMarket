<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Member;
use App\Models\Product;
use App\Models\Transaction;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function transactions(Request $request)
    {
        $startDate = $request->query('start_date');
        $endDate = $request->query('end_date');
        $paymentMethod = $request->query('payment_method');
        $status = $request->query('status');

        $query = Transaction::with(['member', 'user', 'items'])
            ->when($startDate, fn ($q) => $q->whereDate('transaction_date', '>=', $startDate))
            ->when($endDate, fn ($q) => $q->whereDate('transaction_date', '<=', $endDate))
            ->when($paymentMethod, fn ($q) => $q->where('payment_method', $paymentMethod))
            ->when($status, fn ($q) => $q->where('status', $status))
            ->latest('transaction_date')
            ->latest('id');

        $transactions = $query->get();

        $completedTransactions = $transactions->where('status', 'completed');
        $summary = [
            'total_transactions' => $transactions->count(),
            'completed_count' => $completedTransactions->count(),
            'total_revenue' => (int) $completedTransactions->sum('total_amount'),
            'average_transaction' => $completedTransactions->count() > 0
                ? (int) round($completedTransactions->avg('total_amount'))
                : 0,
            'total_items_sold' => (int) $completedTransactions->sum(fn ($trx) => $trx->items->sum('quantity')),
        ];

        $tableData = $transactions->values()->map(function (Transaction $trx, int $index) {
            return [
                'id' => $trx->id,
                'number' => $index + 1,
                'invoice_number' => $trx->invoice_number,
                'transaction_date' => $trx->transaction_date?->format('Y-m-d H:i') ?? '-',
                'member_name' => $trx->member?->name ?? 'Umum',
                'cashier_name' => $trx->user?->name ?? '-',
                'total_qty' => (int) $trx->items->sum('quantity'),
                'payment_method' => strtoupper($trx->payment_method),
                'status' => $trx->status,
                'total_amount' => (int) $trx->total_amount,
            ];
        });

        return view('reports.transactions', compact(
            'summary',
            'tableData',
            'startDate',
            'endDate',
            'paymentMethod',
            'status'
        ));
    }

    public function products(Request $request)
    {
        $categoryId = $request->query('category_id');
        $stockStatus = $request->query('stock_status');

        $categories = Category::orderBy('name')->get();

        $products = Product::with([
            'category',
            'transactionItems' => function ($query) {
                $query->whereHas('transaction', fn ($q) => $q->where('status', 'completed'));
            },
        ])
            ->when($categoryId, fn ($q) => $q->where('category_id', $categoryId))
            ->when($stockStatus === 'out', fn ($q) => $q->where('stock', '<=', 0))
            ->when($stockStatus === 'low', fn ($q) => $q->where('stock', '>', 0)->where('stock', '<=', 10))
            ->when($stockStatus === 'available', fn ($q) => $q->where('stock', '>', 10))
            ->orderBy('name')
            ->get();

        $tableData = $products->values()->map(function (Product $product, int $index) {
            $soldQty = (int) $product->transactionItems->sum('quantity');
            $revenue = (int) $product->transactionItems->sum('subtotal');

            return [
                'id' => $product->id,
                'number' => $index + 1,
                'name' => $product->name,
                'category_name' => $product->category?->name ?? '-',
                'price' => (int) $product->price,
                'stock' => (int) $product->stock,
                'inventory_value' => (int) $product->price * (int) $product->stock,
                'sold_qty' => $soldQty,
                'revenue' => $revenue,
            ];
        });

        $summary = [
            'total_products' => $tableData->count(),
            'total_stock' => (int) $tableData->sum('stock'),
            'inventory_value' => (int) $tableData->sum('inventory_value'),
            'total_sold_qty' => (int) $tableData->sum('sold_qty'),
            'total_revenue' => (int) $tableData->sum('revenue'),
        ];

        return view('reports.products', compact(
            'categories',
            'categoryId',
            'stockStatus',
            'summary',
            'tableData'
        ));
    }

    public function members(Request $request)
    {
        $minPoints = $request->query('min_points');

        $members = Member::with([
            'transactions' => fn ($q) => $q->where('status', 'completed'),
        ])
            ->when($minPoints !== null && $minPoints !== '', fn ($q) => $q->where('points', '>=', (int) $minPoints))
            ->orderByDesc('points')
            ->orderBy('name')
            ->get();

        $tableData = $members->values()->map(function (Member $member, int $index) {
            $trxCount = $member->transactions->count();
            $totalSpent = (int) $member->transactions->sum('total_amount');

            return [
                'id' => $member->id,
                'number' => $index + 1,
                'member_code' => $member->member_code,
                'name' => $member->name,
                'phone' => $member->phone ?? '-',
                'email' => $member->email ?? '-',
                'points' => (int) $member->points,
                'transactions_count' => $trxCount,
                'total_spent' => $totalSpent,
            ];
        });

        $topMember = $tableData->sortByDesc('total_spent')->first();

        $summary = [
            'total_members' => $tableData->count(),
            'total_points' => (int) $tableData->sum('points'),
            'total_spent' => (int) $tableData->sum('total_spent'),
            'top_member_name' => ($topMember && $topMember['total_spent'] > 0) ? $topMember['name'] : '-',
        ];

        return view('reports.members', compact('summary', 'tableData', 'minPoints'));
    }
}
