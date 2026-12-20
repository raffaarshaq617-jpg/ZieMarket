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
                    <h1 class="mb-0 fs-3">Riwayat Transaksi</h1>
                </div>
                <div class="col-sm-6">
                    <nav aria-label="breadcrumb">
                        <ol class="breadcrumb float-sm-end">
                            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                            <li class="breadcrumb-item">Transactions</li>
                            <li class="breadcrumb-item active" aria-current="page">History</li>
                        </ol>
                    </nav>
                </div>
            </div>
        </div>
    </div>

    <div class="app-content">
        <div class="container-fluid">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h3 class="card-title mb-0">Daftar Transaksi</h3>
                    <a href="{{ route('transactions.create') }}" class="btn btn-primary btn-sm">
                        <i class="bi bi-cart-plus me-1"></i> Buat Order Baru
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
                                <i class="bi bi-filetype-csv me-1"></i> Export CSV
                            </button>
                            <button id="export-json" type="button" class="btn btn-sm btn-outline-secondary">
                                <i class="bi bi-filetype-json me-1"></i> Export JSON
                            </button>
                            <button id="print-table" type="button" class="btn btn-sm btn-outline-secondary">
                                <i class="bi bi-printer me-1"></i> Print
                            </button>
                        </div>
                        <div style="min-width: 240px;">
                            <input
                                type="text"
                                id="table-filter"
                                class="form-control form-control-sm"
                                placeholder="Cari invoice, member, atau kasir..."
                            >
                        </div>
                    </div>

                    <div id="transaction-table" aria-label="Transactions"></div>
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
            const transactionsUrl = @json(url('/transactions'));
            const csrfToken = @json(csrf_token());

            const formatRupiah = (value) => 'Rp ' + (Number(value) || 0).toLocaleString('id-ID');

            const table = new Tabulator("#transaction-table", {
                ajaxURL: "{{ route('transactions.api') }}",
                layout: "fitColumns",
                pagination: true,
                paginationMode: "local",
                paginationSize: 10,
                paginationSizeSelector: [10, 25, 50, 100],
                movableColumns: true,
                placeholder: "Belum ada data transaksi.",
                columns: [
                    { title: "No.", field: "number", width: 65 },
                    { title: "Invoice", field: "invoice_number", width: 170 },
                    { title: "Tanggal", field: "transaction_date", width: 145 },
                    { title: "Member", field: "member_name" },
                    { title: "Kasir", field: "cashier_name", width: 130 },
                    { title: "Item", field: "items_count", width: 75, hozAlign: "center" },
                    { title: "Metode", field: "payment_method", width: 95, hozAlign: "center" },
                    {
                        title: "Total",
                        field: "total_amount",
                        width: 135,
                        hozAlign: "right",
                        formatter: (cell) => formatRupiah(cell.getValue())
                    },
                    {
                        title: "Status",
                        field: "status",
                        width: 110,
                        hozAlign: "center",
                        formatter: (cell) => {
                            const status = cell.getValue();
                            const map = {
                                completed: 'text-bg-success',
                                pending: 'text-bg-warning',
                                cancelled: 'text-bg-danger',
                            };
                            return `<span class="badge ${map[status] || 'text-bg-secondary'} text-capitalize">${status}</span>`;
                        }
                    },
                    {
                        title: "Aksi",
                        field: "id",
                        width: 150,
                        headerSort: false,
                        formatter: (cell) => {
                            const id = encodeURIComponent(cell.getValue());
                            const trxUrl = `${transactionsUrl}/${id}`;

                            return `
                                <div class="d-flex gap-1">
                                    <a href="${trxUrl}" class="btn btn-info btn-sm text-white">Detail</a>
                                    <form action="${trxUrl}" method="POST" onsubmit="return confirm('Hapus transaksi ini? Stok akan dikembalikan jika status completed.')">
                                        <input type="hidden" name="_token" value="${csrfToken}">
                                        <input type="hidden" name="_method" value="DELETE">
                                        <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
                                    </form>
                                </div>
                            `;
                        }
                    }
                ]
            });

            document.getElementById('table-filter').addEventListener('input', (e) => {
                const value = e.target.value.trim().toLowerCase();
                if (value) {
                    table.setFilter((data) => {
                        return (data.invoice_number || '').toLowerCase().includes(value) ||
                            (data.member_name || '').toLowerCase().includes(value) ||
                            (data.cashier_name || '').toLowerCase().includes(value) ||
                            (data.status || '').toLowerCase().includes(value);
                    });
                } else {
                    table.clearFilter();
                }
            });

            document.getElementById('export-csv').addEventListener('click', () => table.download('csv', 'transactions.csv'));
            document.getElementById('export-json').addEventListener('click', () => table.download('json', 'transactions.json'));
            document.getElementById('print-table').addEventListener('click', () => table.print(false, true));
        });
    </script>
@endpush
