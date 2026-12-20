@extends('templates.layoutApp')

@section('content')
    <div class="app-content-header">
        <div class="container-fluid">
            <div class="row">
                <div class="col-sm-6">
                    <h1 class="mb-0 fs-3">Dashboard</h1>
                </div>
                <div class="col-sm-6">
                    <nav aria-label="breadcrumb">
                        <ol class="breadcrumb float-sm-end">
                            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                            <li class="breadcrumb-item active" aria-current="page">Dashboard</li>
                        </ol>
                    </nav>
                </div>
            </div>
        </div>
    </div>

    <div class="app-content">
        <div class="container-fluid">
            <!-- Summary Cards -->
            <div class="row g-3 mb-4">
                <div class="col-12 col-sm-6 col-lg-3">
                    <div class="info-box shadow-sm">
                        <span class="info-box-icon text-bg-primary shadow-sm">
                            <i class="bi bi-people-fill"></i>
                        </span>
                        <div class="info-box-content">
                            <span class="info-box-text">Members</span>
                            <span class="info-box-number">{{ number_format($stats['members']) }}</span>
                            <a href="{{ route('members.index') }}" class="small text-decoration-none">Kelola Members &rarr;</a>
                        </div>
                    </div>
                </div>

                <div class="col-12 col-sm-6 col-lg-3">
                    <div class="info-box shadow-sm">
                        <span class="info-box-icon text-bg-info shadow-sm">
                            <i class="bi bi-tags-fill"></i>
                        </span>
                        <div class="info-box-content">
                            <span class="info-box-text">Categories</span>
                            <span class="info-box-number">{{ number_format($stats['categories']) }}</span>
                            <a href="{{ route('categories.index') }}" class="small text-decoration-none">Kelola Categories &rarr;</a>
                        </div>
                    </div>
                </div>

                <div class="col-12 col-sm-6 col-lg-3">
                    <div class="info-box shadow-sm">
                        <span class="info-box-icon text-bg-success shadow-sm">
                            <i class="bi bi-box-seam-fill"></i>
                        </span>
                        <div class="info-box-content">
                            <span class="info-box-text">Products</span>
                            <span class="info-box-number">{{ number_format($stats['products']) }}</span>
                            <a href="{{ route('products.index') }}" class="small text-decoration-none">Kelola Products &rarr;</a>
                        </div>
                    </div>
                </div>

                <div class="col-12 col-sm-6 col-lg-3">
                    <div class="info-box shadow-sm">
                        <span class="info-box-icon text-bg-warning shadow-sm">
                            <i class="bi bi-person-badge-fill"></i>
                        </span>
                        <div class="info-box-content">
                            <span class="info-box-text">Users</span>
                            <span class="info-box-number">{{ number_format($stats['users']) }}</span>
                            <a href="{{ route('users.index') }}" class="small text-decoration-none">Kelola Users &rarr;</a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Sales Overview -->
            <div class="row g-3 mb-4">
                <div class="col-12 col-md-4">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body">
                            <div class="text-body-secondary small">Total Pendapatan (Completed)</div>
                            <div class="fs-3 fw-bold text-success mt-1">
                                Rp {{ number_format($stats['revenue'], 0, ',', '.') }}
                            </div>
                            <div class="small text-body-secondary mt-2">
                                Hari ini: <strong>Rp {{ number_format($stats['today_revenue'], 0, ',', '.') }}</strong>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-12 col-md-4">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body">
                            <div class="text-body-secondary small">Total Transaksi</div>
                            <div class="fs-3 fw-bold text-primary mt-1">
                                {{ number_format($stats['transactions']) }}
                            </div>
                            <div class="small text-body-secondary mt-2">
                                Transaksi hari ini: <strong>{{ number_format($stats['today_transactions']) }}</strong>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-12 col-md-4">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body d-flex flex-column justify-content-between">
                            <div class="text-body-secondary small mb-2">Aksi Cepat</div>
                            <div class="d-flex flex-wrap gap-2">
                                <a href="{{ route('transactions.create') }}" class="btn btn-primary btn-sm">
                                    <i class="bi bi-cart-plus me-1"></i> Buat Order
                                </a>
                                <a href="{{ route('products.create') }}" class="btn btn-outline-success btn-sm">
                                    <i class="bi bi-plus-circle me-1"></i> Tambah Produk
                                </a>
                                <a href="{{ route('members.create') }}" class="btn btn-outline-secondary btn-sm">
                                    <i class="bi bi-person-plus me-1"></i> Tambah Member
                                </a>
                                <a href="{{ route('reports.transactions') }}" class="btn btn-outline-info btn-sm">
                                    <i class="bi bi-graph-up me-1"></i> Laporan
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Tables Row -->
            <div class="row g-3">
                <div class="col-12 col-lg-7">
                    <div class="card shadow-sm">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h3 class="card-title mb-0">Transaksi Terbaru</h3>
                            <a href="{{ route('transactions.index') }}" class="btn btn-sm btn-outline-primary">Lihat Semua</a>
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-hover align-middle mb-0">
                                    <thead>
                                        <tr>
                                            <th>Invoice</th>
                                            <th>Tanggal</th>
                                            <th>Member</th>
                                            <th class="text-end">Total</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse ($recentTransactions as $trx)
                                            <tr>
                                                <td>
                                                    <a href="{{ route('transactions.show', $trx) }}" class="fw-semibold text-decoration-none">
                                                        {{ $trx->invoice_number }}
                                                    </a>
                                                </td>
                                                <td>{{ $trx->transaction_date?->format('d M Y H:i') }}</td>
                                                <td>{{ $trx->member?->name ?? 'Umum' }}</td>
                                                <td class="text-end">Rp {{ number_format($trx->total_amount, 0, ',', '.') }}</td>
                                                <td>
                                                    @if ($trx->status === 'completed')
                                                        <span class="badge text-bg-success">Completed</span>
                                                    @elseif ($trx->status === 'pending')
                                                        <span class="badge text-bg-warning">Pending</span>
                                                    @else
                                                        <span class="badge text-bg-danger">Cancelled</span>
                                                    @endif
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="5" class="text-center text-body-secondary py-4">
                                                    Belum ada transaksi.
                                                </td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-12 col-lg-5">
                    <div class="card shadow-sm">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h3 class="card-title mb-0">Stok Menipis (&le; 10)</h3>
                            <a href="{{ route('reports.products', ['stock_status' => 'low']) }}" class="btn btn-sm btn-outline-warning">Laporan Stok</a>
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-hover align-middle mb-0">
                                    <thead>
                                        <tr>
                                            <th>Produk</th>
                                            <th>Kategori</th>
                                            <th class="text-end">Stok</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse ($lowStockProducts as $item)
                                            <tr>
                                                <td>
                                                    <a href="{{ route('products.edit', $item) }}" class="text-decoration-none">
                                                        {{ $item->name }}
                                                    </a>
                                                </td>
                                                <td>{{ $item->category?->name ?? '-' }}</td>
                                                <td class="text-end">
                                                    <span class="badge {{ $item->stock <= 0 ? 'text-bg-danger' : 'text-bg-warning' }}">
                                                        {{ $item->stock }}
                                                    </span>
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="3" class="text-center text-body-secondary py-4">
                                                    Semua stok produk aman.
                                                </td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
