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
                    <h1 class="mb-0 fs-3">Laporan Member</h1>
                </div>
                <div class="col-sm-6">
                    <nav aria-label="breadcrumb">
                        <ol class="breadcrumb float-sm-end">
                            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                            <li class="breadcrumb-item">Reports</li>
                            <li class="breadcrumb-item active" aria-current="page">Members</li>
                        </ol>
                    </nav>
                </div>
            </div>
        </div>
    </div>

    <div class="app-content">
        <div class="container-fluid">
            <div class="card mb-3">
                <div class="card-body">
                    <form method="GET" action="{{ route('reports.members') }}" class="row g-2 align-items-end">
                        <div class="col-md-4">
                            <label for="min_points" class="form-label small mb-1">Minimal Poin</label>
                            <input type="number" min="0" id="min_points" name="min_points" class="form-control form-control-sm"
                                value="{{ $minPoints }}" placeholder="Contoh: 10">
                        </div>
                        <div class="col-md-4 d-flex gap-2">
                            <button type="submit" class="btn btn-primary btn-sm">Filter</button>
                            <a href="{{ route('reports.members') }}" class="btn btn-outline-secondary btn-sm">Reset</a>
                        </div>
                    </form>
                </div>
            </div>

            <div class="row g-3 mb-3">
                <div class="col-6 col-lg-3">
                    <div class="card border-0 shadow-sm">
                        <div class="card-body">
                            <div class="small text-body-secondary">Total Member</div>
                            <div class="fs-4 fw-bold">{{ number_format($summary['total_members']) }}</div>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-lg-3">
                    <div class="card border-0 shadow-sm">
                        <div class="card-body">
                            <div class="small text-body-secondary">Total Poin</div>
                            <div class="fs-4 fw-bold text-primary">{{ number_format($summary['total_points']) }}</div>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-lg-3">
                    <div class="card border-0 shadow-sm">
                        <div class="card-body">
                            <div class="small text-body-secondary">Total Belanja Member</div>
                            <div class="fs-4 fw-bold text-success">Rp {{ number_format($summary['total_spent'], 0, ',', '.') }}</div>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-lg-3">
                    <div class="card border-0 shadow-sm">
                        <div class="card-body">
                            <div class="small text-body-secondary">Top Member</div>
                            <div class="fs-5 fw-bold text-truncate">{{ $summary['top_member_name'] }}</div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h3 class="card-title mb-0">Aktivitas &amp; Belanja Member</h3>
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
                    <div id="report-members-table"></div>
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

            const table = new Tabulator("#report-members-table", {
                data: data,
                layout: "fitColumns",
                pagination: true,
                paginationSize: 15,
                paginationSizeSelector: [15, 30, 50, 100],
                placeholder: "Tidak ada data member.",
                columns: [
                    { title: "No.", field: "number", width: 65 },
                    { title: "Kode", field: "member_code", width: 130 },
                    { title: "Nama Member", field: "name" },
                    { title: "Telepon", field: "phone", width: 145 },
                    { title: "Poin", field: "points", width: 95, hozAlign: "right" },
                    { title: "Transaksi", field: "transactions_count", width: 110, hozAlign: "center" },
                    {
                        title: "Total Belanja",
                        field: "total_spent",
                        width: 155,
                        hozAlign: "right",
                        formatter: (c) => formatRupiah(c.getValue())
                    }
                ]
            });

            document.getElementById('export-csv').addEventListener('click', () => table.download('csv', 'laporan-member.csv'));
            document.getElementById('export-json').addEventListener('click', () => table.download('json', 'laporan-member.json'));
            document.getElementById('print-table').addEventListener('click', () => table.print(false, true));
        });
    </script>
@endpush
