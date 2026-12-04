@extends('layouts.app')

@section('title', $pageTitle)

@section('content')
    <div class="wrapper wrapper-content animated fadeInRight">
        <div class="row pos-layout">
            <div class="col-lg-8">
                <div class="ibox">
                    <div class="ibox-title"><h5>Kasir <small>{{ $unit->name }}</small></h5></div>
                    <div class="ibox-content">
                        @if (session('success')) <div class="alert alert-success">{{ session('success') }}</div> @endif
                        @if ($errors->any()) <div class="alert alert-danger">{{ $errors->first() }}</div> @endif
                        <form method="POST" action="{{ route('pos.store') }}" id="posForm">
                            @csrf
                            <div class="pos-mode-control">
                                <span class="pos-section-label">Pilih jenis item untuk ditambahkan</span>
                                <div class="sale-mode-switch" role="tablist" aria-label="Jenis item">
                                    <button type="button" class="sale-mode-option is-active" role="tab" aria-selected="true" data-sale-mode="product"><i class="fa fa-shopping-basket"></i><span>Produk</span></button>
                                    <button type="button" class="sale-mode-option" role="tab" aria-selected="false" data-sale-mode="ingredient"><i class="fa fa-leaf"></i><span>Bahan baku</span></button>
                                    <button type="button" class="sale-mode-option" role="tab" aria-selected="false" data-sale-mode="custom"><i class="fa fa-calendar-plus-o"></i><span>Order custom</span></button>
                                </div>
                                <select id="saleType" class="sr-only" tabindex="-1" aria-hidden="true">
                                    <option value="product">Penjualan produk</option>
                                    <option value="ingredient">Penjualan bahan baku</option>
                                    <option value="custom">Order custom — pre-order</option>
                                </select>
                            </div>

                            <div id="productSalePanel" class="sale-mode-panel">
                                @if ($products->isEmpty())
                                    <div class="alert alert-info">Belum ada produk pada unit ini.</div>
                                @else
                                    <div id="posProductPicker" class="m-b-md"></div>
                                    <button type="button" class="btn btn-default btn-block pos-mobile-next" data-scroll-to="posCheckoutFields"><i class="fa fa-arrow-down"></i> Lanjut ke pembayaran</button>
                                    <div class="row pos-product-fallback">
                                        <div class="form-group ingredient-choice">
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
                                        <div class="form-group ingredient-quantity">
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
                                <div class="pos-panel-heading"><strong>Pilih bahan baku</strong><small>Harga dan stok tersedia terlihat sebelum ditambahkan.</small></div>
                                @if ($ingredients->isEmpty())
                                    <div class="alert alert-info">Belum ada bahan baku pada unit ini.</div>
                                @else
                                    <div class="ingredient-order-controls">
                                        <label for="ingredientQuantity">Jumlah per ketukan</label>
                                        <input id="ingredientQuantity" type="number" class="form-control" min="0.001" step="0.001" value="1">
                                        <small class="text-muted">Ketuk kartu bahan untuk menambahkannya ke keranjang.</small>
                                    </div>
                                    <input id="ingredientSearch" type="search" class="form-control ingredient-search" placeholder="Cari bahan baku..." aria-label="Cari bahan baku">
                                    <div id="posIngredientPicker" class="pos-product-grid ingredient-product-grid"></div>
                                @endif
                                <button type="button" class="btn btn-default btn-block pos-mobile-next" data-scroll-to="posCheckoutFields"><i class="fa fa-arrow-down"></i> Lanjut ke pembayaran</button>
                            </div>

                            <div id="customOrderPanel" class="sale-mode-panel" hidden>
                                <div class="pos-panel-heading"><strong>Tambahkan item custom</strong><small>Item custom akan dihitung bersama produk dan bahan baku dalam satu nota.</small></div>
                                <div class="row">
                                    <div class="col-sm-6 form-group">
                                        <label for="customTitle">Nama item custom</label>
                                        <input id="customTitle" class="form-control" maxlength="255" disabled>
                                    </div>
                                    <div class="col-sm-6 form-group">
                                        <label for="customEstimatedPrice">Harga satuan (Rp)</label>
                                        <input id="customEstimatedPrice" type="number" min="0.01" step="0.01" class="form-control" disabled>
                                    </div>
                                    <div class="col-sm-4 form-group">
                                        <label for="customItemQuantity">Jumlah</label>
                                        <input id="customItemQuantity" type="number" min="0.001" step="0.001" value="1" class="form-control" disabled>
                                    </div>
                                    <div class="col-sm-8 form-group">
                                        <label for="customDescription">Deskripsi (opsional)</label>
                                        <textarea id="customDescription" class="form-control" rows="2" maxlength="5000" disabled></textarea>
                                    </div>
                                    <div class="col-sm-12 form-group">
                                        <label for="customSpecifications">Spesifikasi (opsional)</label>
                                        <textarea id="customSpecifications" class="form-control" rows="2" maxlength="5000" disabled></textarea>
                                    </div>
                                </div>
                                <button type="button" id="addCustomItem" class="btn btn-primary btn-block"><i class="fa fa-plus"></i> Tambahkan item custom</button>
                            </div>

                            <div class="table-responsive" id="posCartPanel">
                                <table class="table table-hover">
                                    <thead><tr><th>Item</th><th>Harga</th><th>Jumlah</th><th>Subtotal</th><th></th></tr></thead>
                                    <tbody id="posCart"><tr><td colspan="5" class="text-center text-muted">Keranjang masih kosong.</td></tr></tbody>
                                </table>
                            </div>

                            <div class="row" id="posCheckoutFields">
                                <div class="col-md-12 form-group pos-customer-section">
                                    <label>Customer</label>
                                    <input type="hidden" name="customer_mode" id="posCustomerMode" value="walkin">
                                    <input type="hidden" name="customer_id" id="posCustomerId" value="">
                                    <div class="customer-mode-switch" role="tablist" aria-label="Pilih customer">
                                        <button type="button" class="is-active" data-pos-customer-mode="walkin" role="tab" aria-selected="true">Customer umum</button>
                                        <button type="button" data-pos-customer-mode="existing" role="tab" aria-selected="false">Existing</button>
                                        <button type="button" data-pos-customer-mode="new" role="tab" aria-selected="false"><i class="fa fa-plus"></i> Customer baru</button>
                                    </div>
                                    <div id="posExistingCustomerPanel" class="customer-picker-panel" hidden>
                                        <input id="posCustomerSearch" type="search" class="form-control" placeholder="Cari nama atau nomor telepon..." aria-label="Cari customer">
                                        <div id="posCustomerPicker" class="customer-picker-grid"></div>
                                        <small id="posCustomerSelectionHint" class="text-muted">Pilih customer dari daftar.</small>
                                    </div>
                                    <div id="posNewCustomerPanel" class="row customer-new-panel" hidden>
                                        <div class="col-sm-6 form-group"><label for="posNewCustomerName">Nama customer</label><input id="posNewCustomerName" name="customer_name" class="form-control" maxlength="255" disabled></div>
                                        <div class="col-sm-6 form-group"><label for="posNewCustomerPhone">Nomor telepon</label><input id="posNewCustomerPhone" name="customer_phone" class="form-control" maxlength="50" disabled></div>
                                        <div class="col-12 form-group"><label for="posNewCustomerAddress">Alamat</label><textarea id="posNewCustomerAddress" name="customer_address" class="form-control" rows="2" maxlength="2000" disabled></textarea></div>
                                    </div>
                                </div>
                                <div class="col-md-6 form-group" id="directPaymentFields">
                                    <label for="paymentMethod">Metode pembayaran</label>
                                    <select name="payment_method" id="paymentMethod" class="form-control" required>
                                        <option value="cash">Tunai</option><option value="transfer">Transfer</option><option value="card">Kartu</option><option value="qris">QRIS</option><option value="ewallet">E-wallet</option>
                                    </select>
                                </div>
                                <div class="col-md-6 form-group" id="discountGroup">
                                    <label for="discount">Jenis diskon</label>
                                    <select name="discount_type" id="discountType" class="form-control">
                                        <option value="amount">Nominal (Rp)</option>
                                        <option value="percent">Persentase (%)</option>
                                    </select>
                                    <label for="discount" id="discountValueLabel" class="m-t-xs">Diskon (Rp)</label>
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
                <div class="ibox">
                    <div class="ibox-title"><h5><i class="fa fa-shopping-bag"></i> Pengambilan Pre-order</h5></div>
                    <div class="ibox-content">
                        <input type="search" id="pickupOrderSearch" class="form-control m-b-sm" placeholder="Cari nomor pre-order, customer, atau telepon..." aria-label="Cari pre-order untuk pengambilan">
                        <div class="pickup-order-list" id="pickupOrderList">
                            @forelse($pickupOrders as $pickupOrder)
                                <button type="button" class="pickup-order-option" data-pickup-order="{{ $pickupOrder->id }}" data-action="{{ route('preorders.status', $pickupOrder) }}" data-search="{{ strtolower($pickupOrder->order_number.' '.$pickupOrder->customer_name.' '.$pickupOrder->customer_phone) }}" data-balance="{{ (float)$pickupOrder->balance_due }}" data-label="{{ $pickupOrder->order_number }} · {{ $pickupOrder->customer_name }}">
                                    <strong><i class="fa fa-file-text-o"></i> {{ $pickupOrder->order_number }}</strong><span><i class="fa fa-user"></i> {{ $pickupOrder->customer_name }} - <i class="fa fa-clock-o"></i> {{ $pickupOrder->pickup_at->format('d/m/Y H:i') }}</span><small><i class="fa fa-cubes"></i> {{ $pickupOrder->items->map(fn($item) => $item->product_name.' x '.rtrim(rtrim(number_format((float)$item->quantity,3,',','.'),'0'),','))->implode(', ') ?: $pickupOrder->title }} - <i class="fa fa-credit-card"></i> Sisa Rp {{ number_format((float)$pickupOrder->balance_due,0,',','.') }}</small>
                                </button>
                            @empty
                                <p class="text-muted" id="pickupOrderEmpty">Tidak ada pre-order siap diambil yang menunggu pelunasan.</p>
                            @endforelse
                        </div>
                        <p class="text-muted" id="pickupNoMatch" hidden>Tidak ada pre-order yang cocok.</p>
                        <form method="POST" id="pickupCheckoutForm" action="#" class="pickup-checkout" hidden>
                            @csrf
                            <input type="hidden" name="status" value="completed">
                            <input type="hidden" name="return_to" value="pos">
                            <div class="pickup-selected-order" id="pickupSelectedOrder"></div>
                            <label for="pickupPaymentMethod">Metode pelunasan</label><select class="form-control m-b-sm" name="payment_method" id="pickupPaymentMethod" required><option value="cash">Tunai</option><option value="transfer">Transfer</option><option value="card">Kartu</option><option value="qris">QRIS</option><option value="ewallet">E-wallet</option></select>
                            <label for="pickupAmountReceived">Jumlah diterima (Rp)</label><input type="number" class="form-control m-b-sm" name="amount_received" id="pickupAmountReceived" min="0" step="0.01" required>
                            <button type="submit" class="btn btn-success btn-block"><i class="fa fa-check-circle"></i> Konfirmasi pengambilan dan pelunasan</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('scripts')
    @parent
    <style>
        .pos-mode-control { margin:0 0 18px; }
        .pos-section-label { display:block; margin-bottom:8px; color:#47574f; font-size:12px; font-weight:700; }
        .sale-mode-switch { display:grid; grid-template-columns:repeat(3,minmax(0,1fr)); gap:8px; }
        .sale-mode-option { display:flex; min-height:54px; align-items:center; justify-content:center; gap:8px; padding:9px 12px; border:1px solid #dce9e2; border-radius:10px; background:#fff; color:#40534a; font-weight:600; }
        .sale-mode-option i { color:#07845f; }
        .sale-mode-option.is-active { border-color:#07966c; background:#eaf8f1; color:#066c4e; box-shadow:inset 0 0 0 1px #07966c; }
        .sale-mode-panel { min-width:0; padding:14px; margin-bottom:18px; border:1px solid #e5eee9; border-radius:12px; background:#fbfdfc; }
        .pos-panel-heading { display:flex; flex-direction:column; gap:4px; margin-bottom:14px; }
        .pos-panel-heading strong { color:#263b31; font-size:15px; }
        .pos-panel-heading small,.custom-order-note { color:#71827a; }
        .pos-category-tabs { display:flex; gap:7px; margin-bottom:8px; overflow-x:auto; overflow-y:hidden; padding:2px 1px 8px; white-space:nowrap; scrollbar-width:thin; -webkit-overflow-scrolling:touch; }
        .pos-category-tabs > li { float:none; flex:0 0 auto; display:block; }
        .pos-category-tabs > li > a { min-height:40px; padding:10px 14px; border:1px solid #e1ebe5; border-radius:999px; background:#fff; color:#4e6258; }
        .pos-category-tabs > li.active > a,.pos-category-tabs > li.active > a:hover,.pos-category-tabs > li.active > a:focus { border:1px solid #07845f; background:#07845f; color:#fff; }
        .pos-product-grid { display:grid; grid-template-columns:repeat(auto-fill,minmax(138px,1fr)); gap:12px; padding:8px 0 14px; }
        .pos-product-card { display:flex; min-width:0; flex-direction:column; align-items:stretch; gap:6px; padding:10px; border:1px solid #e5eee9; border-radius:12px; background:#fff; color:#34443d; text-align:left; transition:.15s ease; }
        .pos-product-card:hover:not(:disabled) { border-color:#10a878; box-shadow:0 6px 16px rgba(5,150,105,.13); transform:translateY(-1px); }
        .pos-product-card:disabled { opacity:.55; cursor:not-allowed; }
        .pos-product-card[hidden] { display:none; }
        .pos-product-card img,.pos-product-placeholder { width:100%; height:clamp(82px,12vw,120px); object-fit:cover; border-radius:8px; }
        .pos-product-placeholder { display:grid; place-items:center; background:#eff8f3; color:#5aa888; font-size:28px; }
        .pos-product-name { min-height:34px; font-weight:600; }
        .pos-product-card strong { color:#087f5b; }
        .pos-product-card small { color:#71827a; }
        .pos-cart-quantity { width:88px; min-width:72px; min-height:38px; padding:6px 8px; }
        .pos-cart-details { display:block; margin-top:3px; color:#71827a; white-space:pre-line; }
        #productSalePanel > .row { display:none; }
        .ingredient-order-controls { display:grid; grid-template-columns:160px minmax(100px,180px); align-items:center; gap:8px 12px; margin:0 0 12px; }
        .ingredient-order-controls label { margin:0; }
        .ingredient-order-controls small { grid-column:1 / -1; }
        .ingredient-search { margin-bottom:8px; }
        .ingredient-product-grid { grid-template-columns:repeat(auto-fill,minmax(150px,1fr)); }
        .custom-order-note { padding:10px 12px; border-radius:8px; background:#eff8f3; font-size:12px; }
        .pos-mobile-next { display:none; }
        .customer-mode-switch { display:flex; flex-wrap:wrap; gap:7px; margin:0 0 10px; }
        .customer-mode-switch button { min-height:40px; padding:8px 13px; border:1px solid #dce9e2; border-radius:9px; background:#fff; color:#43584d; }
        .customer-mode-switch button.is-active { border-color:#07845f; background:#eaf8f1; color:#087f5b; font-weight:600; }
        .customer-picker-panel { padding:10px; border:1px solid #e5eee9; border-radius:9px; background:#fbfdfc; }
        .customer-picker-grid { display:grid; grid-template-columns:repeat(auto-fill,minmax(170px,1fr)); gap:7px; max-height:170px; overflow:auto; margin:8px 0; }
        .customer-option { min-width:0; padding:9px 11px; border:1px solid #e1ebe5; border-radius:8px; background:#fff; text-align:left; }
        .customer-option.is-selected { border-color:#07845f; background:#eaf8f1; box-shadow:inset 0 0 0 1px #07845f; }
        .customer-option strong,.customer-option small { display:block; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
        .customer-option small { margin-top:3px; color:#71827a; }
        .customer-new-panel { margin:0; }
        .customer-new-panel .form-group { padding:0 5px; }
        .sale-mode-panel .form-control { min-height:42px; }
        .pos-total-row { display:flex; justify-content:space-between; align-items:center; padding:16px 0; margin-bottom:12px; border-top:1px solid #e8f0ec; font-size:16px; }
        .pos-total-row strong { color:#047857; font-size:22px; }
        .pos-recent-row { display:flex; justify-content:space-between; gap:12px; padding:12px 0; border-bottom:1px solid #edf2ef; }
        .pickup-order-list { display:grid; gap:7px; max-height:330px; overflow:auto; }
        .pickup-order-option { display:grid; gap:3px; width:100%; padding:10px; border:1px solid #e3ece7; border-radius:8px; background:#fff; color:#35483f; text-align:left; }
        .pickup-order-option:hover,.pickup-order-option.is-selected { border-color:#07845f; background:#f0faf5; }
        .pickup-order-option strong { color:#14532d; }.pickup-order-option strong i { color:#0e7490; }
        .pickup-order-option span,.pickup-order-option small { color:#62746b; line-height:1.6; }
        .pickup-order-option span i.fa-user { color:#7c3aed; }.pickup-order-option span i.fa-clock-o { color:#2563eb; }
        .pickup-order-option small i.fa-cubes { color:#059669; }.pickup-order-option small i.fa-credit-card { color:#d97706; }
        .pickup-checkout { padding-top:12px; margin-top:12px; border-top:1px solid #e5eee9; }
        .pickup-selected-order { padding:10px; margin-bottom:10px; border-radius:8px; background:#eff8f3; color:#315b4a; }
        .pos-recent-row:last-child { border-bottom:0; }
        .pos-recent-row small, .pos-recent-row a { display:block; margin-top:4px; }
        @media (max-width: 767px) {
            .wrapper-content { padding:12px 8px 24px; }
            .ibox-content { padding:14px; }
            .sale-mode-switch { gap:6px; }
            .sale-mode-option { min-height:62px; flex-direction:column; gap:4px; padding:7px 3px; font-size:11px; }
            .sale-mode-option i { font-size:16px; }
            .sale-mode-panel { padding:11px; }
            .pos-product-grid { grid-template-columns:repeat(2,minmax(0,1fr)); gap:8px; }
            .pos-product-card { padding:8px; }
            .pos-product-card img,.pos-product-placeholder { height:90px; }
            .pos-mobile-next { display:block; position:sticky; bottom:8px; z-index:2; min-height:44px; border-color:#07845f; background:#fff; color:#087f5b; box-shadow:0 4px 14px rgba(0,0,0,.12); }
            .ingredient-order-controls { grid-template-columns:1fr 100px; }
            .pos-total-row { position:sticky; bottom:0; z-index:2; padding:12px 10px; border:1px solid #dce9e2; border-radius:9px; background:rgba(255,255,255,.97); }
            #submitSale { min-height:50px; }
            #posCartPanel { margin:0 -4px 12px; }
            #posCartPanel th:nth-child(2),#posCartPanel td:nth-child(2) { display:none; }
            #posCartPanel table { min-width:420px; }
        }
        @media (min-width:768px) and (max-width:1199px) {
            .pos-product-grid { grid-template-columns:repeat(auto-fill,minmax(125px,1fr)); gap:9px; }
            .pos-product-card { padding:8px; }
            .pos-product-card img,.pos-product-placeholder { height:95px; }
            .sale-mode-option { min-height:58px; }
        }
    </style>
    <script>
        (function () {
            const products = {{ \Illuminate\Support\Js::from($products->map(fn ($product) => [
                'id' => $product->id,
                'name' => $product->name,
                'category' => $product->category?->name ?? 'Lainnya',
                'image' => $product->image_path ? asset('storage/' . $product->image_path) : null,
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
            const customers = {{ \Illuminate\Support\Js::from($customers->map(fn ($customer) => [
                'id' => $customer->id,
                'name' => $customer->name,
                'phone' => $customer->phone,
                'address' => $customer->address,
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
            const discountType = document.getElementById('discountType');
            const discountValueLabel = document.getElementById('discountValueLabel');
            const receivedInput = document.getElementById('amountReceived');
            const receivedGroup = document.getElementById('cashReceivedGroup');
            const paymentMethod = document.getElementById('paymentMethod');
            const directPaymentFields = document.getElementById('directPaymentFields');
            const customerModeInput = document.getElementById('posCustomerMode');
            const customerIdInput = document.getElementById('posCustomerId');
            const newCustomerName = document.getElementById('posNewCustomerName');
            const newCustomerPhone = document.getElementById('posNewCustomerPhone');
            const newCustomerAddress = document.getElementById('posNewCustomerAddress');
            const customItems = new Map();
            let customItemId = 0;
            const formatMoney = (value) => 'Rp ' + new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 }).format(value || 0);
            const escapeHtml = (value) => String(value ?? '').replace(/[&<>"']/g, (char) => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[char]));

            function renderCustomerPicker() {
                const query = document.getElementById('posCustomerSearch').value.trim().toLocaleLowerCase('id');
                const holder = document.getElementById('posCustomerPicker');
                const matches = customers.filter((customer) => `${customer.name} ${customer.phone || ''} ${customer.address || ''}`.toLocaleLowerCase('id').includes(query));
                holder.innerHTML = matches.map((customer) => `
                    <button type="button" class="customer-option ${Number(customerIdInput.value) === Number(customer.id) ? 'is-selected' : ''}" data-customer-id="${customer.id}">
                        <strong>${escapeHtml(customer.name)}</strong><small>${escapeHtml(customer.phone || 'Tanpa nomor telepon')} · ${escapeHtml(customer.address || 'Alamat belum diisi')}</small>
                    </button>
                `).join('') || '<small class="text-muted">Customer tidak ditemukan.</small>';
            }

            function setCustomerMode(mode) {
                customerModeInput.value = mode;
                const isExisting = mode === 'existing';
                const isNew = mode === 'new';
                document.getElementById('posExistingCustomerPanel').hidden = !isExisting;
                document.getElementById('posNewCustomerPanel').hidden = !isNew;
                newCustomerName.disabled = !isNew;
                newCustomerPhone.disabled = !isNew;
                newCustomerAddress.disabled = !isNew;
                newCustomerName.required = isNew;
                newCustomerPhone.required = isNew;
                newCustomerAddress.required = isNew;
                if (!isExisting) customerIdInput.value = '';
                if (!isNew) {
                    newCustomerName.value = '';
                    newCustomerPhone.value = '';
                    newCustomerAddress.value = '';
                }
                document.querySelectorAll('[data-pos-customer-mode]').forEach((button) => {
                    const active = button.dataset.posCustomerMode === mode;
                    button.classList.toggle('is-active', active);
                    button.setAttribute('aria-selected', active ? 'true' : 'false');
                });
                if (isExisting) renderCustomerPicker();
            }

            function renderProductPicker() {
                const holder = document.getElementById('posProductPicker');
                if (!holder) return;
                const groups = new Map();
                products.forEach((product) => {
                    const category = product.category || 'Lainnya';
                    if (!groups.has(category)) groups.set(category, []);
                    groups.get(category).push(product);
                });
                const categories = [...groups.keys()];
                const escapeHtml = (value) => String(value).replace(/[&<>"']/g, (char) => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[char]));
                holder.innerHTML = `
                    <ul class="nav nav-tabs pos-category-tabs">${categories.map((category, index) => `<li class="${index === 0 ? 'active' : ''}"><a href="#pos-category-${index}" data-toggle="tab">${escapeHtml(category)}</a></li>`).join('')}</ul>
                    <div class="tab-content">${categories.map((category, index) => `
                        <div class="tab-pane ${index === 0 ? 'active' : ''}" id="pos-category-${index}"><div class="pos-product-grid">
                            ${groups.get(category).map((product) => `
                                <button type="button" class="pos-product-card" data-add-product="${product.id}" ${product.track_stock && product.available <= 0 ? 'disabled' : ''}>
                                    ${product.image ? `<img src="${escapeHtml(product.image)}" alt="">` : '<span class="pos-product-placeholder"><i class="fa fa-leaf"></i></span>'}
                                    <span class="pos-product-name">${escapeHtml(product.name)}</span>
                                    <strong>${formatMoney(product.price)}</strong>
                                    <small>${product.track_stock ? `Stok ${product.available} ${escapeHtml(product.unit)}` : 'Stok tidak dilacak'}</small>
                                </button>`).join('')}
                        </div></div>`).join('')}</div>`;
            }

            function renderIngredientPicker() {
                const holder = document.getElementById('posIngredientPicker');
                if (!holder) return;
                const escapeHtml = (value) => String(value).replace(/[&<>"']/g, (char) => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[char]));
                holder.innerHTML = ingredients.map((ingredient) => `
                    <button type="button" class="pos-product-card" data-add-ingredient="${ingredient.id}" ${ingredient.available <= 0 || ingredient.price <= 0 ? 'disabled' : ''}>
                        <span class="pos-product-placeholder"><i class="fa fa-leaf"></i></span>
                        <span class="pos-product-name">${escapeHtml(ingredient.name)}</span>
                        <strong>${formatMoney(ingredient.price)} / ${escapeHtml(ingredient.unit)}</strong>
                        <small>${ingredient.price > 0 ? `Stok ${escapeHtml(ingredient.available)} ${escapeHtml(ingredient.unit)}` : 'Harga jual belum diatur'}</small>
                    </button>
                `).join('');
            }

            function itemFor(type, id) {
                if (type === 'custom') return customItems.get(Number(id));
                return (type === 'ingredient' ? ingredients : products).find((item) => item.id === id);
            }

            function setMode() {
                const mode = saleType.value;
                const isCustom = mode === 'custom';
                productPanel.hidden = mode !== 'product';
                ingredientPanel.hidden = mode !== 'ingredient';
                customPanel.hidden = !isCustom;
                cartPanel.hidden = false;
                directPaymentFields.hidden = false;
                document.getElementById('discountGroup').hidden = false;
                discountInput.disabled = false;
                paymentMethod.disabled = false;
                paymentMethod.required = true;
                receivedInput.disabled = false;
                receivedGroup.hidden = paymentMethod.value !== 'cash';

                ['customTitle', 'customEstimatedPrice', 'customItemQuantity', 'customDescription', 'customSpecifications'].forEach((id) => {
                    const input = document.getElementById(id);
                    input.disabled = !isCustom;
                    input.required = isCustom && ['customTitle', 'customEstimatedPrice'].includes(id);
                });
                submitButton.textContent = 'Selesaikan Transaksi';
                document.querySelectorAll('[data-sale-mode]').forEach((button) => {
                    const active = button.dataset.saleMode === mode;
                    button.classList.toggle('is-active', active);
                    button.setAttribute('aria-selected', active ? 'true' : 'false');
                });
                renderCart();
            }

            function renderCart() {
                cartBody.replaceChildren();
                let subtotal = 0;
                let index = 0;

                cart.forEach((quantity, cartKey) => {
                    const [type, rawId] = cartKey.split(':');
                    const id = Number(rawId);
                    const item = itemFor(type, type === 'custom' ? rawId : id);
                    if (!item) return;

                    const lineTotal = item.price * quantity;
                    subtotal += Math.round(lineTotal * 100) / 100;
                    const row = document.createElement('tr');
                    const nameCell = row.insertCell();
                    nameCell.textContent = item.name;
                    if (type === 'custom' && item.description) {
                        const details = document.createElement('small');
                        details.className = 'pos-cart-details';
                        details.textContent = item.description;
                        nameCell.appendChild(details);
                    }
                    row.insertCell().textContent = formatMoney(item.price) + ' / ' + item.unit;
                    const quantityCell = row.insertCell();
                    const quantityInput = document.createElement('input');
                    quantityInput.type = 'number';
                    quantityInput.className = 'form-control pos-cart-quantity';
                    quantityInput.min = '0.001';
                    quantityInput.step = '0.001';
                    quantityInput.value = quantity;
                    quantityInput.setAttribute('aria-label', `Jumlah ${item.name}`);
                    if ((type === 'ingredient' || item.track_stock) && Number.isFinite(Number(item.available))) {
                        quantityInput.max = Math.max(Number(item.available), 0).toString();
                    }
                    quantityInput.addEventListener('change', function () {
                        const nextQuantity = Number(this.value);
                        if (!Number.isFinite(nextQuantity) || nextQuantity <= 0) return;
                        cart.set(cartKey, nextQuantity);
                        renderCart();
                    });
                    quantityCell.appendChild(quantityInput);
                    row.insertCell().textContent = formatMoney(lineTotal);
                    const actionCell = row.insertCell();
                    const removeButton = document.createElement('button');
                    removeButton.type = 'button';
                    removeButton.className = 'btn btn-xs btn-default';
                    removeButton.textContent = 'Hapus';
                    removeButton.addEventListener('click', function () {
                        cart.delete(cartKey);
                        if (type === 'custom') customItems.delete(id);
                        renderCart();
                    });
                    actionCell.appendChild(removeButton);

                    const typeField = document.createElement('input');
                    typeField.type = 'hidden';
                    typeField.name = `items[${index}][type]`;
                    typeField.value = type;
                    row.appendChild(typeField);
                    if (type === 'custom') {
                        [['custom_title', item.name], ['custom_description', item.description || ''], ['custom_specifications', item.specifications || ''], ['unit_price', item.price]].forEach(([field, value]) => {
                            const input = document.createElement('input');
                            input.type = 'hidden';
                            input.name = `items[${index}][${field}]`;
                            input.value = value;
                            row.appendChild(input);
                        });
                    } else {
                        const itemField = document.createElement('input');
                        itemField.type = 'hidden';
                        itemField.name = `items[${index}][${type === 'ingredient' ? 'ingredient_id' : 'product_id'}]`;
                        itemField.value = id;
                        row.appendChild(itemField);
                    }
                    const quantityField = document.createElement('input');
                    quantityField.type = 'hidden';
                    quantityField.name = `items[${index}][quantity]`;
                    quantityField.value = quantity;
                    row.appendChild(quantityField);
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

                const discountValue = Number(discountInput.value) || 0;
                const discount = discountType.value === 'percent'
                    ? subtotal * Math.min(discountValue, 100) / 100
                    : Math.min(discountValue, subtotal);
                const total = Math.max(Math.round((subtotal - discount) * 100) / 100, 0);
                discountInput.max = discountType.value === 'percent' ? '100' : subtotal.toFixed(2);
                totalTitle.textContent = 'Total pembayaran';
                totalLabel.textContent = formatMoney(total);
                submitButton.disabled = cart.size === 0;
                receivedInput.min = total.toFixed(2);
                if (paymentMethod.value !== 'cash') {
                    receivedInput.value = total.toFixed(2);
                }
                updateReceivedValidity();
            }

            function updateReceivedValidity() {
                const minimumPayment = Number(receivedInput.min || 0);
                const amountReceived = Number(receivedInput.value || 0);
                const needsCashPayment = paymentMethod.value === 'cash' && !receivedGroup.hidden && !receivedInput.disabled;
                receivedInput.setCustomValidity(needsCashPayment && amountReceived < minimumPayment
                    ? `Uang diterima harus minimal ${formatMoney(minimumPayment)}.`
                    : '');
            }

            function addItem(type, itemId = null) {
                const select = document.getElementById('posProduct');
                const quantity = Number(document.getElementById(type === 'ingredient' ? 'ingredientQuantity' : 'posQuantity').value);
                const id = Number(itemId ?? select?.value);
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
                setMode();
            });
            document.querySelectorAll('[data-sale-mode]').forEach((button) => {
                button.addEventListener('click', function () {
                    saleType.value = this.dataset.saleMode;
                    saleType.dispatchEvent(new Event('change', { bubbles: true }));
                });
            });
            document.querySelectorAll('[data-pos-customer-mode]').forEach((button) => {
                button.addEventListener('click', () => setCustomerMode(button.dataset.posCustomerMode));
            });
            document.getElementById('posCustomerSearch').addEventListener('input', renderCustomerPicker);
            document.getElementById('posCustomerPicker').addEventListener('click', function (event) {
                const option = event.target.closest('[data-customer-id]');
                if (!option) return;
                customerIdInput.value = option.dataset.customerId;
                renderCustomerPicker();
                const customer = customers.find((item) => Number(item.id) === Number(customerIdInput.value));
                document.getElementById('posCustomerSelectionHint').textContent = customer
                    ? `Dipilih: ${customer.name}${customer.phone ? ' · ' + customer.phone : ''}`
                    : 'Pilih customer dari daftar.';
            });
            document.querySelectorAll('[data-scroll-to]').forEach((button) => {
                button.addEventListener('click', function () {
                    document.getElementById(this.dataset.scrollTo)?.scrollIntoView({ behavior: 'smooth', block: 'start' });
                });
            });
            document.getElementById('posProductPicker')?.addEventListener('click', function (event) {
                const card = event.target.closest('[data-add-product]');
                if (!card || card.disabled) return;
                addItem('product', Number(card.dataset.addProduct));
            });
            document.getElementById('posIngredientPicker')?.addEventListener('click', function (event) {
                const card = event.target.closest('[data-add-ingredient]');
                if (!card || card.disabled) return;
                addItem('ingredient', Number(card.dataset.addIngredient));
            });
            document.getElementById('ingredientSearch')?.addEventListener('input', function () {
                const query = this.value.trim().toLocaleLowerCase('id');
                document.querySelectorAll('[data-add-ingredient]').forEach((card) => {
                    card.hidden = !card.innerText.toLocaleLowerCase('id').includes(query);
                });
            });
            document.getElementById('addCustomItem')?.addEventListener('click', function () {
                const title = document.getElementById('customTitle');
                const priceInput = document.getElementById('customEstimatedPrice');
                const quantityInput = document.getElementById('customItemQuantity');
                if (!title.value.trim()) { title.reportValidity(); return; }
                if (!priceInput.value || Number(priceInput.value) <= 0) { priceInput.reportValidity(); return; }
                const id = ++customItemId;
                customItems.set(id, {
                    id,
                    name: title.value.trim(),
                    price: Number(priceInput.value),
                    unit: 'item',
                    track_stock: false,
                    description: document.getElementById('customDescription').value.trim(),
                    specifications: document.getElementById('customSpecifications').value.trim(),
                });
                cart.set(`custom:${id}`, Math.max(Number(quantityInput.value || 1), 0.001));
                title.value = '';
                priceInput.value = '';
                quantityInput.value = '1';
                document.getElementById('customDescription').value = '';
                document.getElementById('customSpecifications').value = '';
                renderCart();
            });
            const updateDiscountMode = () => {
                const isPercent = discountType.value === 'percent';
                discountValueLabel.textContent = isPercent ? 'Diskon (%)' : 'Diskon (Rp)';
                discountInput.max = isPercent ? '100' : '';
                discountInput.step = isPercent ? '0.01' : '0.01';
                renderCart();
            };
            discountInput.addEventListener('input', renderCart);
            discountType.addEventListener('change', updateDiscountMode);
            receivedInput.addEventListener('input', updateReceivedValidity);
            paymentMethod.addEventListener('change', setMode);
            form.addEventListener('submit', function (event) {
                if (cart.size === 0 || (customerModeInput.value === 'existing' && !customerIdInput.value)) {
                    event.preventDefault();
                    if (cart.size > 0 && window.toastr) window.toastr.error('Pilih customer yang akan ditautkan ke transaksi.');
                }
            });
            const pickupSearch=document.getElementById('pickupOrderSearch');
            const pickupForm=document.getElementById('pickupCheckoutForm');
            const pickupAmount=document.getElementById('pickupAmountReceived');
            pickupSearch?.addEventListener('input',function(){const q=this.value.trim().toLocaleLowerCase('id');let visible=0;document.querySelectorAll('[data-pickup-order]').forEach(card=>{card.hidden=!card.dataset.search.includes(q);if(!card.hidden)visible++;});document.getElementById('pickupNoMatch').hidden=visible>0||!q;});
            document.getElementById('pickupOrderList')?.addEventListener('click',function(event){const card=event.target.closest('[data-pickup-order]');if(!card)return;document.querySelectorAll('[data-pickup-order]').forEach(item=>item.classList.toggle('is-selected',item===card));pickupForm.action=card.dataset.action;pickupForm.hidden=false;document.getElementById('pickupSelectedOrder').textContent=`${card.dataset.label} — Sisa tagihan ${formatMoney(Number(card.dataset.balance))}`;pickupAmount.min=Number(card.dataset.balance).toFixed(2);pickupAmount.value=Number(card.dataset.balance).toFixed(2);});
            renderProductPicker();
            renderIngredientPicker();
            updateDiscountMode();
            setMode();
        }());
    </script>
@endsection
