@extends('templates.layoutApp')

@push('style')
    <style>
        @media print {
            .app-header, .app-sidebar, .app-footer, .no-print {
                display: none !important;
            }
            .app-main {
                margin: 0 !important;
                padding: 0 !important;
            }
            .card {
                border: none !important;
                box-shadow: none !important;
            }
        }
    </style>
@endpush

@section('content')
    <div class="app-content-header no-print">
        <div class="container-fluid">
            <div class="row">
                <div class="col-sm-6">
                    <h1 class="mb-0 fs-3">Detail Transaksi</h1>
                </div>
                <div class="col-sm-6">
                    <nav aria-label="breadcrumb">
                        <ol class="breadcrumb float-sm-end">
                            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                            <li class="breadcrumb-item"><a href="{{ route('transactions.index') }}">Transactions</a></li>
                            <li class="breadcrumb-item active" aria-current="page">{{ $transaction->invoice_number }}</li>
                        </ol>
                    </nav>
                </div>
            </div>
        </div>
    </div>

    <div class="app-content">
        <div class="container-fluid">
            @if (session('success'))
                <div class="alert alert-success alert-dismissible fade show no-print" role="status">
                    {{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif

            @if ($errors->any())
                <div class="alert alert-danger no-print" role="alert">
                    <ul class="mb-0">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="row g-3">
                <div class="col-12 col-lg-8">
                    <div class="card">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <div>
                                <h3 class="card-title mb-0">Struk #{{ $transaction->invoice_number }}</h3>
                            </div>
                            <div class="d-flex gap-2 no-print">
                                <button type="button" onclick="window.print()" class="btn btn-sm btn-outline-primary">
                                    <i class="bi bi-printer me-1"></i> Cetak Struk
                                </button>
                                <a href="{{ route('transactions.create') }}" class="btn btn-sm btn-primary">
                                    <i class="bi bi-cart-plus me-1"></i> Order Baru
                                </a>
                            </div>
                        </div>

                        <div class="card-body">
                            <div class="row mb-4">
                                <div class="col-sm-6">
                                    <h5 class="fw-bold mb-1">ZieMarket</h5>
                                    <div class="text-body-secondary small">Point of Sale &amp; Retail System</div>
                                </div>
                                <div class="col-sm-6 text-sm-end mt-2 mt-sm-0">
                                    <div><strong>Invoice:</strong> {{ $transaction->invoice_number }}</div>
                                    <div><strong>Tanggal:</strong> {{ $transaction->transaction_date?->format('d M Y H:i') }}</div>
                                    <div>
                                        <strong>Status:</strong>
                                        @if ($transaction->status === 'completed')
                                            <span class="badge text-bg-success">Completed</span>
                                        @elseif ($transaction->status === 'pending')
                                            <span class="badge text-bg-warning">Pending</span>
                                        @else
                                            <span class="badge text-bg-danger">Cancelled</span>
                                        @endif
                                    </div>
                                </div>
                            </div>

                            <div class="row mb-3 small">
                                <div class="col-sm-4">
                                    <span class="text-body-secondary">Member:</span>
                                    <div class="fw-semibold">
                                        {{ $transaction->member?->name ?? 'Pelanggan Umum' }}
                                        @if ($transaction->member)
                                            <span class="text-body-secondary">({{ $transaction->member->member_code }})</span>
                                        @endif
                                    </div>
                                </div>
                                <div class="col-sm-4">
                                    <span class="text-body-secondary">Kasir:</span>
                                    <div class="fw-semibold">{{ $transaction->user?->name ?? '-' }}</div>
                                </div>
                                <div class="col-sm-4">
                                    <span class="text-body-secondary">Metode Pembayaran:</span>
                                    <div class="fw-semibold text-uppercase">{{ $transaction->payment_method }}</div>
                                </div>
                            </div>

                            <div class="table-responsive">
                                <table class="table table-bordered align-middle">
                                    <thead class="table-light">
                                        <tr>
                                            <th style="width: 50px;">No</th>
                                            <th>Produk</th>
                                            <th class="text-end">Harga Satuan</th>
                                            <th class="text-center" style="width: 80px;">Qty</th>
                                            <th class="text-end">Subtotal</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($transaction->items as $idx => $item)
                                            <tr>
                                                <td>{{ $idx + 1 }}</td>
                                                <td>{{ $item->product_name }}</td>
                                                <td class="text-end">Rp {{ number_format($item->price, 0, ',', '.') }}</td>
                                                <td class="text-center">{{ $item->quantity }}</td>
                                                <td class="text-end">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                    <tfoot>
                                        <tr>
                                            <th colspan="4" class="text-end">Total</th>
                                            <th class="text-end fs-5">Rp {{ number_format($transaction->total_amount, 0, ',', '.') }}</th>
                                        </tr>
                                        <tr>
                                            <td colspan="4" class="text-end">Bayar</td>
                                            <td class="text-end">Rp {{ number_format($transaction->paid_amount, 0, ',', '.') }}</td>
                                        </tr>
                                        <tr>
                                            <td colspan="4" class="text-end">Kembalian</td>
                                            <td class="text-end text-success fw-semibold">Rp {{ number_format($transaction->change_amount, 0, ',', '.') }}</td>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>

                            @if ($transaction->notes)
                                <div class="mt-3 small">
                                    <strong>Catatan:</strong> {{ $transaction->notes }}
                                </div>
                            @endif
                        </div>
                    </div>
                </div>

                <div class="col-12 col-lg-4 no-print">
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title mb-0">Kelola Transaksi</h3>
                        </div>
                        <form action="{{ route('transactions.update', $transaction) }}" method="POST">
                            @csrf
                            @method('PUT')
                            <div class="card-body">
                                <div class="mb-3">
                                    <label for="status" class="form-label">Status Transaksi</label>
                                    <select id="status" name="status" class="form-select">
                                        <option value="completed" @selected($transaction->status === 'completed')>Completed</option>
                                        <option value="pending" @selected($transaction->status === 'pending')>Pending</option>
                                        <option value="cancelled" @selected($transaction->status === 'cancelled')>Cancelled</option>
                                    </select>
                                    <div class="form-text">Mengubah status ke Cancelled akan otomatis mengembalikan stok produk.</div>
                                </div>

                                <div class="mb-3">
                                    <label for="notes" class="form-label">Catatan</label>
                                    <textarea id="notes" name="notes" rows="3" class="form-control">{{ old('notes', $transaction->notes) }}</textarea>
                                </div>
                            </div>
                            <div class="card-footer d-flex justify-content-between">
                                <a href="{{ route('transactions.index') }}" class="btn btn-secondary btn-sm">Kembali</a>
                                <button type="submit" class="btn btn-primary btn-sm">Simpan Status</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
