@extends('templates.layoutApp')

@section('content')
    <div class="app-content-header">
        <div class="container-fluid">
            <div class="row">
                <div class="col-sm-6">
                    <h1 class="mb-0 fs-3">Tambah Member</h1>
                </div>
                <div class="col-sm-6">
                    <nav aria-label="breadcrumb">
                        <ol class="breadcrumb float-sm-end">
                            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                            <li class="breadcrumb-item"><a href="{{ route('members.index') }}">Members</a></li>
                            <li class="breadcrumb-item active" aria-current="page">Tambah</li>
                        </ol>
                    </nav>
                </div>
            </div>
        </div>
    </div>

    <div class="app-content">
        <div class="container-fluid">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Form Tambah Member</h3>
                </div>

                <form action="{{ route('members.store') }}" method="POST">
                    @csrf
                    <div class="card-body">
                        @if ($errors->any())
                            <div class="alert alert-danger" role="alert">
                                <ul class="mb-0">
                                    @foreach ($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        <div class="row g-3">
                            <div class="col-md-4">
                                <label for="member_code" class="form-label">Kode Member</label>
                                <input id="member_code" name="member_code" type="text" class="form-control"
                                    value="{{ old('member_code', $nextCode) }}" placeholder="Contoh: MBR-0001">
                                <div class="form-text">Biarkan kosong untuk generate otomatis.</div>
                            </div>

                            <div class="col-md-8">
                                <label for="name" class="form-label">Nama Member <span class="text-danger">*</span></label>
                                <input id="name" name="name" type="text" class="form-control"
                                    value="{{ old('name') }}" required>
                            </div>

                            <div class="col-md-6">
                                <label for="email" class="form-label">Email</label>
                                <input id="email" name="email" type="email" class="form-control"
                                    value="{{ old('email') }}" placeholder="nama@email.com">
                            </div>

                            <div class="col-md-4">
                                <label for="phone" class="form-label">No. Telepon</label>
                                <input id="phone" name="phone" type="text" class="form-control"
                                    value="{{ old('phone') }}" placeholder="08xxxxxxxxxx">
                            </div>

                            <div class="col-md-2">
                                <label for="points" class="form-label">Poin Awal</label>
                                <input id="points" name="points" type="number" min="0" step="1" class="form-control"
                                    value="{{ old('points', 0) }}">
                            </div>

                            <div class="col-12">
                                <label for="address" class="form-label">Alamat</label>
                                <textarea id="address" name="address" class="form-control" rows="3">{{ old('address') }}</textarea>
                            </div>
                        </div>
                    </div>

                    <div class="card-footer d-flex gap-2">
                        <button type="submit" class="btn btn-primary">Simpan</button>
                        <a href="{{ route('members.index') }}" class="btn btn-secondary">Batal</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
