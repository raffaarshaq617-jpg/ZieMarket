@extends('templates.layoutApp')

@push('style')
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/tabulator-tables@6.6.1/dist/css/tabulator_bootstrap5.min.css"
        crossorigin="anonymous" />
@endpush

@section('content')
    <div class="app-content-header">
        <div class="container-fluid">
            <div class="row">
                <div class="col-sm-6">
                    <h1 class="mb-0 fs-3">Laporan Produk</h1>
                </div>
                <div class="col-sm-6">
                    <nav aria-label="breadcrumb">
                        <ol class="breadcrumb float-sm-end">
                            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                            <li class="breadcrumb-item">Reports</li>
                            <li class="breadcrumb-item active" aria-current="page">Products</li>
                        </ol>
                    </nav>
                </div>
            </div>
        </div>
    </div>

    <div class="app-content">
        <div class="container-fluid">
            <!-- Filter -->
            <div class="card mb-3">
                <div class="card-body">
                    <form method="GET" action="{{ route('reports.products') }}" class="row g-2 align-items-end">
                        <div class="col-md-4">
                            <label for="category_id" class="form-label small mb-1">Kategori</label>
                            <select id="category_id" name="category_id" class="form-select form-select-sm">
                                <option value="">Semua Kategori</option>
                                @foreach ($categories as $category)
                                    <option value="{{ $category->id }}" @selected($categoryId == $category->id)>
                                        {{ $category->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label for="stock_status" class="form-label small mb-1">Status Stok</label>
                            <select id="stock_status" name="stock_status" class="form-select form-select-sm">
                                <option value="">Semua Stok</option>
                                <option value="available" @selected($stockStatus === 'available')>Aman (&gt; 10)</option>
                                <option value="low" @selected($stockStatus === 'low')>Menipis (1 - 10)</option>
                                <option value="out" @selected($stockStatus === 'out')>Habis (0)</option>
                            </select>
                        </div>
                        <div class="col-md-4 d-flex gap-2">
                            <button type="submit" class="btn btn-primary btn-sm">Filter</button>
                            <a href="{{ route('reports.products') }}" class="btn btn-outline-secondary btn-sm">Reset</a>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Summary -->
            <div class="row g-3 mb-3">
                <div class="col-6 col-lg-3">
                    <div class="card border-0 shadow-sm">
                        <div class="card-body">
                            <div class="small text-body-secondary">Jumlah Produk</div>
                            <div class="fs-4 fw-bold">{{ number_format($summary['total_products']) }}</div>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-lg-3">
                    <div class="card border-0 shadow-sm">
                        <div class="card-body">
                            <div class="small text-body-secondary">Total Stok Tersedia</div>
                            <div class="fs-4 fw-bold">{{ number_format($summary['total_stock']) }}</div>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-lg-3">
                    <div class="card border-0 shadow-sm">
                        <div class="card-body">
                            <div class="small text-body-secondary">Nilai Inventori</div>
                            <div class="fs-4 fw-bold text-primary">Rp {{ number_format($summary['inventory_value'], 0, ',', '.') }}</div>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-lg-3">
                    <div class="card border-0 shadow-sm">
                        <div class="card-body">
                            <div class="small text-body-secondary">Total Terjual / Omzet</div>
                            <div class="fs-5 fw-bold text-success">{{ number_format($summary['total_sold_qty']) }} pcs</div>
                            <div class="small text-body-secondary">Rp {{ number_format($summary['total_revenue'], 0, ',', '.') }}</div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h3 class="card-title mb-0">Rincian Produk &amp; Penjualan</h3>
                    <div class="d-flex gap-2">
                        <button id="export-csv" type="button" class="btn btn-sm btn-outline-secondary">
                            <i class="bi bi-filetype-csv me-1"></i> CSV
                        </button>
                        <button id="export-json" type="button" class="btn btn-sm btn-outline-secondary">
                            <i class="bi bi-filetype-json me-1"></i> JSON
                        </button>
                        <button id="print-table" type="button" class="btn btn-sm btn-outline-secondary">
                            <i class="bi bi-printer me-1"></i> Print
                        </button>
                    </div>
                </div>
                <div class="card-body">
                    <div id="report-products-table"></div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('script')
    <script src="https://cdn.jsdelivr.net/npm/tabulator-tables@6.6.1/dist/js/tabulator.min.js"
        crossorigin="anonymous"></script>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const data = @json($tableData);
            const formatRupiah = (val) => 'Rp ' + (Number(val) || 0).toLocaleString('id-ID');

            const table = new Tabulator("#report-products-table", {
                data: data,
                layout: "fitColumns",
                pagination: true,
                paginationSize: 15,
                paginationSizeSelector: [15, 30, 50, 100],
                placeholder: "Tidak ada data produk.",
                columns: [
                    { title: "No.", field: "number", width: 65 },
                    { title: "Nama Produk", field: "name" },
                    { title: "Kategori", field: "category_name", width: 150 },
                    { title: "Harga", field: "price", width: 130, hozAlign: "right", formatter: (c) => formatRupiah(c.getValue()) },
                    { title: "Stok", field: "stock", width: 90, hozAlign: "center" },
                    { title: "Nilai Stok", field: "inventory_value", width: 145, hozAlign: "right", formatter: (c) => formatRupiah(c.getValue()) },
                    { title: "Terjual", field: "sold_qty", width: 95, hozAlign: "center" },
                    { title: "Omzet", field: "revenue", width: 145, hozAlign: "right", formatter: (c) => formatRupiah(c.getValue()) }
                ]
            });

            document.getElementById('export-csv').addEventListener('click', () => table.download('csv', 'laporan-produk.csv'));
            document.getElementById('export-json').addEventListener('click', () => table.download('json', 'laporan-produk.json'));
            document.getElementById('print-table').addEventListener('click', () => table.print(false, true));
        });
    </script>
@endpush
