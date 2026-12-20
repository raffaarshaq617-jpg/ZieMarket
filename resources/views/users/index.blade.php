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
                    <h1 class="mb-0 fs-3">Users</h1>
                </div>
                <div class="col-sm-6">
                    <nav aria-label="breadcrumb">
                        <ol class="breadcrumb float-sm-end">
                            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                            <li class="breadcrumb-item">Master Data</li>
                            <li class="breadcrumb-item active" aria-current="page">Users</li>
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
                    <h3 class="card-title mb-0">Daftar User</h3>
                    <a href="{{ route('users.create') }}" class="btn btn-primary btn-sm">
                        <i class="bi bi-plus-lg me-1"></i> Tambah User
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
                                placeholder="Cari nama, email, atau role..."
                            >
                        </div>
                    </div>

                    <div id="user-table" aria-label="Users"></div>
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
            const usersUrl = @json(url('/users'));
            const csrfToken = @json(csrf_token());

            const table = new Tabulator("#user-table", {
                ajaxURL: "{{ route('users.api') }}",
                layout: "fitColumns",
                pagination: true,
                paginationMode: "local",
                paginationSize: 10,
                paginationSizeSelector: [10, 25, 50, 100],
                movableColumns: true,
                placeholder: "Belum ada data user.",
                columns: [
                    { title: "No.", field: "number", width: 70, headerSort: true },
                    { title: "Nama", field: "name" },
                    { title: "Email", field: "email" },
                    {
                        title: "Role",
                        field: "role",
                        width: 120,
                        formatter: function(cell) {
                            const role = (cell.getValue() || 'kasir').toLowerCase();
                            const badgeMap = {
                                admin: 'text-bg-primary',
                                kasir: 'text-bg-success',
                                staff: 'text-bg-secondary',
                            };
                            const cls = badgeMap[role] || 'text-bg-secondary';
                            return `<span class="badge ${cls} text-uppercase">${role}</span>`;
                        }
                    },
                    { title: "Dibuat", field: "created_at_formatted", width: 160 },
                    {
                        title: "Aksi",
                        field: "id",
                        width: 150,
                        headerSort: false,
                        formatter: function(cell) {
                            const id = encodeURIComponent(cell.getValue());
                            const userUrl = `${usersUrl}/${id}`;

                            return `
                                <div class="d-flex gap-1">
                                    <a href="${userUrl}/edit" class="btn btn-success btn-sm">Edit</a>
                                    <form action="${userUrl}" method="POST" onsubmit="return confirm('Hapus user ini?')">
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
                        return (data.name || '').toLowerCase().includes(value) ||
                            (data.email || '').toLowerCase().includes(value) ||
                            (data.role || '').toLowerCase().includes(value);
                    });
                } else {
                    table.clearFilter();
                }
            });

            document.getElementById('export-csv').addEventListener('click', () => table.download('csv', 'users.csv'));
            document.getElementById('export-json').addEventListener('click', () => table.download('json', 'users.json'));
            document.getElementById('print-table').addEventListener('click', () => table.print(false, true));
        });
    </script>
@endpush
