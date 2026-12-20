<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Member;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\User;

class DashboardController extends Controller
{
    public function index()
    {
        $stats = [
            'members' => Member::count(),
            'categories' => Category::count(),
            'products' => Product::count(),
            'users' => User::count(),
            'transactions' => Transaction::count(),
            'revenue' => (int) Transaction::where('status', 'completed')->sum('total_amount'),
            'today_transactions' => Transaction::whereDate('transaction_date', today())->count(),
            'today_revenue' => (int) Transaction::where('status', 'completed')
                ->whereDate('transaction_date', today())
                ->sum('total_amount'),
        ];

        $recentTransactions = Transaction::with(['member', 'user'])
            ->latest('transaction_date')
            ->latest('id')
            ->take(5)
            ->get();

        $lowStockProducts = Product::with('category')
            ->where('stock', '<=', 10)
            ->orderBy('stock')
            ->take(5)
            ->get();

        return view('dashboard', compact('stats', 'recentTransactions', 'lowStockProducts'));
    }
}
