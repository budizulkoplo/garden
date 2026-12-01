@extends('layouts.app')

@section('title', $pageTitle)

@section('content')
    <div class="wrapper wrapper-content animated fadeInRight">
        <div class="row">
            <div class="col-lg-8">
                <div class="ibox">
                    <div class="ibox-title"><h5>Kasir <small>{{ $unit->name }}</small></h5></div>
                    <div class="ibox-content">
                        @if (session('success')) <div class="alert alert-success">{{ session('success') }}</div> @endif
                        @if ($errors->any()) <div class="alert alert-danger">{{ $errors->first() }}</div> @endif
                        @if ($products->isEmpty())
                            <div class="alert alert-info">Tambahkan produk sebelum membuat transaksi.</div>
                        @else
                            <form method="POST" action="{{ route('pos.store') }}" id="posForm">
                                @csrf
                                <div class="row">
                                    <div class="col-sm-8 form-group">
                                        <label for="posProduct">Pilih produk</label>
                                        <select id="posProduct" class="form-control">
                                            <option value="">Pilih produk...</option>
                                            @foreach ($products as $product)
                                                <option value="{{ $product->id }}" @disabled($product->track_stock && $product->stock <= 0)>
                                                    {{ $product->name }} — Rp {{ number_format((float) $product->selling_price, 0, ',', '.') }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-sm-2 form-group">
                                        <label for="posQuantity">Jumlah</label>
                                        <input id="posQuantity" type="number" class="form-control" min="0.001" step="0.001" value="1">
                                    </div>
                                    <div class="col-sm-2 form-group">
                                        <label>&nbsp;</label>
                                        <button id="addProduct" class="btn btn-primary btn-block" type="button">Tambah</button>
                                    </div>
                                </div>

                                <div class="table-responsive">
                                    <table class="table table-hover">
                                        <thead><tr><th>Produk</th><th>Harga</th><th>Jumlah</th><th>Subtotal</th><th></th></tr></thead>
                                        <tbody id="posCart"><tr><td colspan="5" class="text-center text-muted">Keranjang masih kosong.</td></tr></tbody>
                                    </table>
                                </div>

                                <div class="row">
                                    <div class="col-md-6 form-group">
                                        <label>Customer (opsional)</label>
                                        <select name="customer_id" class="form-control">
                                            <option value="">Customer umum</option>
                                            @foreach ($customers as $customer)<option value="{{ $customer->id }}">{{ $customer->name }}</option>@endforeach
                                        </select>
                                    </div>
                                    <div class="col-md-6 form-group">
                                        <label>Metode pembayaran</label>
                                        <select name="payment_method" id="paymentMethod" class="form-control" required>
                                            <option value="cash">Tunai</option><option value="transfer">Transfer</option><option value="card">Kartu</option><option value="qris">QRIS</option><option value="ewallet">E-wallet</option>
                                        </select>
                                    </div>
                                    <div class="col-md-6 form-group">
                                        <label>Diskon (Rp)</label>
                                        <input name="discount" id="discount" type="number" min="0" step="0.01" value="0" class="form-control">
                                    </div>
                                    <div class="col-md-6 form-group" id="cashReceivedGroup">
                                        <label>Uang diterima (Rp)</label>
                                        <input name="amount_received" id="amountReceived" type="number" min="0" step="0.01" value="0" class="form-control">
                                    </div>
                                    <div class="col-md-12 form-group">
                                        <label>Catatan</label>
                                        <input name="notes" class="form-control" maxlength="1000">
                                    </div>
                                </div>
                                <div class="pos-total-row">
                                    <span>Total pembayaran</span>
                                    <strong id="posTotal">Rp 0</strong>
                                </div>
                                <button type="submit" id="submitSale" class="btn btn-primary btn-block btn-lg" disabled>Selesaikan Transaksi</button>
                            </form>
                        @endif
                    </div>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="ibox">
                    <div class="ibox-title"><h5>Transaksi Terbaru</h5></div>
                    <div class="ibox-content">
                        @forelse ($sales as $sale)
                            <div class="pos-recent-row">
                                <div><strong>{{ $sale->invoice_number }}</strong><small>{{ $sale->sale_date->format('d/m/Y H:i') }} · {{ $sale->cashier?->name ?? 'Kasir' }}</small></div>
                                <div class="text-right"><strong>Rp {{ number_format((float) $sale->total, 0, ',', '.') }}</strong><a href="{{ route('pos.receipt', $sale) }}">Nota</a></div>
                            </div>
                        @empty
                            <p class="text-muted">Belum ada penjualan pada unit ini.</p>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('scripts')
    @parent
    @if ($products->isNotEmpty())
        <style>
            .pos-total-row { display:flex; justify-content:space-between; align-items:center; padding:16px 0; margin-bottom:12px; border-top:1px solid #e8f0ec; font-size:16px; }
            .pos-total-row strong { color:#047857; font-size:22px; }
            .pos-recent-row { display:flex; justify-content:space-between; gap:12px; padding:12px 0; border-bottom:1px solid #edf2ef; }
            .pos-recent-row:last-child { border-bottom:0; }
            .pos-recent-row small, .pos-recent-row a { display:block; margin-top:4px; }
        </style>
        <script>
            (function () {
                const products = {{ \Illuminate\Support\Js::from($products->map(fn ($product) => [
                    'id' => $product->id,
                    'name' => $product->name,
                    'sku' => $product->sku,
                    'price' => (float) $product->selling_price,
                    'unit' => $product->unit,
                ])->values()) }};
                const cart = new Map();
                const select = document.getElementById('posProduct');
                const quantityInput = document.getElementById('posQuantity');
                const cartBody = document.getElementById('posCart');
                const totalLabel = document.getElementById('posTotal');
                const discountInput = document.getElementById('discount');
                const receivedInput = document.getElementById('amountReceived');
                const receivedGroup = document.getElementById('cashReceivedGroup');
                const paymentMethod = document.getElementById('paymentMethod');
                const submitButton = document.getElementById('submitSale');
                const formatMoney = (value) => 'Rp ' + new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 }).format(value);

                function renderCart() {
                    cartBody.replaceChildren();
                    let subtotal = 0;
                    let index = 0;

                    cart.forEach((quantity, productId) => {
                        const product = products.find((item) => item.id === productId);
                        const lineTotal = product.price * quantity;
                        subtotal += lineTotal;

                        const row = document.createElement('tr');
                        const nameCell = row.insertCell();
                        const priceCell = row.insertCell();
                        const quantityCell = row.insertCell();
                        const totalCell = row.insertCell();
                        const actionCell = row.insertCell();
                        nameCell.textContent = product.name;
                        priceCell.textContent = formatMoney(product.price);
                        quantityCell.textContent = quantity + ' ' + product.unit;
                        totalCell.textContent = formatMoney(lineTotal);

                        const removeButton = document.createElement('button');
                        removeButton.type = 'button';
                        removeButton.className = 'btn btn-xs btn-default';
                        removeButton.textContent = 'Hapus';
                        removeButton.addEventListener('click', function () {
                            cart.delete(productId);
                            renderCart();
                        });
                        actionCell.appendChild(removeButton);

                        const productField = document.createElement('input');
                        productField.type = 'hidden';
                        productField.name = 'items[' + index + '][product_id]';
                        productField.value = productId;
                        const quantityField = document.createElement('input');
                        quantityField.type = 'hidden';
                        quantityField.name = 'items[' + index + '][quantity]';
                        quantityField.value = quantity;
                        row.append(productField, quantityField);
                        cartBody.appendChild(row);
                        index++;
                    });

                    if (cart.size === 0) {
                        const row = document.createElement('tr');
                        const cell = row.insertCell();
                        cell.colSpan = 5;
                        cell.className = 'text-center text-muted';
                        cell.textContent = 'Keranjang masih kosong.';
                        cartBody.appendChild(row);
                    }

                    const discount = Math.min(Number(discountInput.value) || 0, subtotal);
                    const total = Math.max(subtotal - discount, 0);
                    totalLabel.textContent = formatMoney(total);
                    submitButton.disabled = cart.size === 0;
                    if (paymentMethod.value !== 'cash') {
                        receivedInput.value = total.toFixed(2);
                    }
                }

                document.getElementById('addProduct').addEventListener('click', function () {
                    const productId = Number(select.value);
                    const quantity = Number(quantityInput.value);
                    if (!productId || !Number.isFinite(quantity) || quantity <= 0) return;
                    cart.set(productId, (cart.get(productId) || 0) + quantity);
                    renderCart();
                });
                discountInput.addEventListener('input', renderCart);
                paymentMethod.addEventListener('change', function () {
                    receivedGroup.hidden = paymentMethod.value !== 'cash';
                    renderCart();
                });
                renderCart();
            }());
        </script>
    @endif
@endsection
