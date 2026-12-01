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
                        <form method="POST" action="{{ route('pos.store') }}" id="posForm">
                            @csrf
                            <div class="form-group">
                                <label for="saleType">Jenis transaksi</label>
                                <select id="saleType" name="sale_type" class="form-control">
                                    <option value="product">Penjualan produk</option>
                                    <option value="ingredient">Penjualan bahan baku</option>
                                    <option value="custom">Order custom — pre-order</option>
                                </select>
                            </div>

                            <div id="productSalePanel" class="sale-mode-panel">
                                @if ($products->isEmpty())
                                    <div class="alert alert-info">Belum ada produk pada unit ini.</div>
                                @else
                                    <div class="row">
                                        <div class="col-sm-8 form-group">
                                            <label for="posProduct">Pilih produk</label>
                                            <select id="posProduct" class="form-control">
                                                <option value="">Pilih produk...</option>
                                                @foreach ($products as $product)
                                                    <option value="{{ $product->id }}" @disabled($product->track_stock && $product->available_quantity <= 0)>
                                                        {{ $product->name }} — Rp {{ number_format((float) $product->selling_price, 0, ',', '.') }}{{ $product->track_stock ? ' · tersedia ' . format_qty($product->available_quantity) . ' ' . $product->unit : '' }}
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
                                @endif
                            </div>

                            <div id="ingredientSalePanel" class="sale-mode-panel" hidden>
                                @if ($ingredients->isEmpty())
                                    <div class="alert alert-info">Belum ada bahan baku pada unit ini.</div>
                                @else
                                    <div class="row">
                                        <div class="col-sm-8 form-group">
                                            <label for="posIngredient">Pilih bahan baku</label>
                                            <select id="posIngredient" class="form-control">
                                                <option value="">Pilih bahan...</option>
                                                @foreach ($ingredients as $ingredient)
                                                    <option value="{{ $ingredient->id }}" @disabled($ingredient->stock <= 0 || $ingredient->selling_price <= 0)>
                                                        {{ $ingredient->name }} — {{ $ingredient->selling_price > 0 ? 'Rp ' . number_format((float) $ingredient->selling_price, 0, ',', '.') : 'harga jual belum diatur' }} / {{ $ingredient->unit }} · stok {{ format_qty($ingredient->stock) }} {{ $ingredient->unit }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="col-sm-2 form-group">
                                            <label for="ingredientQuantity">Jumlah</label>
                                            <input id="ingredientQuantity" type="number" class="form-control" min="0.001" step="0.001" value="1">
                                        </div>
                                        <div class="col-sm-2 form-group">
                                            <label>&nbsp;</label>
                                            <button id="addIngredient" class="btn btn-primary btn-block" type="button">Tambah</button>
                                        </div>
                                    </div>
                                @endif
                            </div>

                            <div id="customOrderPanel" class="sale-mode-panel" hidden>
                                <div class="row">
                                    <div class="col-sm-6 form-group">
                                        <label for="customTitle">Judul pesanan</label>
                                        <input id="customTitle" name="custom_title" class="form-control" maxlength="255" disabled>
                                    </div>
                                    <div class="col-sm-6 form-group">
                                        <label for="customEstimatedPrice">Estimasi harga (Rp)</label>
                                        <input id="customEstimatedPrice" name="estimated_price" type="number" min="0.01" step="0.01" class="form-control" disabled>
                                    </div>
                                    <div class="col-sm-6 form-group">
                                        <label for="customPickupAt">Jadwal pengambilan</label>
                                        <input id="customPickupAt" name="pickup_at" type="datetime-local" class="form-control" disabled>
                                    </div>
                                    <div class="col-sm-6 form-group">
                                        <label for="customDescription">Deskripsi</label>
                                        <textarea id="customDescription" name="custom_description" class="form-control" rows="2" maxlength="5000" disabled></textarea>
                                    </div>
                                    <div class="col-sm-12 form-group">
                                        <label for="customSpecifications">Spesifikasi produk</label>
                                        <textarea id="customSpecifications" name="custom_specifications" class="form-control" rows="3" maxlength="5000" disabled></textarea>
                                    </div>
                                    <div class="col-sm-6 form-group">
                                        <label for="downPayment">DP (opsional, Rp)</label>
                                        <input id="downPayment" name="down_payment" type="number" min="0" step="0.01" value="0" class="form-control" disabled>
                                    </div>
                                    <div class="col-sm-6 form-group" id="downPaymentMethodGroup" hidden>
                                        <label for="downPaymentMethod">Metode pembayaran DP</label>
                                        <select id="downPaymentMethod" name="down_payment_method" class="form-control" disabled>
                                            <option value="">Pilih metode</option>
                                            <option value="cash">Tunai</option><option value="transfer">Transfer</option><option value="card">Kartu</option><option value="qris">QRIS</option><option value="ewallet">E-wallet</option>
                                        </select>
                                    </div>
                                </div>
                                <p class="text-muted">Order custom hanya dibuat sebagai pre-order dan tidak mengurangi stok otomatis.</p>
                            </div>

                            <div class="table-responsive" id="posCartPanel">
                                <table class="table table-hover">
                                    <thead><tr><th>Item</th><th>Harga</th><th>Jumlah</th><th>Subtotal</th><th></th></tr></thead>
                                    <tbody id="posCart"><tr><td colspan="5" class="text-center text-muted">Keranjang masih kosong.</td></tr></tbody>
                                </table>
                            </div>

                            <div class="row">
                                <div class="col-md-6 form-group">
                                    <label for="posCustomer">Customer</label>
                                    <select name="customer_id" id="posCustomer" class="form-control">
                                        <option value="">Customer umum / isi nama customer</option>
                                        @foreach ($customers as $customer)
                                            <option value="{{ $customer->id }}" data-name="{{ $customer->name }}" data-phone="{{ $customer->phone }}">{{ $customer->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div id="customCustomerFields" class="col-md-6" hidden>
                                    <div class="form-group">
                                        <label for="customCustomerName">Nama customer baru</label>
                                        <input id="customCustomerName" name="customer_name" class="form-control" maxlength="255" disabled>
                                    </div>
                                    <div class="form-group">
                                        <label for="customCustomerPhone">Telepon</label>
                                        <input id="customCustomerPhone" name="customer_phone" class="form-control" maxlength="50" disabled>
                                    </div>
                                </div>
                                <div class="col-md-6 form-group" id="directPaymentFields">
                                    <label for="paymentMethod">Metode pembayaran</label>
                                    <select name="payment_method" id="paymentMethod" class="form-control" required>
                                        <option value="cash">Tunai</option><option value="transfer">Transfer</option><option value="card">Kartu</option><option value="qris">QRIS</option><option value="ewallet">E-wallet</option>
                                    </select>
                                </div>
                                <div class="col-md-6 form-group" id="discountGroup">
                                    <label for="discount">Diskon (Rp)</label>
                                    <input name="discount" id="discount" type="number" min="0" step="0.01" value="0" class="form-control">
                                </div>
                                <div class="col-md-6 form-group" id="cashReceivedGroup">
                                    <label for="amountReceived">Uang diterima (Rp)</label>
                                    <input name="amount_received" id="amountReceived" type="number" min="0" step="0.01" value="0" class="form-control">
                                </div>
                                <div class="col-md-12 form-group">
                                    <label for="posNotes">Catatan</label>
                                    <input id="posNotes" name="notes" class="form-control" maxlength="1000">
                                </div>
                            </div>
                            <div class="pos-total-row">
                                <span id="posTotalLabel">Total pembayaran</span>
                                <strong id="posTotal">Rp 0</strong>
                            </div>
                            <button type="submit" id="submitSale" class="btn btn-primary btn-block btn-lg" disabled>Selesaikan Transaksi</button>
                        </form>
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
                'available' => (float) $product->available_quantity,
                'track_stock' => $product->track_stock,
            ])->values()) }};
            const ingredients = {{ \Illuminate\Support\Js::from($ingredients->map(fn ($ingredient) => [
                'id' => $ingredient->id,
                'name' => $ingredient->name,
                'code' => $ingredient->code,
                'price' => (float) $ingredient->selling_price,
                'unit' => $ingredient->unit,
                'available' => (float) $ingredient->stock,
            ])->values()) }};
            const cart = new Map();
            const form = document.getElementById('posForm');
            const saleType = document.getElementById('saleType');
            const productPanel = document.getElementById('productSalePanel');
            const ingredientPanel = document.getElementById('ingredientSalePanel');
            const customPanel = document.getElementById('customOrderPanel');
            const cartPanel = document.getElementById('posCartPanel');
            const cartBody = document.getElementById('posCart');
            const totalLabel = document.getElementById('posTotal');
            const totalTitle = document.getElementById('posTotalLabel');
            const submitButton = document.getElementById('submitSale');
            const discountInput = document.getElementById('discount');
            const receivedInput = document.getElementById('amountReceived');
            const receivedGroup = document.getElementById('cashReceivedGroup');
            const paymentMethod = document.getElementById('paymentMethod');
            const directPaymentFields = document.getElementById('directPaymentFields');
            const customerSelect = document.getElementById('posCustomer');
            const customCustomerFields = document.getElementById('customCustomerFields');
            const customCustomerName = document.getElementById('customCustomerName');
            const customCustomerPhone = document.getElementById('customCustomerPhone');
            const downPayment = document.getElementById('downPayment');
            const downPaymentMethodGroup = document.getElementById('downPaymentMethodGroup');
            const downPaymentMethod = document.getElementById('downPaymentMethod');
            const estimatedPrice = document.getElementById('customEstimatedPrice');
            const formatMoney = (value) => 'Rp ' + new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 }).format(value || 0);

            function itemFor(type, id) {
                return (type === 'ingredient' ? ingredients : products).find((item) => item.id === id);
            }

            function setMode() {
                const mode = saleType.value;
                const isCustom = mode === 'custom';
                productPanel.hidden = mode !== 'product';
                ingredientPanel.hidden = mode !== 'ingredient';
                customPanel.hidden = !isCustom;
                cartPanel.hidden = isCustom;
                directPaymentFields.hidden = isCustom;
                document.getElementById('discountGroup').hidden = isCustom;
                discountInput.disabled = isCustom;
                paymentMethod.disabled = isCustom;
                paymentMethod.required = !isCustom;
                receivedInput.disabled = isCustom;
                receivedGroup.hidden = isCustom || paymentMethod.value !== 'cash';

                ['customTitle', 'customEstimatedPrice', 'customPickupAt', 'customDescription', 'customSpecifications', 'downPayment'].forEach((id) => {
                    const input = document.getElementById(id);
                    input.disabled = !isCustom;
                    input.required = isCustom && id !== 'downPayment';
                });
                customCustomerFields.hidden = !isCustom;
                customCustomerName.disabled = !isCustom || Boolean(customerSelect.value);
                customCustomerPhone.disabled = !isCustom || Boolean(customerSelect.value);
                customCustomerName.required = isCustom && !customerSelect.value;
                downPaymentMethodGroup.hidden = !isCustom || Number(downPayment.value || 0) <= 0;
                downPaymentMethod.disabled = !isCustom || Number(downPayment.value || 0) <= 0;
                downPaymentMethod.required = isCustom && Number(downPayment.value || 0) > 0;
                submitButton.textContent = isCustom ? 'Simpan Pre-order' : 'Selesaikan Transaksi';
                renderCart();
            }

            function renderCart() {
                const mode = saleType.value;
                cartBody.replaceChildren();
                let subtotal = 0;
                let index = 0;

                cart.forEach((quantity, cartKey) => {
                    const [type, rawId] = cartKey.split(':');
                    const id = Number(rawId);
                    const item = itemFor(type, id);
                    if (!item) return;

                    const lineTotal = item.price * quantity;
                    subtotal += lineTotal;
                    const row = document.createElement('tr');
                    row.insertCell().textContent = item.name;
                    row.insertCell().textContent = formatMoney(item.price) + ' / ' + item.unit;
                    row.insertCell().textContent = quantity + ' ' + item.unit;
                    row.insertCell().textContent = formatMoney(lineTotal);
                    const actionCell = row.insertCell();
                    const removeButton = document.createElement('button');
                    removeButton.type = 'button';
                    removeButton.className = 'btn btn-xs btn-default';
                    removeButton.textContent = 'Hapus';
                    removeButton.addEventListener('click', function () {
                        cart.delete(cartKey);
                        renderCart();
                    });
                    actionCell.appendChild(removeButton);

                    const itemField = document.createElement('input');
                    itemField.type = 'hidden';
                    itemField.name = `items[${index}][${type === 'ingredient' ? 'ingredient_id' : 'product_id'}]`;
                    itemField.value = id;
                    const quantityField = document.createElement('input');
                    quantityField.type = 'hidden';
                    quantityField.name = `items[${index}][quantity]`;
                    quantityField.value = quantity;
                    row.append(itemField, quantityField);
                    cartBody.appendChild(row);
                    index += 1;
                });

                if (cart.size === 0) {
                    const row = document.createElement('tr');
                    const cell = row.insertCell();
                    cell.colSpan = 5;
                    cell.className = 'text-center text-muted';
                    cell.textContent = 'Keranjang masih kosong.';
                    cartBody.appendChild(row);
                }

                if (mode === 'custom') {
                    totalTitle.textContent = 'Estimasi harga';
                    totalLabel.textContent = formatMoney(Number(estimatedPrice.value || 0));
                    submitButton.disabled = false;
                    return;
                }

                const discount = Math.min(Number(discountInput.value) || 0, subtotal);
                const total = Math.max(subtotal - discount, 0);
                totalTitle.textContent = 'Total pembayaran';
                totalLabel.textContent = formatMoney(total);
                submitButton.disabled = cart.size === 0;
                if (paymentMethod.value !== 'cash') {
                    receivedInput.value = total.toFixed(2);
                }
            }

            function addItem(type) {
                const select = document.getElementById(type === 'ingredient' ? 'posIngredient' : 'posProduct');
                const quantity = Number(document.getElementById(type === 'ingredient' ? 'ingredientQuantity' : 'posQuantity').value);
                const id = Number(select?.value);
                const item = itemFor(type, id);
                if (!item || !Number.isFinite(quantity) || quantity <= 0) return;

                const key = `${type}:${id}`;
                const totalQuantity = (cart.get(key) || 0) + quantity;
                if ((type === 'ingredient' || item.track_stock) && totalQuantity > item.available) {
                    if (window.toastr) window.toastr.error(`Stok ${item.name} tidak mencukupi.`);
                    return;
                }

                cart.set(key, totalQuantity);
                renderCart();
            }

            saleType.addEventListener('change', function () {
                cart.clear();
                setMode();
            });
            document.getElementById('addProduct')?.addEventListener('click', () => addItem('product'));
            document.getElementById('addIngredient')?.addEventListener('click', () => addItem('ingredient'));
            discountInput.addEventListener('input', renderCart);
            estimatedPrice.addEventListener('input', renderCart);
            downPayment.addEventListener('input', setMode);
            paymentMethod.addEventListener('change', setMode);
            customerSelect.addEventListener('change', function () {
                const selected = this.options[this.selectedIndex];
                customCustomerName.value = selected.dataset.name || '';
                customCustomerPhone.value = selected.dataset.phone || '';
                setMode();
            });
            form.addEventListener('submit', function (event) {
                if (saleType.value !== 'custom' && cart.size === 0) {
                    event.preventDefault();
                }
            });
            setMode();
        }());
    </script>
@endsection
