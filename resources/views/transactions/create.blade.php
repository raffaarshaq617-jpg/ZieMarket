@extends('templates.layoutApp')

@section('content')
    <div class="app-content-header">
        <div class="container-fluid">
            <div class="row">
                <div class="col-sm-6">
                    <h1 class="mb-0 fs-3">Order / Kasir (POS)</h1>
                </div>
                <div class="col-sm-6">
                    <nav aria-label="breadcrumb">
                        <ol class="breadcrumb float-sm-end">
                            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                            <li class="breadcrumb-item"><a href="{{ route('transactions.index') }}">Transactions</a></li>
                            <li class="breadcrumb-item active" aria-current="page">Order</li>
                        </ol>
                    </nav>
                </div>
            </div>
        </div>
    </div>

    <div class="app-content">
        <div class="container-fluid">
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
                <!-- Katalog Produk -->
                <div class="col-12 col-lg-7">
                    <div class="card h-100">
                        <div class="card-header d-flex justify-content-between align-items-center gap-2">
                            <h3 class="card-title mb-0">Pilih Produk</h3>
                            <input
                                type="text"
                                id="product-search"
                                class="form-control form-control-sm"
                                style="max-width: 240px;"
                                placeholder="Cari nama produk..."
                            >
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive" style="max-height: 540px; overflow-y: auto;">
                                <table class="table table-hover align-middle mb-0" id="catalog-table">
                                    <thead class="table-light sticky-top">
                                        <tr>
                                            <th>Produk</th>
                                            <th>Kategori</th>
                                            <th class="text-end">Harga</th>
                                            <th class="text-center">Stok</th>
                                            <th class="text-end">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse ($products as $product)
                                            <tr class="product-row"
                                                data-name="{{ strtolower($product->name) }}"
                                                data-category="{{ strtolower($product->category?->name ?? '') }}">
                                                <td class="fw-medium">{{ $product->name }}</td>
                                                <td><span class="text-body-secondary small">{{ $product->category?->name ?? '-' }}</span></td>
                                                <td class="text-end">Rp {{ number_format($product->price, 0, ',', '.') }}</td>
                                                <td class="text-center">
                                                    <span class="badge {{ $product->stock <= 0 ? 'text-bg-danger' : ($product->stock <= 10 ? 'text-bg-warning' : 'text-bg-success') }}">
                                                        {{ $product->stock }}
                                                    </span>
                                                </td>
                                                <td class="text-end">
                                                    <button
                                                        type="button"
                                                        class="btn btn-sm btn-outline-primary add-to-cart"
                                                        data-id="{{ $product->id }}"
                                                        data-name="{{ $product->name }}"
                                                        data-price="{{ (int) $product->price }}"
                                                        data-stock="{{ (int) $product->stock }}"
                                                        @disabled($product->stock <= 0)
                                                    >
                                                        <i class="bi bi-plus-lg"></i> Tambah
                                                    </button>
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="5" class="text-center text-body-secondary py-4">
                                                    Belum ada produk. <a href="{{ route('products.create') }}">Tambah produk terlebih dahulu</a>.
                                                </td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Keranjang & Pembayaran -->
                <div class="col-12 col-lg-5">
                    <div class="card">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h3 class="card-title mb-0">Keranjang Belanja</h3>
                            <button type="button" id="clear-cart" class="btn btn-sm btn-outline-danger">Kosongkan</button>
                        </div>

                        <form action="{{ route('transactions.store') }}" method="POST" id="pos-form">
                            @csrf
                            <div class="card-body">
                                <div class="table-responsive mb-3">
                                    <table class="table table-sm align-middle mb-0">
                                        <thead>
                                            <tr>
                                                <th>Item</th>
                                                <th style="width: 110px;" class="text-center">Qty</th>
                                                <th class="text-end">Subtotal</th>
                                                <th style="width: 36px;"></th>
                                            </tr>
                                        </thead>
                                        <tbody id="cart-body">
                                            <tr id="cart-empty-row">
                                                <td colspan="4" class="text-center text-body-secondary py-3">
                                                    Keranjang masih kosong. Klik "Tambah" pada produk di samping.
                                                </td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>

                                <div id="cart-hidden-inputs"></div>

                                <div class="border-top pt-3 mb-3">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <span class="fw-semibold">Total Belanja</span>
                                        <span class="fs-4 fw-bold text-primary" id="grand-total-display">Rp 0</span>
                                    </div>
                                </div>

                                <div class="row g-2 mb-2">
                                    <div class="col-6">
                                        <label for="member_id" class="form-label small mb-1">Member (opsional)</label>
                                        <select id="member_id" name="member_id" class="form-select form-select-sm">
                                            <option value="">-- Pelanggan Umum --</option>
                                            @foreach ($members as $member)
                                                <option value="{{ $member->id }}" @selected(old('member_id') == $member->id)>
                                                    {{ $member->name }} ({{ $member->member_code }})
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>

                                    <div class="col-6">
                                        <label for="user_id" class="form-label small mb-1">Kasir</label>
                                        <select id="user_id" name="user_id" class="form-select form-select-sm">
                                            <option value="">-- Pilih Kasir --</option>
                                            @foreach ($users as $user)
                                                <option value="{{ $user->id }}" @selected(old('user_id', $users->first()?->id) == $user->id)>
                                                    {{ $user->name }} ({{ $user->role }})
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>

                                <div class="row g-2 mb-2">
                                    <div class="col-5">
                                        <label for="payment_method" class="form-label small mb-1">Metode Bayar</label>
                                        <select id="payment_method" name="payment_method" class="form-select form-select-sm" required>
                                            <option value="cash" @selected(old('payment_method', 'cash') === 'cash')>Cash</option>
                                            <option value="qris" @selected(old('payment_method') === 'qris')>QRIS</option>
                                            <option value="transfer" @selected(old('payment_method') === 'transfer')>Transfer</option>
                                            <option value="debit" @selected(old('payment_method') === 'debit')>Debit</option>
                                        </select>
                                    </div>

                                    <div class="col-7">
                                        <label for="paid_amount" class="form-label small mb-1">Nominal Bayar (Rp)</label>
                                        <div class="input-group input-group-sm">
                                            <input
                                                id="paid_amount"
                                                name="paid_amount"
                                                type="number"
                                                min="0"
                                                step="1"
                                                class="form-control"
                                                value="{{ old('paid_amount', 0) }}"
                                                required
                                            >
                                            <button type="button" id="exact-cash-btn" class="btn btn-outline-secondary">Uang Pas</button>
                                        </div>
                                    </div>
                                </div>

                                <div class="d-flex justify-content-between align-items-center bg-body-tertiary rounded p-2 mb-2">
                                    <span class="small fw-medium">Kembalian</span>
                                    <span class="fw-bold text-success" id="change-display">Rp 0</span>
                                </div>

                                <div class="mb-2">
                                    <label for="notes" class="form-label small mb-1">Catatan (opsional)</label>
                                    <textarea id="notes" name="notes" rows="2" class="form-control form-control-sm" placeholder="Catatan tambahan...">{{ old('notes') }}</textarea>
                                </div>
                            </div>

                            <div class="card-footer d-grid gap-2">
                                <button type="submit" id="submit-order-btn" class="btn btn-primary">
                                    <i class="bi bi-check-circle me-1"></i> Proses &amp; Simpan Transaksi
                                </button>
                                <a href="{{ route('transactions.index') }}" class="btn btn-outline-secondary btn-sm">Lihat Riwayat Transaksi</a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('script')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const cart = new Map();
            const cartBody = document.getElementById('cart-body');
            const hiddenInputs = document.getElementById('cart-hidden-inputs');
            const grandTotalDisplay = document.getElementById('grand-total-display');
            const changeDisplay = document.getElementById('change-display');
            const paidInput = document.getElementById('paid_amount');

            const formatRupiah = (val) => 'Rp ' + (Number(val) || 0).toLocaleString('id-ID');

            const calculateTotal = () => {
                let total = 0;
                cart.forEach((item) => {
                    total += item.price * item.qty;
                });
                return total;
            };

            const updateChange = () => {
                const total = calculateTotal();
                const paid = Number(paidInput.value) || 0;
                const change = paid - total;
                if (change < 0) {
                    changeDisplay.className = 'fw-bold text-danger';
                    changeDisplay.textContent = 'Kurang ' + formatRupiah(Math.abs(change));
                } else {
                    changeDisplay.className = 'fw-bold text-success';
                    changeDisplay.textContent = formatRupiah(change);
                }
            };

            const renderCart = () => {
                cartBody.innerHTML = '';
                hiddenInputs.innerHTML = '';

                if (cart.size === 0) {
                    cartBody.innerHTML = `
                        <tr>
                            <td colspan="4" class="text-center text-body-secondary py-3">
                                Keranjang masih kosong. Klik "Tambah" pada produk di samping.
                            </td>
                        </tr>
                    `;
                } else {
                    let index = 0;
                    cart.forEach((item) => {
                        const subtotal = item.price * item.qty;
                        const tr = document.createElement('tr');
                        tr.innerHTML = `
                            <td>
                                <div class="fw-medium small">${item.name}</div>
                                <div class="text-body-secondary" style="font-size: 0.78rem;">${formatRupiah(item.price)}</div>
                            </td>
                            <td class="text-center">
                                <div class="input-group input-group-sm justify-content-center">
                                    <button type="button" class="btn btn-outline-secondary btn-qty-dec" data-id="${item.id}">-</button>
                                    <input type="number" class="form-control text-center px-1 cart-qty-input"
                                        data-id="${item.id}" value="${item.qty}" min="1" max="${item.stock}" style="max-width: 48px;">
                                    <button type="button" class="btn btn-outline-secondary btn-qty-inc" data-id="${item.id}">+</button>
                                </div>
                            </td>
                            <td class="text-end small fw-semibold">${formatRupiah(subtotal)}</td>
                            <td class="text-end">
                                <button type="button" class="btn btn-sm btn-link text-danger p-0 btn-remove-item" data-id="${item.id}" aria-label="Hapus">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </td>
                        `;
                        cartBody.appendChild(tr);

                        hiddenInputs.insertAdjacentHTML('beforeend', `
                            <input type="hidden" name="items[${index}][product_id]" value="${item.id}">
                            <input type="hidden" name="items[${index}][quantity]" value="${item.qty}">
                        `);
                        index++;
                    });
                }

                grandTotalDisplay.textContent = formatRupiah(calculateTotal());
                updateChange();
            };

            document.querySelectorAll('.add-to-cart').forEach((btn) => {
                btn.addEventListener('click', () => {
                    const id = String(btn.dataset.id);
                    const name = btn.dataset.name;
                    const price = Number(btn.dataset.price);
                    const stock = Number(btn.dataset.stock);

                    if (cart.has(id)) {
                        const existing = cart.get(id);
                        if (existing.qty < stock) {
                            existing.qty += 1;
                        } else {
                            alert(`Stok maksimal untuk ${name} adalah ${stock}.`);
                        }
                    } else if (stock > 0) {
                        cart.set(id, { id, name, price, stock, qty: 1 });
                    }

                    renderCart();
                });
            });

            cartBody.addEventListener('click', (e) => {
                const decBtn = e.target.closest('.btn-qty-dec');
                const incBtn = e.target.closest('.btn-qty-inc');
                const remBtn = e.target.closest('.btn-remove-item');

                if (decBtn) {
                    const item = cart.get(decBtn.dataset.id);
                    if (item) {
                        if (item.qty > 1) item.qty -= 1;
                        else cart.delete(decBtn.dataset.id);
                        renderCart();
                    }
                } else if (incBtn) {
                    const item = cart.get(incBtn.dataset.id);
                    if (item && item.qty < item.stock) {
                        item.qty += 1;
                        renderCart();
                    }
                } else if (remBtn) {
                    cart.delete(remBtn.dataset.id);
                    renderCart();
                }
            });

            cartBody.addEventListener('change', (e) => {
                const qtyInput = e.target.closest('.cart-qty-input');
                if (!qtyInput) return;
                const item = cart.get(qtyInput.dataset.id);
                if (!item) return;
                let qty = parseInt(qtyInput.value, 10) || 1;
                if (qty < 1) qty = 1;
                if (qty > item.stock) qty = item.stock;
                item.qty = qty;
                renderCart();
            });

            document.getElementById('clear-cart').addEventListener('click', () => {
                cart.clear();
                renderCart();
            });

            document.getElementById('exact-cash-btn').addEventListener('click', () => {
                paidInput.value = calculateTotal();
                updateChange();
            });

            paidInput.addEventListener('input', updateChange);

            document.getElementById('product-search').addEventListener('input', (e) => {
                const q = e.target.value.trim().toLowerCase();
                document.querySelectorAll('#catalog-table .product-row').forEach((row) => {
                    const matches = row.dataset.name.includes(q) || row.dataset.category.includes(q);
                    row.style.display = matches ? '' : 'none';
                });
            });

            document.getElementById('pos-form').addEventListener('submit', (e) => {
                if (cart.size === 0) {
                    e.preventDefault();
                    alert('Tambahkan minimal satu produk ke keranjang terlebih dahulu.');
                }
            });
        });
    </script>
@endpush
