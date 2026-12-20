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
                    <h1 class="mb-0 fs-3">Products</h1>
                </div>
                <div class="col-sm-6">
                    <nav aria-label="breadcrumb">
                        <ol class="breadcrumb float-sm-end">
                            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                            <li class="breadcrumb-item">Master Data</li>
                            <li class="breadcrumb-item active" aria-current="page">Products</li>
                        </ol>
                    </nav>
                </div>
            </div>
        </div>
    </div>

    <div class="app-content">
        <div class="container-fluid">
            <div class="row">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h3 class="card-title mb-0">Daftar Produk</h3>
                            <a href="{{ route('products.create') }}" class="btn btn-primary btn-sm">
                                <i class="bi bi-plus-lg me-1"></i> Tambah Produk
                            </a>
                        </div>

                        <div class="card-body">
                            @if (session('success'))
                                <div class="alert alert-success alert-dismissible fade show" role="status">
                                    {{ session('success') }}
                                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                                </div>
                            @endif

                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                                <div class="d-flex flex-wrap gap-2">
                                    <button id="export-csv" type="button" class="btn btn-sm btn-outline-secondary">
                                        <i class="bi bi-filetype-csv me-1" aria-hidden="true"></i>
                                        Export CSV
                                    </button>
                                    <button id="export-json" type="button" class="btn btn-sm btn-outline-secondary">
                                        <i class="bi bi-filetype-json me-1" aria-hidden="true"></i>
                                        Export JSON
                                    </button>
                                    <button id="print-table" type="button" class="btn btn-sm btn-outline-secondary">
                                        <i class="bi bi-printer me-1" aria-hidden="true"></i>
                                        Print
                                    </button>
                                </div>
                                <div style="min-width: 240px;">
                                    <input
                                        type="text"
                                        id="table-filter"
                                        value="{{ request('q') }}"
                                        class="form-control form-control-sm"
                                        placeholder="Cari nama produk atau kategori..."
                                    >
                                </div>
                            </div>

                            <div id="product-table" aria-label="Products"></div>
                        </div>

                        <div class="card-footer bg-body text-body-secondary small">
                            Powered by
                            <a href="https://tabulator.info/" target="_blank" rel="noopener">Tabulator</a>
                            &mdash; vanilla JS, no jQuery required.
                        </div>
                    </div>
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
            const productsUrl = @json(url('/products'));
            const storageBase = @json(asset('storage'));
            const assetBase = @json(asset(''));
            const fallbackImage = @json(asset('assets/assets/img/default-150x150.png'));
            const csrfToken = @json(csrf_token());
            const initialQuery = @json(request('q', ''));

            const formatRupiah = (value) => {
                const num = Number(value) || 0;
                return 'Rp ' + num.toLocaleString('id-ID');
            };

            const resolveImageUrl = (path) => {
                if (!path) return fallbackImage;
                if (path.startsWith('http://') || path.startsWith('https://')) return path;
                if (path.startsWith('assets/')) return assetBase + path;
                return `${storageBase}/${path}`;
            };

            const table = new Tabulator("#product-table", {
                ajaxURL: "{{ route('products.api') }}",
                layout: "fitColumns",
                pagination: true,
                paginationMode: "local",
                paginationSize: 10,
                paginationSizeSelector: [10, 25, 50, 100],
                movableColumns: true,
                placeholder: "Belum ada data produk.",
                columns: [
                    {
                        title: "No.",
                        field: "number",
                        width: 70,
                        headerSort: true
                    },
                    {
                        title: "Gambar",
                        field: "image",
                        width: 85,
                        headerSort: false,
                        hozAlign: "center",
                        formatter: function(cell) {
                            const src = resolveImageUrl(cell.getValue());
                            return `<img src="${src}" onerror="this.onerror=null;this.src='${fallbackImage}';" alt="Produk" class="rounded border" style="width:42px;height:42px;object-fit:cover;">`;
                        }
                    },
                    {
                        title: "Product Name",
                        field: "name"
                    },
                    {
                        title: "Kategori",
                        field: "category_name",
                        width: 150
                    },
                    {
                        title: "Price",
                        field: "price",
                        width: 140,
                        hozAlign: "right",
                        formatter: (cell) => formatRupiah(cell.getValue())
                    },
                    {
                        title: "Stock",
                        field: "stock",
                        width: 100,
                        hozAlign: "center",
                        formatter: function(cell) {
                            const val = Number(cell.getValue()) || 0;
                            const cls = val <= 0 ? 'text-bg-danger' : (val <= 10 ? 'text-bg-warning' : 'text-bg-success');
                            return `<span class="badge ${cls}">${val}</span>`;
                        }
                    },
                    {
                        title: "Aksi",
                        field: "id",
                        width: 150,
                        formatter: function(cell) {
                            const id = encodeURIComponent(cell.getValue());
                            const productUrl = `${productsUrl}/${id}`;

                            return `
                                <div class="d-flex gap-1">
                                    <a href="${productUrl}/edit" class="btn btn-success btn-sm">Edit</a>
                                    <form action="${productUrl}" method="POST" onsubmit="return confirm('Hapus produk ini?')">
                                        <input type="hidden" name="_token" value="${csrfToken}">
                                        <input type="hidden" name="_method" value="DELETE">
                                        <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
                                    </form>
                                </div>
                            `;
                        },
                        headerSort: false
                    }
                ]
            });

            const applyFilter = (raw) => {
                const value = (raw || '').trim().toLowerCase();
                if (value) {
                    table.setFilter((data) => {
                        return (data.name || '').toLowerCase().includes(value) ||
                            (data.category_name || '').toLowerCase().includes(value);
                    });
                } else {
                    table.clearFilter();
                }
            };

            table.on('dataLoaded', () => {
                if (initialQuery) {
                    applyFilter(initialQuery);
                }
            });

            document.getElementById('table-filter').addEventListener('input', (e) => {
                applyFilter(e.target.value);
            });

            document.getElementById('export-csv').addEventListener('click', () => table.download('csv', 'products.csv'));
            document.getElementById('export-json').addEventListener('click', () => table.download('json', 'products.json'));
            document.getElementById('print-table').addEventListener('click', () => table.print(false, true));
        });
    </script>
@endpush
