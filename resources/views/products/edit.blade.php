@extends('templates.layoutApp')

@section('content')
    <div class="app-content-header">
        <div class="container-fluid">
            <div class="row">
                <div class="col-sm-6">
                    <h1 class="mb-0 fs-3">Edit Produk</h1>
                </div>
                <div class="col-sm-6">
                    <nav aria-label="breadcrumb">
                        <ol class="breadcrumb float-sm-end">
                            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                            <li class="breadcrumb-item"><a href="{{ route('products.index') }}">Products</a></li>
                            <li class="breadcrumb-item active" aria-current="page">Edit</li>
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
                    <h3 class="card-title">Perbarui data produk</h3>
                </div>

                <form action="{{ route('products.update', $product) }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    @method('PUT')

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
                            <div class="col-md-6">
                                <label for="name" class="form-label">Nama produk <span class="text-danger">*</span></label>
                                <input id="name" name="name" type="text" class="form-control" value="{{ old('name', $product->name) }}" required>
                            </div>

                            <div class="col-md-6">
                                <label for="category_id" class="form-label">Kategori</label>
                                <select id="category_id" name="category_id" class="form-select">
                                    <option value="">-- Pilih Kategori (Opsional) --</option>
                                    @foreach ($categories as $category)
                                        <option value="{{ $category->id }}" @selected(old('category_id', $product->category_id) == $category->id)>
                                            {{ $category->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-md-6">
                                <label for="price" class="form-label">Harga <span class="text-danger">*</span></label>
                                <input id="price" name="price" type="number" min="0" step="any" class="form-control" value="{{ old('price', $product->price) }}" required>
                            </div>

                            <div class="col-md-6">
                                <label for="stock" class="form-label">Stok <span class="text-danger">*</span></label>
                                <input id="stock" name="stock" type="number" min="0" step="1" class="form-control" value="{{ old('stock', $product->stock) }}" required>
                            </div>

                            <div class="col-12">
                                <label for="description" class="form-label">Deskripsi <span class="text-danger">*</span></label>
                                <textarea id="description" name="description" class="form-control" rows="4" required>{{ old('description', $product->description) }}</textarea>
                            </div>

                            <div class="col-12">
                                <label for="image" class="form-label">Ganti gambar (opsional)</label>
                                <input id="image" name="image" type="file" accept="image/jpeg,image/png,image/gif,image/webp" class="form-control">
                                @if ($product->image)
                                    @php
                                        $imgSrc = str_starts_with($product->image, 'http')
                                            ? $product->image
                                            : (str_starts_with($product->image, 'assets/') ? asset($product->image) : asset('storage/' . $product->image));
                                    @endphp
                                    <div class="mt-2">
                                        <img src="{{ $imgSrc }}"
                                            onerror="this.onerror=null;this.src='{{ asset('assets/assets/img/default-150x150.png') }}';"
                                            alt="{{ $product->name }}"
                                            class="rounded border"
                                            style="width: 80px; height: 80px; object-fit: cover;">
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>

                    <div class="card-footer d-flex gap-2">
                        <button type="submit" class="btn btn-primary">Simpan perubahan</button>
                        <a href="{{ route('products.index') }}" class="btn btn-secondary">Batal</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
