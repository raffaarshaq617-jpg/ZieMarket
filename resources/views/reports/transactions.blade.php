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
                    <h1 class="mb-0 fs-3">Laporan Transaksi</h1>
                </div>
                <div class="col-sm-6">
                    <nav aria-label="breadcrumb">
                        <ol class="breadcrumb float-sm-end">
                            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                            <li class="breadcrumb-item">Reports</li>
                            <li class="breadcrumb-item active" aria-current="page">Transactions</li>
                        </ol>
                    </nav>
                </div>
            </div>
        </div>
    </div>

    <div class="app-content">
        <div class="container-fluid">
            <!-- Filter Form -->
            <div class="card mb-3">
                <div class="card-body">
                    <form method="GET" action="{{ route('reports.transactions') }}" class="row g-2 align-items-end">
                        <div class="col-md-3">
                            <label for="start_date" class="form-label small mb-1">Dari Tanggal</label>
                            <input type="date" id="start_date" name="start_date" class="form-control form-control-sm" value="{{ $startDate }}">
                        </div>
                        <div class="col-md-3">
                            <label for="end_date" class="form-label small mb-1">Sampai Tanggal</label>
                            <input type="date" id="end_date" name="end_date" class="form-control form-control-sm" value="{{ $endDate }}">
                        </div>
                        <div class="col-md-2">
                            <label for="payment_method" class="form-label small mb-1">Metode</label>
                            <select id="payment_method" name="payment_method" class="form-select form-select-sm">
                                <option value="">Semua</option>
                                <option value="cash" @selected($paymentMethod === 'cash')>Cash</option>
                                <option value="qris" @selected($paymentMethod === 'qris')>QRIS</option>
                                <option value="transfer" @selected($paymentMethod === 'transfer')>Transfer</option>
                                <option value="debit" @selected($paymentMethod === 'debit')>Debit</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label for="status" class="form-label small mb-1">Status</label>
                            <select id="status" name="status" class="form-select form-select-sm">
                                <option value="">Semua</option>
                                <option value="completed" @selected($status === 'completed')>Completed</option>
                                <option value="pending" @selected($status === 'pending')>Pending</option>
                                <option value="cancelled" @selected($status === 'cancelled')>Cancelled</option>
                            </select>
                        </div>
                        <div class="col-md-2 d-flex gap-1">
                            <button type="submit" class="btn btn-primary btn-sm flex-grow-1">Filter</button>
                            <a href="{{ route('reports.transactions') }}" class="btn btn-outline-secondary btn-sm">Reset</a>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Summary KPIs -->
            <div class="row g-3 mb-3">
                <div class="col-6 col-lg-3">
                    <div class="card border-0 shadow-sm">
                        <div class="card-body">
                            <div class="small text-body-secondary">Total Transaksi</div>
                            <div class="fs-4 fw-bold">{{ number_format($summary['total_transactions']) }}</div>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-lg-3">
                    <div class="card border-0 shadow-sm">
                        <div class="card-body">
                            <div class="small text-body-secondary">Total Pendapatan</div>
                            <div class="fs-4 fw-bold text-success">Rp {{ number_format($summary['total_revenue'], 0, ',', '.') }}</div>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-lg-3">
                    <div class="card border-0 shadow-sm">
                        <div class="card-body">
                            <div class="small text-body-secondary">Rata-rata Transaksi</div>
                            <div class="fs-4 fw-bold text-primary">Rp {{ number_format($summary['average_transaction'], 0, ',', '.') }}</div>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-lg-3">
                    <div class="card border-0 shadow-sm">
                        <div class="card-body">
                            <div class="small text-body-secondary">Total Item Terjual</div>
                            <div class="fs-4 fw-bold">{{ number_format($summary['total_items_sold']) }}</div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Table -->
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h3 class="card-title mb-0">Rincian Transaksi</h3>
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
                    <div id="report-transactions-table"></div>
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
            const trxBaseUrl = @json(url('/transactions'));
            const formatRupiah = (val) => 'Rp ' + (Number(val) || 0).toLocaleString('id-ID');

            const table = new Tabulator("#report-transactions-table", {
                data: data,
                layout: "fitColumns",
                pagination: true,
                paginationSize: 15,
                paginationSizeSelector: [15, 30, 50, 100],
                placeholder: "Tidak ada transaksi yang sesuai filter.",
                columns: [
                    { title: "No.", field: "number", width: 65 },
                    {
                        title: "Invoice",
                        field: "invoice_number",
                        width: 175,
                        formatter: (cell) => {
                            const row = cell.getRow().getData();
                            return `<a href="${trxBaseUrl}/${encodeURIComponent(row.id)}" class="text-decoration-none fw-semibold">${cell.getValue()}</a>`;
                        }
                    },
                    { title: "Tanggal", field: "transaction_date", width: 150 },
                    { title: "Member", field: "member_name" },
                    { title: "Kasir", field: "cashier_name", width: 130 },
                    { title: "Qty", field: "total_qty", width: 75, hozAlign: "center" },
                    { title: "Metode", field: "payment_method", width: 95, hozAlign: "center" },
                    {
                        title: "Status",
                        field: "status",
                        width: 110,
                        hozAlign: "center",
                        formatter: (cell) => {
                            const val = cell.getValue();
                            const cls = val === 'completed' ? 'text-bg-success' : (val === 'pending' ? 'text-bg-warning' : 'text-bg-danger');
                            return `<span class="badge ${cls} text-capitalize">${val}</span>`;
                        }
                    },
                    {
                        title: "Total",
                        field: "total_amount",
                        width: 140,
                        hozAlign: "right",
                        formatter: (cell) => formatRupiah(cell.getValue())
                    }
                ]
            });

            document.getElementById('export-csv').addEventListener('click', () => table.download('csv', 'laporan-transaksi.csv'));
            document.getElementById('export-json').addEventListener('click', () => table.download('json', 'laporan-transaksi.json'));
            document.getElementById('print-table').addEventListener('click', () => table.print(false, true));
        });
    </script>
@endpush
