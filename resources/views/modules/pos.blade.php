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
                            <input type="hidden" name="draft_id" id="posDraftId">
                        <div class="pos-left-column">
                            <div class="pos-catalog-column">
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
                                <div class="pos-panel-heading"><strong>Pilih bahan baku</strong></div>
                                @if ($ingredients->isEmpty())
                                    <div class="alert alert-info">Belum ada bahan baku pada unit ini.</div>
                                @else
                                    <div class="ingredient-order-controls">
                                        <label for="ingredientQuantity">Jumlah per ketukan</label>
                                        <input id="ingredientQuantity" type="number" class="form-control" min="0.001" step="0.001" value="1">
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
                                        <input id="customEstimatedPrice" type="number" data-format-money min="0.01" step="0.01" class="form-control" disabled>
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

                            </div>

                            <section class="pos-payment-column">
                            <div class="row" id="posCheckoutFields">
                                <div class="col-md-12 form-group" id="directPaymentFields">
                                    <label>Metode pembayaran</label>
                                    <select name="payment_method" id="paymentMethod" class="sr-only" required>
                                        <option value="cash">Tunai</option><option value="transfer">Transfer</option><option value="card">Kartu</option><option value="qris">QRIS</option><option value="ewallet">E-wallet</option>
                                    </select>
                                    <div class="payment-method-buttons" role="tablist" aria-label="Metode pembayaran">
                                        <button type="button" class="is-active" data-payment-method="cash"><i class="fa fa-money"></i><span>Tunai</span></button>
                                        <button type="button" data-payment-method="transfer"><i class="fa fa-exchange"></i><span>Transfer</span></button>
                                        <button type="button" data-payment-method="card"><i class="fa fa-credit-card"></i><span>Kartu</span></button>
                                        <button type="button" data-payment-method="qris"><i class="fa fa-qrcode"></i><span>QRIS</span></button>
                                        <button type="button" data-payment-method="ewallet"><i class="fa fa-mobile"></i><span>E-wallet</span></button>
                                    </div>
                                </div>
                                <div class="col-md-6 form-group" id="discountGroup">
                                    <label>Diskon</label>
                                    <select name="discount_type" id="discountType" class="sr-only">
                                        <option value="amount">Nominal (Rp)</option>
                                        <option value="percent">Persentase (%)</option>
                                    </select>
                                    <div class="discount-type-buttons" role="tablist" aria-label="Jenis diskon">
                                        <button type="button" class="is-active" data-discount-type="amount">Rp</button>
                                        <button type="button" data-discount-type="percent">%</button>
                                    </div>
                                    <label for="discount" id="discountValueLabel" class="sr-only">Diskon (Rp)</label>
                                    <input name="discount" id="discount" type="number" data-format-money min="0" step="0.01" class="form-control m-t-xs" placeholder="Jumlah diskon">
                                </div>
                                <div class="col-md-6 form-group">
                                    <label for="materialTalangan">Material talangan (Rp)</label>
                                    <input name="material_talangan" id="materialTalangan" type="number" data-format-money min="0" step="0.01" class="form-control">
                                </div>
                                <div class="col-md-6 form-group" id="cashReceivedGroup">
                                    <label for="amountReceived">Uang diterima (Rp)</label>
                                    <input name="amount_received" id="amountReceived" type="number" data-format-money min="0" step="0.01" class="form-control">
                                </div>
                            </div>
                            </section>
                            </div>

                            <aside class="pos-order-column">
                            <section class="pos-order-card" id="posCartPanel">
                                <div class="pos-cart-heading"><div><span class="pos-order-kicker">Pesanan aktif</span><strong>Order detail</strong></div><span class="pos-cart-count"><i class="fa fa-shopping-basket"></i></span></div>
                                <div class="pos-cart-list">
                                    <table class="table table-hover">
                                        <thead><tr><th>Item</th><th>Harga</th><th>Jumlah</th><th>Subtotal</th><th></th></tr></thead>
                                        <tbody id="posCart"><tr><td colspan="5" class="text-center text-muted">Keranjang masih kosong.</td></tr></tbody>
                                    </table>
                                </div>
                            </section>
                            <section class="pos-customer-card">
                                <div class="pos-customer-card-heading"><span>Customer</span><small>Opsional</small></div>
                                <div class="pos-customer-section">
                                    <input type="hidden" name="customer_mode" id="posCustomerMode" value="walkin">
                                    <input type="hidden" name="customer_id" id="posCustomerId" value="">
                                    <div class="customer-mode-switch" role="tablist" aria-label="Pilih customer">
                                        <button type="button" class="is-active" data-pos-customer-mode="walkin" role="tab" aria-selected="true">Umum</button>
                                        <button type="button" data-pos-customer-mode="existing" role="tab" aria-selected="false">Existing</button>
                                        <button type="button" data-pos-customer-mode="new" role="tab" aria-selected="false"><i class="fa fa-plus"></i> Baru</button>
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
                            </section>
                            <div class="pos-order-summary">
                                <div class="pos-total-row">
                                    <span id="posTotalLabel">Total nota</span>
                                    <strong id="posTotal">Rp 0</strong>
                                </div>
                                <div class="pos-submit-panel">
                                    <button type="submit" id="submitSale" class="btn btn-primary btn-block btn-lg" disabled><i class="fa fa-check-circle"></i> Selesaikan Transaksi</button>
                                    <button type="button" id="savePosDraft" class="btn btn-default btn-block m-t-sm" disabled><i class="fa fa-save"></i> Simpan Draft</button>
                                    <button type="button" class="btn btn-default btn-block m-t-sm" id="openPosDrafts" data-open-modal="posDraftModal">
                                        <i class="fa fa-folder-open"></i> Buka Draft <span class="badge" id="posDraftCount">{{ $draftCount }}</span>
                                    </button>
                                </div>
                            </div>
                            </aside>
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
                                    <strong><i class="fa fa-file-text-o"></i> {{ $pickupOrder->order_number }}</strong><span><i class="fa fa-user"></i> {{ $pickupOrder->customer_name }} - <i class="fa fa-clock-o"></i> {{ $pickupOrder->pickup_at->format('d/m/Y H:i') }}</span><small><i class="fa fa-cubes"></i> {{ $pickupOrder->items->map(fn($item) => $item->product_name.' x '.rtrim(rtrim(number_format((float)$item->quantity,3,',','.'),'0'),','))->concat($pickupOrder->customItems->map(fn($item) => $item->name.' x '.rtrim(rtrim(number_format((float)$item->quantity,3,',','.'),'0'),',')))->implode(', ') ?: $pickupOrder->title }} - <i class="fa fa-credit-card"></i> Sisa Rp {{ number_format((float)$pickupOrder->balance_due,0,',','.') }}</small>
                                </button>
                            @empty
                                <p class="text-muted" id="pickupOrderEmpty">Tidak ada pre-order siap diambil.</p>
                            @endforelse
                        </div>
                        <p class="text-muted" id="pickupNoMatch" hidden>Tidak ada pre-order yang cocok.</p>
                        <form method="POST" id="pickupCheckoutForm" action="#" class="pickup-checkout" hidden>
                            @csrf
                            <input type="hidden" name="status" value="completed">
                            <input type="hidden" name="return_to" value="pos">
                            <div class="pickup-selected-order" id="pickupSelectedOrder"></div>
                            <label for="pickupPaymentMethod">Metode pelunasan</label><select class="form-control m-b-sm" name="payment_method" id="pickupPaymentMethod" required><option value="cash">Tunai</option><option value="transfer">Transfer</option><option value="card">Kartu</option><option value="qris">QRIS</option><option value="ewallet">E-wallet</option></select>
                            <label for="pickupAmountReceived">Jumlah diterima (Rp)</label><input type="number" data-format-money class="form-control m-b-sm" name="amount_received" id="pickupAmountReceived" min="0" step="0.01" required>
                            <button type="submit" class="btn btn-success btn-block"><i class="fa fa-check-circle"></i> Konfirmasi pengambilan dan pelunasan</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
        </div>
        <div id="posDraftModal" class="simple-modal-overlay" aria-hidden="true">
            <div class="simple-modal pos-draft-modal" role="dialog" aria-modal="true" aria-labelledby="posDraftModalTitle">
                <div class="simple-modal-head">
                    <div><h4 id="posDraftModalTitle">Draft penjualan hari ini</h4><p>Draft hanya tersedia untuk kasir ini sampai akhir hari.</p></div>
                    <button type="button" class="simple-modal-close" data-close-modal="posDraftModal" aria-label="Tutup">&times;</button>
                </div>
                <div class="simple-modal-body">
                    <div id="posDraftList" aria-live="polite"><p class="text-muted">Memuat draft...</p></div>
                </div>
                <div class="simple-modal-footer"><button type="button" class="btn btn-default" data-close-modal="posDraftModal">Tutup</button></div>
            </div>
        </div>
@endsection

@section('scripts')
    @parent
    <style>
        .pos-draft-modal { width:min(620px,100%); }
        .pos-draft-modal .simple-modal-head { color:#34443d; background:#fff; border-bottom:1px solid #e8f0ec; }
        .pos-draft-modal .simple-modal-head h4 { color:#34443d; }
        .pos-draft-modal .simple-modal-head p { color:#718078; }
        .pos-draft-modal .simple-modal-close { color:#66736c; }
        .pos-draft-modal .simple-modal-body { padding:8px 20px; }
        .pos-draft-modal .simple-modal-footer { justify-content:flex-end; background:#fff; }
        @media (max-width: 600px) {
            .pos-draft-modal .simple-modal-body { padding:8px 14px; }
        }
        .pos-mode-control { margin:0 0 18px; }
        .pos-draft-row { display:flex; align-items:center; justify-content:space-between; gap:12px; padding:12px 0; border-bottom:1px solid #edf3ef; }
        .pos-draft-row:last-child { border-bottom:0; }
        .pos-draft-meta { min-width:0; }
        .pos-draft-meta strong,.pos-draft-meta small { display:block; }
        .pos-draft-meta small { margin-top:3px; color:#71827a; }
        .pos-draft-actions { display:flex; flex:0 0 auto; gap:6px; }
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

        /* POS workspace refresh: keep the existing form contract, improve the visual hierarchy. */
        .pos-page { max-width:none; margin:0; padding-top:8px; }
        .pos-layout { display:block; margin:0; }
        .pos-layout > .col-lg-8 { width:100%; padding:0; float:none; }
        .pos-layout > .col-lg-8 > .ibox { margin:0; border:0; background:transparent; box-shadow:none; }
        .pos-layout > .col-lg-8 > .ibox > .ibox-title { display:flex; align-items:center; min-height:64px; padding:18px 24px; border:1px solid #e5eee9; border-bottom:0; border-radius:16px 16px 0 0; background:#fff; }
        .pos-layout > .col-lg-8 > .ibox > .ibox-title h5 { margin:0; color:#173b31; font-size:18px; font-weight:800; }
        .pos-layout > .col-lg-8 > .ibox > .ibox-title h5 small { display:block; margin-top:4px; color:#7a8b84; font-size:11px; font-weight:500; }
        .pos-layout > .col-lg-8 > .ibox > .ibox-content { padding:0; border:0; border-radius:0; background:transparent; }
        #posForm { display:grid; grid-template-columns:minmax(0,1fr) minmax(320px,380px); gap:22px; align-items:start; }
        #posForm > .pos-mode-control, #posForm > #productSalePanel, #posForm > #ingredientSalePanel, #posForm > #customOrderPanel { grid-column:1; }
        #posForm > #posCartPanel, #posForm > #posCheckoutFields, #posForm > .pos-total-row, #posForm > #submitSale { grid-column:2; }
        #posForm > #posCartPanel { grid-row:2 / span 4; align-self:start; position:sticky; top:15px; max-height:calc(100vh - 180px); overflow:auto; padding:18px; margin:0; border:1px solid #e1ebe6; border-radius:16px; background:#fff; box-shadow:0 10px 28px rgba(23,59,49,.07); }
        #posForm > #posCartPanel::before { content:'Order detail'; display:block; padding:0 0 14px; margin-bottom:12px; border-bottom:1px solid #edf3ef; color:#173b31; font-size:16px; font-weight:800; }
        #posForm > #posCheckoutFields { grid-column:2; align-self:start; padding:18px; margin:0; border:1px solid #e1ebe6; border-radius:16px; background:#fff; }
        #posForm > .pos-total-row { align-self:start; padding:18px; margin:0; border:1px solid #e1ebe6; border-radius:14px; background:#fff; }
        #posForm > #submitSale { min-height:50px; border:0; border-radius:12px; background:#0aa879; box-shadow:0 8px 18px rgba(10,168,121,.2); font-size:14px; font-weight:700; }
        #posForm > #submitSale:hover { background:#078e68; }
        .pos-mode-control { margin:0 0 16px; }
        .pos-section-label { margin-bottom:10px; color:#789087; font-size:11px; letter-spacing:.08em; text-transform:uppercase; }
        .sale-mode-switch { gap:10px; }
        .sale-mode-option { justify-content:flex-start; min-height:62px; padding:11px 14px; border-radius:12px; background:#fff; text-align:left; }
        .sale-mode-option i { display:grid; width:32px; height:32px; flex:0 0 32px; place-items:center; border-radius:9px; background:#e9f8f1; font-size:15px; }
        .sale-mode-option span, .sale-mode-option small { display:block; }
        .sale-mode-option span { color:#28443a; font-size:13px; }
        .sale-mode-option small { margin-top:2px; color:#8a9b94; font-size:10px; font-weight:400; }
        .sale-mode-option.is-active { border-color:#0aa879; background:#edfbf5; box-shadow:inset 0 0 0 1px #0aa879; }
        .sale-mode-option.is-active span { color:#087f5b; }
        .sale-mode-panel { padding:18px; margin:0; border:1px solid #e1ebe6; border-radius:16px; background:#fff; }
        .pos-catalog-toolbar { display:flex; align-items:center; justify-content:space-between; gap:12px; padding:0 0 12px; }
        .pos-catalog-toolbar strong, .pos-catalog-toolbar small { display:block; }
        .pos-catalog-toolbar strong { color:#173b31; font-size:15px; }
        .pos-catalog-toolbar small { margin-top:3px; color:#869790; font-size:11px; }
        .pos-catalog-toolbar > span { padding:7px 10px; border-radius:99px; background:#f0f8f4; color:#07845f; font-size:11px; font-weight:700; }
        .pos-category-tabs { margin-bottom:12px; }
        .pos-category-tabs > li > a { padding:9px 15px; border-color:#e5eee9; font-size:12px; }
        .pos-product-grid { grid-template-columns:repeat(auto-fill,minmax(150px,1fr)); gap:14px; padding:6px 0 0; }
        .pos-product-card { min-height:190px; padding:10px; border:1px solid #e5eee9; border-radius:14px; box-shadow:0 3px 8px rgba(23,59,49,.025); }
        .pos-product-card:hover:not(:disabled) { border-color:#0aa879; box-shadow:0 10px 20px rgba(10,168,121,.14); transform:translateY(-3px); }
        .pos-product-card img, .pos-product-placeholder { height:112px; border-radius:10px; }
        .pos-product-placeholder { background:linear-gradient(135deg,#e7f8f0,#f5fbf8); color:#49a783; }
        .pos-product-name { min-height:31px; color:#294239; font-size:12px; line-height:1.35; }
        .pos-product-card strong { font-size:13px; }
        .pos-product-card small { font-size:10px; }
        #posCartPanel table { margin:0; }
        #posCartPanel thead th { padding:0 5px 11px; border-bottom:1px solid #edf3ef; color:#93a29c; font-size:10px; font-weight:700; letter-spacing:.06em; text-transform:uppercase; }
        #posCartPanel tbody td { padding:12px 5px; border-top:1px solid #f0f4f2; color:#30473d; font-size:12px; vertical-align:middle; }
        #posCartPanel tbody td:first-child { font-weight:700; }
        #posCartPanel .pos-cart-quantity { width:65px; min-width:65px; height:32px; padding:5px; border-radius:7px; font-size:12px; }
        #posCartPanel .btn-xs { border:0; color:#c15d63; background:#fff1f1; font-size:10px; }
        #posCartPanel .text-muted { padding:25px 0; color:#9aa9a2; }
        #posCheckoutFields { font-size:12px; }
        #posCheckoutFields .form-group { margin-bottom:12px; }
        #posCheckoutFields label { margin-bottom:6px; color:#5d7067; font-size:11px; font-weight:700; }
        #posCheckoutFields label span { color:#9caaa4; font-weight:400; }
        #posCheckoutFields .form-control { height:39px; border-color:#e3ece7; border-radius:8px; box-shadow:none; font-size:12px; }
        #posCheckoutFields .form-control:focus { border-color:#0aa879; box-shadow:0 0 0 3px rgba(10,168,121,.1); }
        .pos-payment-grid { display:grid; grid-template-columns:1fr 1fr; gap:10px; }
        .pos-total-row { font-size:12px; color:#72847c; }
        .pos-total-row strong { color:#07845f; font-size:21px; }
        .pos-layout > .col-lg-4 { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:22px; width:100%; padding:0; margin:22px 0 0; float:none; }
        .pos-layout > .col-lg-4 .ibox { min-width:0; margin:0; border:1px solid #e1ebe6; border-radius:16px; box-shadow:0 5px 16px rgba(23,59,49,.045); }
        .pos-layout > .col-lg-4 .ibox-title { padding:17px 20px 10px; border:0; background:#fff; }
        .pos-layout > .col-lg-4 .ibox-title h5 { color:#244339; font-size:14px; font-weight:800; }
        .pos-layout > .col-lg-4 .ibox-content { padding:0 20px 18px; border:0; border-radius:0 0 16px 16px; background:#fff; }
        .pos-layout > .col-lg-4 .form-control { height:39px; border-color:#e3ece7; border-radius:8px; box-shadow:none; font-size:12px; }
        .pos-recent-row { padding:12px 0; }
        .pos-recent-row strong { color:#294239; font-size:12px; }
        .pos-recent-row small { color:#899891; font-size:10px; }
        .pos-recent-row a { color:#07845f; font-size:10px; font-weight:700; }
        .pickup-order-list { max-height:220px; }
        .pickup-order-option { border-radius:10px; font-size:11px; }
        @media (max-width: 1100px) {
            #posForm { grid-template-columns:minmax(0,1fr) 320px; gap:15px; }
            .pos-product-grid { grid-template-columns:repeat(auto-fill,minmax(125px,1fr)); gap:10px; }
            .pos-product-card { min-height:175px; }
            .pos-product-card img, .pos-product-placeholder { height:95px; }
        }
        @media (max-width: 767px) {
            .pos-page { padding:10px 0 24px; }
            #posForm { display:block; }
            #posForm > #posCartPanel, #posForm > #posCheckoutFields, #posForm > .pos-total-row, #posForm > #submitSale { margin-top:12px; }
            #posForm > #posCartPanel { position:static; max-height:none; }
            .pos-layout > .col-lg-4 { display:block; margin-top:14px; }
            .pos-layout > .col-lg-4 .ibox { margin-bottom:14px; }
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

        /* The catalog and order are independent scroll columns. */
        #posForm { display:grid; grid-template-columns:minmax(0,1fr) 380px; gap:22px; align-items:start; }
        #posForm > .pos-catalog-column { grid-column:1; min-width:0; max-height:calc(100vh - 190px); overflow-y:auto; overflow-x:hidden; padding-right:4px; scrollbar-width:thin; }
        #posForm > .pos-order-column { display:flex; grid-column:2; min-width:0; flex-direction:column; gap:12px; position:sticky; top:15px; max-height:calc(100vh - 190px); overflow-y:auto; padding-right:4px; scrollbar-width:thin; }
        #posForm > .pos-catalog-column > .pos-mode-control { margin-bottom:16px; }
        #posForm > .pos-catalog-column > .sale-mode-panel { margin-bottom:0; }
        #posForm > .pos-order-column > #posCartPanel { position:static; max-height:none; overflow:visible; flex:0 0 auto; margin:0; }
        #posForm > .pos-order-column > #posCheckoutFields { flex:0 0 auto; margin:0; }
        #posForm > .pos-order-column > .pos-total-row { flex:0 0 auto; margin:0; }
        #posForm > .pos-order-column > #submitSale { flex:0 0 auto; margin:0; }
        #posForm > .pos-order-column #posCartPanel tbody tr { animation:pos-row-in .18s ease-out; }
        @keyframes pos-row-in { from { opacity:0; transform:translateY(-4px); } to { opacity:1; transform:none; } }
        @media (max-width: 1100px) and (min-width: 768px) {
            #posForm { grid-template-columns:minmax(0,1fr) 320px; gap:15px; }
        }
        @media (max-width: 767px) {
            #posForm { display:block; }
            #posForm > .pos-catalog-column, #posForm > .pos-order-column { max-height:none; overflow:visible; padding:0; position:static; }
            #posForm > .pos-order-column { display:flex; margin-top:12px; }
        }

        /* Final order-panel polish: only the item list scrolls. */
        #posForm > .pos-order-column { max-height:none; overflow:visible; position:sticky; top:15px; }
        #posForm > .pos-order-column > .pos-order-card,
        #posForm > .pos-order-column > #posCheckoutFields,
        #posForm > .pos-order-column > .pos-total-row,
        #posForm > .pos-order-column > .pos-submit-panel { border:1px solid #dce9e3; border-radius:14px; background:#fff; box-shadow:0 5px 16px rgba(23,59,49,.045); }
        #posForm > .pos-order-column > .pos-order-card { padding:0; overflow:hidden; }
        .pos-cart-heading { display:flex; align-items:center; justify-content:space-between; padding:15px 16px 12px; border-bottom:1px solid #e6efeb; }
        .pos-cart-heading strong, .pos-cart-heading span { display:block; }
        .pos-cart-heading strong { margin-top:3px; color:#173b31; font-size:16px; }
        .pos-order-kicker { color:#0a9a70; font-size:10px; font-weight:800; letter-spacing:.08em; text-transform:uppercase; }
        .pos-cart-count { display:grid !important; width:30px; height:30px; place-items:center; border-radius:9px; background:#e9f8f1; color:#07966c; }
        .pos-cart-list { max-height:clamp(190px, 34vh, 350px); overflow-y:auto; overflow-x:hidden; padding:8px 10px 8px; scrollbar-width:thin; scrollbar-color:#b8d5c8 transparent; }
        .pos-cart-list table { width:100%; min-width:0 !important; table-layout:fixed; margin:0; }
        .pos-cart-list th:nth-child(1), .pos-cart-list td:nth-child(1) { width:25%; }
        .pos-cart-list th:nth-child(2), .pos-cart-list td:nth-child(2) { width:22%; }
        .pos-cart-list th:nth-child(3), .pos-cart-list td:nth-child(3) { width:19%; }
        .pos-cart-list th:nth-child(4), .pos-cart-list td:nth-child(4) { width:23%; }
        .pos-cart-list th:nth-child(5), .pos-cart-list td:nth-child(5) { width:11%; }
        .pos-cart-list thead th { position:sticky; top:0; z-index:1; padding:8px 5px 10px; background:#fff; }
        .pos-cart-list tbody tr { border-bottom:1px solid #edf3ef; }
        .pos-cart-list tbody tr:nth-child(even) { background:#f6fbf8; }
        .pos-cart-list tbody tr:hover { background:#eaf8f2; }
        .pos-cart-list tbody td { padding:11px 5px; color:#536760; line-height:1.35; word-break:break-word; }
        .pos-cart-list tbody td:first-child { color:#285b4b; font-weight:800; }
        .pos-cart-list tbody td:nth-child(2) { color:#687a73; font-size:11px; }
        .pos-cart-list tbody td:nth-child(3) { color:#425950; }
        .pos-cart-list tbody td:nth-child(4) { color:#07845f; font-weight:800; }
        .pos-cart-list .pos-cart-quantity { width:100%; min-width:0; max-width:64px; }
        .pos-cart-list .btn-xs { width:100%; padding:5px 2px; color:#c4565f; background:#fff0f1; }
        #posForm > .pos-order-column > #posCheckoutFields { padding:15px 16px 4px; overflow:hidden; }
        #posForm > .pos-order-column > .pos-total-row { display:flex; align-items:center; justify-content:space-between; padding:15px 16px; }
        #posForm > .pos-order-column > .pos-total-row strong { color:#07845f; font-size:21px; }
        #posForm > .pos-order-column > .pos-submit-panel { padding:13px 14px 14px; }
        .pos-submit-summary { display:flex; align-items:center; justify-content:space-between; gap:8px; margin-bottom:10px; color:#527066; font-size:11px; }
        .pos-submit-summary small { color:#91a099; font-size:10px; }
        #posForm > .pos-order-column > .pos-submit-panel #submitSale { min-height:48px; margin:0; border:0; border-radius:10px; background:#079f72; box-shadow:0 7px 15px rgba(7,159,114,.18); font-size:14px; font-weight:800; }
        #posForm > .pos-order-column > .pos-submit-panel #submitSale:hover { background:#078b65; }
        #posForm #submitSale.is-submitting { cursor:wait; opacity:.82; }
        #posForm #submitSale .pos-submit-spinner { margin-right:7px; animation:pos-submit-spin .8s linear infinite; }
        @keyframes pos-submit-spin { to { transform:rotate(360deg); } }
        @media (max-width:767px) {
            #posForm > .pos-order-column { position:static; }
            .pos-cart-list { max-height:280px; }
            .pos-submit-summary { display:none; }
        }

        /* Checkout stays below the catalog; the order card remains a compact, independent panel. */
        #posForm { grid-template-columns:minmax(0,1fr) 380px; grid-template-areas:"catalog order" "payment order"; align-items:start; }
        #posForm > .pos-catalog-column { grid-area:catalog; max-height:none; overflow:visible; padding:0; }
        #posForm > .pos-order-column { grid-area:order; align-self:start; position:sticky; top:15px; }
        #posForm > .pos-payment-column { display:flex; grid-area:payment; min-width:0; flex-direction:column; gap:12px; margin-top:14px; }
        #posForm > .pos-catalog-column > .sale-mode-panel { max-height:clamp(240px, 36vh, 390px); overflow-y:auto; overflow-x:hidden; scrollbar-width:thin; scrollbar-color:#b8d5c8 transparent; }
        #posForm > .pos-payment-column > #posCheckoutFields { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:0 16px; margin:0; padding:15px 16px 3px; border:1px solid #dce9e3; border-radius:14px; background:#fff; box-shadow:0 5px 16px rgba(23,59,49,.045); }
        #posForm > .pos-payment-column > #posCheckoutFields > .form-group { width:auto; float:none; padding:0; margin:0 0 12px; }
        #posForm > .pos-payment-column > #posCheckoutFields > .pos-customer-section { grid-column:1 / -1; }
        #posForm > .pos-payment-column > #posCheckoutFields .form-control { height:39px; }
        #posForm > .pos-payment-column > #posCheckoutFields .customer-mode-switch { margin-bottom:0; }
        #posForm > .pos-payment-column > .pos-total-row { margin:0; }
        #posForm > .pos-payment-column > .pos-submit-panel { margin:0; }
        @media (max-width:1100px) and (min-width:768px) {
            #posForm { grid-template-columns:minmax(0,1fr) 320px; }
        }
        @media (max-width:767px) {
            #posForm { display:block; }
            #posForm > .pos-catalog-column, #posForm > .pos-order-column, #posForm > .pos-payment-column { display:flex; max-height:none; overflow:visible; position:static; padding:0; }
            #posForm > .pos-catalog-column > .sale-mode-panel { max-height:330px; }
            #posForm > .pos-order-column, #posForm > .pos-payment-column { margin-top:12px; }
            #posForm > .pos-payment-column > #posCheckoutFields { display:grid; grid-template-columns:1fr 1fr; gap:0 12px; }
            #posForm > .pos-payment-column > #posCheckoutFields > .pos-customer-section { grid-column:1 / -1; }
            #posForm > .pos-payment-column > #posCheckoutFields > #cashReceivedGroup { grid-column:1; }
            .pos-cart-list th:nth-child(2), .pos-cart-list td:nth-child(2) { display:table-cell !important; }
        }

        /* Equal list heights and compact checkout below the order list. */
        #posForm { grid-template-areas:"catalog order" ". payment"; }
        #posForm > .pos-catalog-column { grid-row:auto; }
        #posForm > .pos-catalog-column > .sale-mode-panel,
        #posForm > .pos-order-column > .pos-order-card { height:clamp(300px, 44vh, 470px); max-height:none; }
        #posForm > .pos-catalog-column > .sale-mode-panel { display:flex; flex-direction:column; overflow:hidden; }
        #posForm > .pos-catalog-column > .sale-mode-panel > .pos-panel-heading { flex:0 0 auto; }
        #posProductPicker, #posIngredientPicker { min-height:0; overflow-y:auto; overflow-x:hidden; scrollbar-width:thin; scrollbar-color:#b8d5c8 transparent; }
        #posProductPicker { flex:1 1 auto; }
        #posIngredientPicker { flex:1 1 auto; }
        #posForm > .pos-order-column > .pos-order-card { display:flex; flex-direction:column; }
        #posForm > .pos-order-column > .pos-order-card .pos-cart-list { height:auto; max-height:none; flex:1 1 auto; }
        #posForm > .pos-payment-column { grid-area:payment; align-self:start; margin-top:12px; }
        #posForm > .pos-payment-column > #posCheckoutFields { grid-template-columns:repeat(2,minmax(0,1fr)); }
        #posForm > .pos-payment-column > #posCheckoutFields > #directPaymentFields { grid-column:1 / -1; }
        .payment-method-buttons, .discount-type-buttons { display:flex; flex-wrap:wrap; gap:6px; }
        .payment-method-buttons button, .discount-type-buttons button { display:inline-flex; min-height:36px; align-items:center; justify-content:center; gap:5px; padding:7px 11px; border:1px solid #dce9e3; border-radius:8px; background:#fff; color:#5e7169; font-size:11px; font-weight:600; }
        .payment-method-buttons button i { color:#6c9b87; font-size:12px; }
        .payment-method-buttons button.is-active, .discount-type-buttons button.is-active { border-color:#079f72; background:#e9f8f1; color:#087f5b; box-shadow:inset 0 0 0 1px #079f72; }
        .payment-method-buttons button.is-active i { color:#079f72; }
        .discount-type-buttons { margin-bottom:6px; }
        .discount-type-buttons button { min-width:48px; }
        #posForm > .pos-payment-column > #posCheckoutFields #discountGroup .form-control { margin-top:0 !important; }
        #posForm > .pos-payment-column > #posCheckoutFields #cashReceivedGroup { align-self:start; }
        @media (max-width:767px) {
            #posForm > .pos-catalog-column { display:flex; grid-row:auto; }
            #posForm > .pos-catalog-column > .sale-mode-panel,
            #posForm > .pos-order-column > .pos-order-card { height:330px; }
            #posForm > .pos-payment-column { display:flex; grid-area:auto; }
            #posForm > .pos-payment-column > #posCheckoutFields { grid-template-columns:1fr 1fr; }
            #posForm > .pos-payment-column > #posCheckoutFields > #directPaymentFields { grid-column:1 / -1; }
        }

        /* POS already identifies the current screen; keep the workspace compact. */
        .pos-layout > .col-lg-8 > .ibox > .ibox-title { display:none !important; }
        .pos-layout > .col-lg-8 > .ibox > .ibox-content { border-top:1px solid #e5eee9; border-radius:16px; padding-top:18px; }
        .pos-catalog-column > .sale-mode-panel[hidden] { display:none !important; }
        .pos-catalog-column > .sale-mode-panel:not([hidden]) { display:flex; }

        /* Final desktop composition: catalog/payment left, order/customer right. */
        #posForm { grid-template-areas:"catalog order" "payment order"; }
        #posForm > .pos-catalog-column { grid-area:catalog; }
        #posForm > .pos-order-column { grid-area:order; grid-row:1 / span 2; }
        #posForm > .pos-payment-column { display:grid; grid-area:payment; grid-template-columns:1fr minmax(245px,330px); gap:12px; align-items:stretch; }
        #posForm > .pos-payment-column > #posCheckoutFields { grid-column:1 / -1; }
        #posForm > .pos-payment-column > .pos-total-row { grid-column:1; align-self:stretch; }
        #posForm > .pos-payment-column > .pos-submit-panel { grid-column:2; align-self:stretch; }
        #posForm > .pos-order-column > .pos-customer-card { flex:0 0 auto; padding:14px 16px; border:1px solid #dce9e3; border-radius:14px; background:#fff; box-shadow:0 5px 16px rgba(23,59,49,.045); }
        .pos-customer-card-heading { display:flex; align-items:center; justify-content:space-between; margin-bottom:9px; color:#536d62; font-size:11px; font-weight:800; }
        .pos-customer-card-heading small { color:#99aaa2; font-size:10px; font-weight:400; }
        .pos-customer-card .customer-mode-switch { margin-bottom:0; }
        .pos-customer-card .customer-mode-switch button { min-height:35px; padding:7px 11px; font-size:11px; }
        #posForm > .pos-payment-column > #posCheckoutFields { grid-template-columns:minmax(340px,2fr) minmax(145px,1fr) minmax(145px,1fr); }
        #posForm > .pos-payment-column > #posCheckoutFields > #directPaymentFields { grid-column:auto; }
        #posForm > .pos-payment-column > #posCheckoutFields > #discountGroup,
        #posForm > .pos-payment-column > #posCheckoutFields > #cashReceivedGroup { align-self:start; }
        #posForm > .pos-payment-column > .pos-submit-panel .pos-submit-summary { display:none; }
        #posForm > .pos-payment-column > .pos-submit-panel #submitSale { height:100%; min-height:50px; }
        @media (max-width:1199px) and (min-width:768px) {
            #posForm > .pos-payment-column { display:flex; }
            #posForm > .pos-payment-column > #posCheckoutFields { display:grid; grid-template-columns:1fr 1fr; }
            #posForm > .pos-payment-column > #posCheckoutFields > #directPaymentFields { grid-column:1 / -1; }
            #posForm > .pos-payment-column > .pos-total-row,
            #posForm > .pos-payment-column > .pos-submit-panel { grid-column:auto; }
        }
        @media (max-width:767px) {
            #posForm { display:block; }
            #posForm > .pos-catalog-column, #posForm > .pos-order-column, #posForm > .pos-payment-column { grid-area:auto; grid-row:auto; }
            #posForm > .pos-payment-column { display:flex; }
            #posForm > .pos-payment-column > #posCheckoutFields { display:grid; grid-template-columns:1fr 1fr; }
            #posForm > .pos-payment-column > #posCheckoutFields > #directPaymentFields { grid-column:1 / -1; }
            #posForm > .pos-payment-column > .pos-total-row,
            #posForm > .pos-payment-column > .pos-submit-panel { grid-column:auto; }
        }

        /* Desktop POS workspace: all three work areas stay on one horizontal row. */
        @media (min-width:1100px) {
            #posForm { grid-template-columns:minmax(500px,1.75fr) minmax(285px,.92fr) minmax(270px,.84fr); grid-template-areas:"catalog order payment"; gap:14px; align-items:start; }
            #posForm > .pos-catalog-column { grid-area:catalog; grid-row:auto; }
            #posForm > .pos-order-column { grid-area:order; grid-row:auto; }
            #posForm > .pos-payment-column { display:flex; grid-area:payment; height:clamp(300px, 44vh, 470px); flex-direction:column; gap:10px; }
            #posForm > .pos-payment-column > #posCheckoutFields { display:flex; min-height:0; flex:1 1 auto; flex-direction:column; gap:0; padding:14px; }
            #posForm > .pos-payment-column > #posCheckoutFields > .form-group,
            #posForm > .pos-payment-column > #posCheckoutFields > #directPaymentFields { width:auto; margin-bottom:10px; }
            #posForm > .pos-payment-column > #posCheckoutFields > #directPaymentFields { order:1; }
            #posForm > .pos-payment-column > #posCheckoutFields > #discountGroup { order:2; }
            #posForm > .pos-payment-column > #posCheckoutFields > #cashReceivedGroup { order:3; }
            #posForm > .pos-payment-column > .pos-total-row { flex:0 0 auto; }
            #posForm > .pos-payment-column > .pos-submit-panel { flex:0 0 auto; }
        }
        @media (max-width:1099px) and (min-width:768px) {
            #posForm { grid-template-columns:minmax(0,1fr) 320px; grid-template-areas:"catalog order" "payment order"; }
            #posForm > .pos-catalog-column { grid-area:catalog; }
            #posForm > .pos-order-column { grid-area:order; grid-row:1 / span 2; }
            #posForm > .pos-payment-column { grid-area:payment; }
        }

        /* Checkout controls: one compact horizontal row below the catalog. */
        @media (min-width:768px) {
            #posForm { grid-template-columns:minmax(0,1fr) 380px; grid-template-areas:"catalog order" "payment order"; gap:14px; }
            #posForm > .pos-catalog-column { grid-area:catalog; grid-row:auto; }
            #posForm > .pos-order-column { grid-area:order; grid-row:1 / span 2; }
            #posForm > .pos-payment-column { display:grid; grid-area:payment; height:auto; grid-template-columns:minmax(0,1fr) minmax(220px,280px); gap:10px; }
            #posForm > .pos-payment-column > #posCheckoutFields { display:grid; grid-column:1 / -1; grid-template-columns:minmax(280px,2fr) minmax(140px,1fr) minmax(140px,1fr); gap:0 12px; padding:12px 14px 2px; }
            #posForm > .pos-payment-column > #posCheckoutFields > #directPaymentFields { grid-column:auto; }
            #posForm > .pos-payment-column > #posCheckoutFields > #discountGroup,
            #posForm > .pos-payment-column > #posCheckoutFields > #cashReceivedGroup { align-self:start; }
            #posForm > .pos-payment-column > .pos-total-row { grid-column:1; align-self:stretch; }
            #posForm > .pos-payment-column > .pos-submit-panel { grid-column:2; align-self:stretch; }
            #posForm > .pos-payment-column > .pos-submit-panel .pos-submit-summary { display:none; }
            #posForm > .pos-payment-column > .pos-submit-panel #submitSale { height:100%; min-height:52px; }
        }
        @media (max-width:999px) and (min-width:768px) {
            #posForm { grid-template-columns:minmax(0,1fr) 320px; }
            #posForm > .pos-payment-column { display:flex; }
            #posForm > .pos-payment-column > #posCheckoutFields { display:grid; grid-template-columns:1fr 1fr; }
            #posForm > .pos-payment-column > #posCheckoutFields > #directPaymentFields { grid-column:1 / -1; }
            #posForm > .pos-payment-column > .pos-total-row,
            #posForm > .pos-payment-column > .pos-submit-panel { grid-column:auto; }
        }

        /* Force the checkout controls into one predictable horizontal line. */
        @media (min-width:1000px) {
            #posForm > .pos-payment-column > #posCheckoutFields { display:flex !important; flex-wrap:nowrap; align-items:flex-end; gap:12px; }
            #posForm > .pos-payment-column > #posCheckoutFields > #directPaymentFields { flex:1.7 1 0; width:auto; min-width:300px; }
            #posForm > .pos-payment-column > #posCheckoutFields > #discountGroup { flex:0 1 185px; width:185px; min-width:155px; }
            #posForm > .pos-payment-column > #posCheckoutFields > #cashReceivedGroup { flex:0 1 185px; width:185px; min-width:155px; }
            #posForm > .pos-payment-column > #posCheckoutFields > .form-group { float:none; margin-bottom:10px; padding:0; }
            #posForm > .pos-payment-column > #posCheckoutFields .payment-method-buttons { flex-wrap:nowrap; gap:4px; }
            #posForm > .pos-payment-column > #posCheckoutFields .payment-method-buttons button { min-width:0; flex:1 1 0; padding:6px 4px; font-size:10px; white-space:nowrap; }
            #posForm > .pos-payment-column > #posCheckoutFields .payment-method-buttons button i { font-size:10px; }
            #posForm > .pos-payment-column > #posCheckoutFields .discount-type-buttons { flex-wrap:nowrap; }
        }

        /* Remove inherited grid stretching from the checkout card. */
        @media (min-width:768px) {
            #posForm > .pos-payment-column { display:flex !important; height:auto !important; min-height:0 !important; flex-direction:column; }
            #posForm > .pos-payment-column > #posCheckoutFields { display:flex !important; height:auto !important; min-height:0 !important; flex:none !important; flex-wrap:nowrap !important; align-items:flex-end; gap:12px; }
            #posForm > .pos-payment-column > #posCheckoutFields > #directPaymentFields { order:1 !important; flex:1.7 1 0; width:auto; min-width:300px; }
            #posForm > .pos-payment-column > #posCheckoutFields > #discountGroup { order:2 !important; flex:0 1 185px; width:185px; min-width:155px; }
            #posForm > .pos-payment-column > #posCheckoutFields > #cashReceivedGroup { order:3 !important; flex:0 1 185px; width:185px; min-width:155px; }
            #posForm > .pos-payment-column > #posCheckoutFields > .form-group { float:none; margin:0 0 10px; padding:0; }
            #posForm > .pos-payment-column > .pos-total-row { flex:none; }
            #posForm > .pos-payment-column > .pos-submit-panel { flex:none; }
        }

        /* Last-resort reset: checkout must size to its contents, never to the workspace height. */
        #posForm > .pos-payment-column { display:flex !important; height:auto !important; min-height:0 !important; max-height:none !important; flex-direction:column !important; }
        #posForm > .pos-payment-column > #posCheckoutFields { display:flex !important; height:auto !important; min-height:0 !important; max-height:none !important; flex:none !important; flex-direction:row !important; flex-wrap:nowrap !important; align-items:flex-end !important; gap:10px !important; }
        #posForm > .pos-payment-column > #posCheckoutFields > #directPaymentFields { order:1 !important; flex:1 1 0 !important; width:auto !important; min-width:0 !important; float:none !important; }
        #posForm > .pos-payment-column > #posCheckoutFields > #discountGroup { order:2 !important; flex:0 1 180px !important; width:180px !important; min-width:0 !important; float:none !important; }
        #posForm > .pos-payment-column > #posCheckoutFields > #cashReceivedGroup { order:3 !important; flex:0 1 180px !important; width:180px !important; min-width:0 !important; float:none !important; }
        #posForm > .pos-payment-column > #posCheckoutFields > .form-group { margin:0 0 10px !important; padding:0 !important; }
        #posForm > .pos-payment-column > .pos-total-row { height:auto !important; min-height:50px; flex:none !important; }
        #posForm > .pos-payment-column > .pos-submit-panel { height:auto !important; min-height:50px; flex:none !important; }
        @media (max-width:600px) {
            #posForm > .pos-payment-column > #posCheckoutFields { flex-wrap:wrap !important; }
            #posForm > .pos-payment-column > #posCheckoutFields > #directPaymentFields { flex:1 1 100% !important; }
            #posForm > .pos-payment-column > #posCheckoutFields > #discountGroup,
            #posForm > .pos-payment-column > #posCheckoutFields > #cashReceivedGroup { flex:1 1 calc(50% - 5px) !important; width:auto !important; }
        }

        /* Final checkout arrangement: payment left, transaction summary right. */
        @media (min-width:768px) {
            #posForm > .pos-order-column { display:flex !important; height:auto !important; flex-direction:column !important; gap:10px !important; }
            #posForm > .pos-order-column > .pos-order-summary { display:flex; flex-direction:column; gap:10px; }
            #posForm > .pos-order-column > .pos-order-summary > .pos-total-row,
            #posForm > .pos-order-column > .pos-order-summary > .pos-submit-panel { width:100%; margin:0; }
            #posForm > .pos-order-column > .pos-order-summary > .pos-total-row { min-height:58px; padding:15px 18px !important; border:1px solid #dce9e3; border-radius:14px; background:#fff; box-shadow:0 5px 16px rgba(23,59,49,.045); }
            #posForm > .pos-order-column > .pos-order-summary > .pos-submit-panel { padding:0; border:0; background:transparent; box-shadow:none; }
            #posForm > .pos-order-column > .pos-order-summary #submitSale { min-height:52px; margin:0; }
            #posForm > .pos-payment-column { display:block !important; height:auto !important; min-height:0 !important; }
            #posForm > .pos-payment-column > #posCheckoutFields { display:grid !important; grid-template-columns:1fr 1fr !important; grid-template-rows:auto auto !important; align-items:start !important; gap:0 12px !important; height:auto !important; min-height:0 !important; padding:14px !important; }
            #posForm > .pos-payment-column > #posCheckoutFields > #directPaymentFields { grid-column:1 / -1 !important; grid-row:1 !important; width:auto !important; min-width:0 !important; }
            #posForm > .pos-payment-column > #posCheckoutFields > #discountGroup { grid-column:1 !important; grid-row:2 !important; width:auto !important; min-width:0 !important; }
            #posForm > .pos-payment-column > #posCheckoutFields > #cashReceivedGroup { grid-column:2 !important; grid-row:2 !important; width:auto !important; min-width:0 !important; }
            #posForm > .pos-payment-column > #posCheckoutFields > .form-group { margin:0 0 10px !important; }
            #posForm > .pos-payment-column > #posCheckoutFields .payment-method-buttons { flex-wrap:nowrap; }
            #posForm > .pos-payment-column > #posCheckoutFields .payment-method-buttons button { flex:1 1 0; min-width:0; padding-left:5px; padding-right:5px; }
            #posForm > .pos-payment-column > #posCheckoutFields #amountReceived { height:58px; color:#087f5b; font-size:21px; font-weight:800; letter-spacing:.02em; }
            #posForm > .pos-payment-column > #posCheckoutFields #cashReceivedGroup label { color:#087f5b; font-weight:800; }
            #posForm > .pos-payment-column > #posCheckoutFields #amountReceived { height:81px !important; font-size:26px; }
        }
        @media (max-width:767px) {
            #posForm > .pos-order-column > .pos-order-summary { display:flex; flex-direction:column; gap:10px; }
            #posForm > .pos-payment-column > #posCheckoutFields { display:grid !important; grid-template-columns:1fr !important; gap:0 !important; }
            #posForm > .pos-payment-column > #posCheckoutFields > #directPaymentFields,
            #posForm > .pos-payment-column > #posCheckoutFields > #discountGroup,
            #posForm > .pos-payment-column > #posCheckoutFields > #cashReceivedGroup { grid-column:1 !important; grid-row:auto !important; }
            #posForm > .pos-payment-column > #posCheckoutFields #amountReceived { height:54px; color:#087f5b; font-size:20px; font-weight:800; }
        }

        /* Keep the left checkout flow independent from the expandable customer form. */
        @media (min-width:768px) {
            #posForm { display:block !important; position:relative; }
            #posForm > .pos-catalog-column { width:calc(100% - 394px); grid-area:auto !important; grid-row:auto !important; }
            #posForm > .pos-order-column { position:absolute !important; top:0; right:0; width:380px; max-width:calc(100% - 394px); grid-area:auto !important; grid-row:auto !important; }
            #posForm > .pos-payment-column { width:calc(100% - 394px); margin-top:14px !important; grid-area:auto !important; }
        }
        @media (max-width:1099px) and (min-width:768px) {
            #posForm > .pos-catalog-column { width:calc(100% - 334px); }
            #posForm > .pos-order-column { width:320px; max-width:calc(100% - 334px); }
            #posForm > .pos-payment-column { width:calc(100% - 334px); }
        }
        @media (max-width:767px) {
            #posForm { display:block !important; position:static; }
            #posForm > .pos-catalog-column, #posForm > .pos-order-column, #posForm > .pos-payment-column { width:100%; max-width:none; position:static !important; }
        }

        /* Compact action and payment emphasis. */
        #posForm .pos-cart-list .btn-xs { display:inline-grid; width:28px; height:28px; min-width:28px; padding:0; place-items:center; border:0; border-radius:6px; color:#d25560; background:#fff0f1; font-size:12px; }
        #posForm .pos-cart-list .btn-xs:hover { color:#b52f3c; background:#ffe0e3; }
        #posForm .pos-cart-list .btn-xs .fa { margin:0; }
        #posForm .pos-order-summary .pos-total-row strong { color:#c0394b !important; }
        #posForm #amountReceived { border-color:#e6c85c; background:#fffbea; color:#b77900 !important; caret-color:#b77900; font-weight:800; }
        #posForm #cashReceivedGroup label { color:#a66d00 !important; font-weight:800; }
        #posForm .pos-section-label { display:none !important; }
        #posForm .pos-mode-control { margin-top:0; }
        @media (min-width:768px) {
            #posForm > .pos-catalog-column > .sale-mode-panel,
            #posForm > .pos-order-column > .pos-order-card { height:clamp(320px, calc(44vh + 20px), 490px); }
            #posForm > .pos-order-column > .pos-customer-card { min-height:68px; padding:8px 12px; }
            #posForm > .pos-order-column > .pos-customer-card .pos-customer-card-heading { margin-bottom:4px; line-height:1.1; }
            #posForm > .pos-order-column > .pos-customer-card .customer-mode-switch button { min-height:30px; padding:5px 10px; }
            #posForm > .pos-order-column > .pos-customer-card:has(#posExistingCustomerPanel:not([hidden])),
            #posForm > .pos-order-column > .pos-customer-card:has(#posNewCustomerPanel:not([hidden])) { height:auto; }
        }

        /* Contained two-column shell: the expandable customer card cannot escape the POS frame. */
        @media (min-width:768px) {
            #posForm { display:grid !important; grid-template-columns:minmax(0,1fr) 380px !important; grid-template-areas:"left order" !important; gap:14px !important; align-items:start !important; position:static !important; width:100% !important; max-width:100% !important; }
            #posForm > .pos-left-column { display:flex; grid-area:left; min-width:0; flex-direction:column; gap:14px; }
            #posForm > .pos-left-column > .pos-catalog-column { width:100% !important; min-width:0; }
            #posForm > .pos-left-column > .pos-catalog-column > .sale-mode-panel { height:clamp(320px, calc(44vh + 20px), 490px); max-height:none; }
            #posForm > .pos-left-column > .pos-payment-column { display:block !important; width:100% !important; height:auto !important; min-height:0; margin:0 !important; }
            #posForm > .pos-left-column > .pos-payment-column > #posCheckoutFields { display:grid !important; grid-template-columns:1fr 1fr !important; grid-template-rows:auto auto !important; gap:0 12px !important; height:auto !important; min-height:0 !important; padding:14px !important; }
            #posForm > .pos-left-column > .pos-payment-column > #posCheckoutFields > #directPaymentFields { grid-column:1 / -1 !important; grid-row:1 !important; width:auto !important; min-width:0 !important; }
            #posForm > .pos-left-column > .pos-payment-column > #posCheckoutFields > #discountGroup { grid-column:1 !important; grid-row:2 !important; width:auto !important; min-width:0 !important; }
            #posForm > .pos-left-column > .pos-payment-column > #posCheckoutFields > #cashReceivedGroup { grid-column:2 !important; grid-row:2 !important; width:auto !important; min-width:0 !important; }
            #posForm > .pos-order-column { display:flex !important; grid-area:order; grid-row:auto !important; position:static !important; width:100% !important; max-width:none !important; min-width:0; flex-direction:column; }
        }
        @media (max-width:1099px) and (min-width:768px) {
            #posForm { grid-template-columns:minmax(0,1fr) 320px !important; }
        }
        @media (max-width:767px) {
            #posForm { display:flex !important; width:100% !important; flex-direction:column; }
            #posForm > .pos-left-column { display:flex; width:100%; flex-direction:column; gap:12px; order:1; }
            #posForm > .pos-order-column { display:flex !important; width:100%; max-width:none; position:static !important; order:2; }
            #posForm > .pos-left-column > .pos-catalog-column,
            #posForm > .pos-left-column > .pos-payment-column { width:100% !important; }
        }

        /* Preserve the approved payment UI after moving it into the left column. */
        #posForm > .pos-left-column > .pos-payment-column > #posCheckoutFields { border:1px solid #dce9e3 !important; border-radius:14px; background:#fff; box-shadow:0 5px 16px rgba(23,59,49,.045); }
        @media (min-width:768px) {
            #posForm > .pos-left-column > .pos-payment-column > #posCheckoutFields #amountReceived { height:81px !important; color:#b77900 !important; background:#fffbea; border-color:#e6c85c; font-size:26px; font-weight:800; }
            #posForm > .pos-left-column > .pos-payment-column > #posCheckoutFields #cashReceivedGroup label { color:#a66d00 !important; font-weight:800; }
        }
        @media (max-width:767px) {
            #posForm > .pos-left-column > .pos-payment-column > #posCheckoutFields #amountReceived { height:54px !important; color:#b77900 !important; background:#fffbea; border-color:#e6c85c; font-size:20px; font-weight:800; }
        }
        #posForm [data-money-display-for="amountReceived"] { height:81px !important; color:#b77900 !important; background:#fffbea; border-color:#e6c85c; font-size:26px; font-weight:800; }
        @media (max-width:767px) {
            #posForm [data-money-display-for="amountReceived"] { height:54px !important; font-size:20px; }
        }
        @media (min-width:768px) {
            #posForm > .pos-left-column > .pos-catalog-column > .sale-mode-panel,
            #posForm > .pos-order-column > .pos-order-card { height:clamp(360px, 50vh, 540px); }
            #posForm > .pos-order-column { align-self:stretch; height:100%; min-height:100%; }
            #posForm > .pos-order-column > .pos-order-summary { margin-top:auto; }
        }

        /* Viewport-safe shell: left column fills the remaining width, right rail stays inside it. */
        .pos-layout,
        .pos-layout > .col-lg-8,
        .pos-layout > .col-lg-8 > .ibox,
        .pos-layout > .col-lg-8 > .ibox > .ibox-content { box-sizing:border-box; width:100%; max-width:100%; }
        @media (min-width:768px) {
            #posForm { display:flex !important; width:100% !important; max-width:100% !important; box-sizing:border-box; flex-direction:row !important; align-items:stretch !important; gap:14px !important; overflow:visible; }
            #posForm > .pos-left-column { display:flex !important; width:auto !important; min-width:0 !important; flex:1 1 auto !important; flex-direction:column; gap:14px; }
            #posForm > .pos-order-column { display:flex !important; width:380px !important; max-width:380px !important; min-width:380px !important; flex:0 0 380px !important; position:static !important; grid-area:auto !important; grid-row:auto !important; align-self:stretch !important; }
            #posForm > .pos-left-column > .pos-catalog-column,
            #posForm > .pos-left-column > .pos-payment-column { width:100% !important; max-width:100% !important; }
        }
        @media (max-width:1099px) and (min-width:768px) {
            #posForm > .pos-order-column { width:320px !important; max-width:320px !important; min-width:320px !important; flex-basis:320px !important; }
        }
        @media (max-width:767px) {
            #posForm { display:flex !important; width:100% !important; max-width:100% !important; flex-direction:column !important; }
            #posForm > .pos-left-column { width:100% !important; flex:none !important; }
            #posForm > .pos-order-column { width:100% !important; max-width:none !important; min-width:0 !important; flex:none !important; }
        }

        /* Keep all catalog modes aligned and prevent ingredient/custom content from drifting right. */
        @media (min-width:768px) {
            #posForm { min-width:0 !important; overflow-x:hidden; }
            #posForm > .pos-left-column { width:calc(100% - 394px) !important; max-width:calc(100% - 394px) !important; flex:0 0 calc(100% - 394px) !important; }
            #posForm > .pos-order-column { flex:0 0 380px !important; }
            #posForm > .pos-left-column > .pos-catalog-column,
            #posForm > .pos-left-column > .pos-catalog-column > .sale-mode-panel { width:100% !important; max-width:100% !important; box-sizing:border-box; }
            #posForm > .pos-left-column > .pos-catalog-column > #ingredientSalePanel:not([hidden]),
            #posForm > .pos-left-column > .pos-catalog-column > #customOrderPanel:not([hidden]) { display:block !important; overflow-y:auto; overflow-x:hidden; }
            #posForm > .pos-left-column > .pos-catalog-column > #ingredientSalePanel .pos-panel-heading,
            #posForm > .pos-left-column > .pos-catalog-column > #customOrderPanel .pos-panel-heading { display:block; width:100%; margin-bottom:12px; }
            #posForm > .pos-left-column > .pos-catalog-column > #ingredientSalePanel .ingredient-order-controls { display:grid; grid-template-columns:160px 180px; width:100%; align-items:center; margin-bottom:12px; }
            #posForm > .pos-left-column > .pos-catalog-column > #ingredientSalePanel .ingredient-search { display:block; width:100%; margin-bottom:10px; }
            #posForm > .pos-left-column > .pos-catalog-column > #ingredientSalePanel #posIngredientPicker { display:grid !important; width:100%; height:260px; max-height:none; grid-template-columns:repeat(auto-fill,minmax(145px,1fr)); align-content:start; overflow-y:auto; overflow-x:hidden; }
            #posForm > .pos-left-column > .pos-catalog-column > #customOrderPanel .row { display:grid; grid-template-columns:1fr 1fr; gap:0 14px; width:100%; margin:0; }
            #posForm > .pos-left-column > .pos-catalog-column > #customOrderPanel .row > .form-group { width:auto; float:none; padding:0; margin:0 0 12px; }
            #posForm > .pos-left-column > .pos-catalog-column > #customOrderPanel .row > .col-sm-4 { grid-column:1; }
            #posForm > .pos-left-column > .pos-catalog-column > #customOrderPanel .row > .col-sm-8 { grid-column:2; }
            #posForm > .pos-left-column > .pos-catalog-column > #customOrderPanel .row > .col-sm-12 { grid-column:1 / -1; }
            #posForm > .pos-left-column > .pos-catalog-column > #customOrderPanel #addCustomItem { display:block; width:100%; min-height:44px; height:auto; flex:none; }
        }
        @media (max-width:1099px) and (min-width:768px) {
            #posForm > .pos-left-column { width:calc(100% - 334px) !important; max-width:calc(100% - 334px) !important; flex-basis:calc(100% - 334px) !important; }
            #posForm > .pos-order-column { flex-basis:320px !important; }
        }

        @media (min-width:768px) {
            #posForm { width:calc(100vw - 50px) !important; max-width:calc(100vw - 50px) !important; min-width:0 !important; margin-right:0; box-sizing:border-box; }
            #posForm > .pos-left-column { min-width:0 !important; overflow:hidden; }
            #posForm > .pos-order-column { min-width:380px; max-width:380px; }
            #posForm > .pos-left-column > .pos-payment-column,
            #posForm > .pos-left-column > .pos-payment-column > #posCheckoutFields { width:100% !important; max-width:100% !important; box-sizing:border-box; }
        }
        @media (max-width:1099px) and (min-width:768px) {
            #posForm > .pos-order-column { min-width:320px; max-width:320px; }
        }

        /* Use the available row width proportionally; no fixed rail can overflow the viewport. */
        @media (min-width:768px) {
            #posForm { width:100% !important; max-width:100% !important; min-width:0 !important; }
            #posForm > .pos-left-column { width:calc(74% - 7px) !important; max-width:calc(74% - 7px) !important; min-width:0 !important; flex:0 0 calc(74% - 7px) !important; }
            #posForm > .pos-order-column { width:calc(26% - 7px) !important; max-width:calc(26% - 7px) !important; min-width:0 !important; flex:0 0 calc(26% - 7px) !important; }
            #posForm > .pos-left-column > .pos-catalog-column,
            #posForm > .pos-left-column > .pos-payment-column { width:100% !important; max-width:100% !important; min-width:0 !important; }
        }
        @media (max-width:1099px) and (min-width:768px) {
            #posForm > .pos-left-column { width:calc(72% - 7px) !important; max-width:calc(72% - 7px) !important; flex-basis:calc(72% - 7px) !important; }
            #posForm > .pos-order-column { width:calc(28% - 7px) !important; max-width:calc(28% - 7px) !important; flex-basis:calc(28% - 7px) !important; }
        }

        @media (min-width:768px) {
            #posForm > .pos-left-column > .pos-payment-column { width:100% !important; max-width:100% !important; margin:0 !important; padding:0 !important; box-sizing:border-box; }
            #posForm > .pos-left-column > .pos-payment-column > #posCheckoutFields { width:100% !important; max-width:100% !important; margin:0 !important; box-sizing:border-box; }
        }

        /* Custom order: stable field positions, regardless of Bootstrap column floats. */
        #posForm #customOrderPanel .pos-panel-heading strong,
        #posForm #customOrderPanel .pos-panel-heading small { display:block; }
        #posForm #customOrderPanel .pos-panel-heading small { margin-top:4px; }
        @media (min-width:768px) {
            #posForm #customOrderPanel .row { display:grid !important; grid-template-columns:minmax(0,1fr) minmax(0,1fr); grid-template-rows:auto auto auto; gap:0 14px; }
            #posForm #customOrderPanel .row > .form-group { width:auto !important; float:none !important; margin:0 0 12px; padding:0 !important; }
            #posForm #customOrderPanel .row > .col-sm-6:nth-child(1) { grid-column:1; grid-row:1; }
            #posForm #customOrderPanel .row > .col-sm-6:nth-child(2) { grid-column:2; grid-row:1; }
            #posForm #customOrderPanel .row > .col-sm-4 { grid-column:1; grid-row:2; }
            #posForm #customOrderPanel .row > .col-sm-8 { grid-column:2; grid-row:2; }
            #posForm #customOrderPanel .row > .col-sm-12 { grid-column:1 / -1; grid-row:3; }
        }

        @media (max-width:767px) {
            .pos-layout > .col-lg-8 { padding:0; }
            .pos-layout > .col-lg-8 > .ibox > .ibox-content { padding:12px !important; }
            #posForm { display:flex !important; width:100% !important; max-width:100% !important; flex-direction:column !important; gap:12px; }
            #posForm > .pos-left-column { display:flex !important; width:100% !important; min-width:0; flex:none !important; flex-direction:column; gap:12px; }
            #posForm > .pos-left-column > .pos-catalog-column,
            #posForm > .pos-left-column > .pos-payment-column,
            #posForm > .pos-order-column { width:100% !important; max-width:none !important; min-width:0 !important; position:static !important; }
            #posForm > .pos-left-column > .pos-catalog-column > .sale-mode-panel:not([hidden]) {
                display:block !important;
                height:auto !important;
                min-height:0 !important;
                max-height:none !important;
                overflow:visible !important;
            }
            #posForm #posProductPicker,
            #posForm #posIngredientPicker {
                height:auto !important;
                max-height:none !important;
                min-height:0 !important;
                overflow:visible !important;
            }
            #posForm .pos-mobile-next {
                display:flex !important;
                position:static !important;
                width:100% !important;
                height:auto !important;
                min-height:44px;
                align-items:center;
                justify-content:center;
                flex:none !important;
                margin:12px 0 0;
            }
            #posForm > .pos-left-column > .pos-payment-column {
                display:block !important;
                height:auto !important;
                min-height:0 !important;
                margin:0 !important;
            }
            #posForm > .pos-left-column > .pos-payment-column > #posCheckoutFields {
                display:grid !important;
                width:100% !important;
                max-width:100% !important;
                height:auto !important;
                min-height:0 !important;
                grid-template-columns:repeat(2, minmax(0, 1fr)) !important;
                gap:0 10px !important;
                margin:0 !important;
                padding:12px !important;
                box-sizing:border-box;
            }
            #posForm > .pos-left-column > .pos-payment-column > #posCheckoutFields > .form-group {
                float:none !important;
                width:auto !important;
                min-width:0;
                margin:0 0 12px !important;
                padding:0 !important;
            }
            #posForm > .pos-left-column > .pos-payment-column > #posCheckoutFields > #directPaymentFields {
                grid-column:1 / -1 !important;
            }
            #posForm > .pos-left-column > .pos-payment-column > #posCheckoutFields > #discountGroup,
            #posForm > .pos-left-column > .pos-payment-column > #posCheckoutFields > #cashReceivedGroup {
                grid-column:auto !important;
            }
            #posForm > .pos-order-column { margin-top:0 !important; }
            #posForm > .pos-order-column > .pos-order-card {
                height:auto !important;
                min-height:0 !important;
                max-height:none !important;
            }
            #posForm > .pos-order-column > .pos-order-summary { margin-top:0; }
            #posForm .pos-total-row { position:static !important; }
            #posForm .pos-cart-list { max-height:280px; }
        }

        @media (min-width:768px) {
            .pos-page { max-width:none !important; margin:0 !important; padding-top:8px !important; }
            .pos-layout > .col-lg-8 > .ibox > .ibox-content {
                padding:0 !important;
                border:0 !important;
                border-radius:0 !important;
                background:transparent !important;
                box-shadow:none !important;
            }
            #posForm {
                display:flex !important;
                flex-direction:row !important;
                align-items:stretch;
                gap:12px !important;
            }
            #posForm > .pos-left-column {
                width:calc(70% - 6px) !important;
                max-width:calc(70% - 6px) !important;
                min-width:0 !important;
                flex:0 0 calc(70% - 6px) !important;
            }
            #posForm > .pos-order-column {
                width:calc(30% - 6px) !important;
                max-width:calc(30% - 6px) !important;
                min-width:0 !important;
                flex:0 0 calc(30% - 6px) !important;
            }
            #posForm > .pos-left-column > .pos-catalog-column,
            #posForm > .pos-left-column > .pos-payment-column {
                width:100% !important;
                max-width:100% !important;
                min-width:0 !important;
                margin:0 !important;
            }
            #posForm .sale-mode-option,
            #posForm .payment-method-buttons button,
            #posForm .customer-mode-switch button {
                min-height:44px;
            }
            #posForm .form-control:not(.sr-only) { min-height:42px; }
            #posForm textarea.form-control:not(.sr-only) { min-height:72px; }
            #posForm .pos-submit-panel .btn { min-height:50px; }
        }

        @media (min-width:1200px) {
            #posForm > .pos-left-column {
                width:calc(74% - 6px) !important;
                max-width:calc(74% - 6px) !important;
                flex-basis:calc(74% - 6px) !important;
            }
            #posForm > .pos-order-column {
                width:calc(26% - 6px) !important;
                max-width:calc(26% - 6px) !important;
                flex-basis:calc(26% - 6px) !important;
            }
        }

        @media (max-width:900px) and (min-width:768px) {
            #posForm > .pos-left-column {
                width:calc(62% - 6px) !important;
                max-width:calc(62% - 6px) !important;
                flex-basis:calc(62% - 6px) !important;
            }
            #posForm > .pos-order-column {
                width:calc(38% - 6px) !important;
                max-width:calc(38% - 6px) !important;
                flex-basis:calc(38% - 6px) !important;
            }
        }
        #posForm > .pos-left-column > .pos-payment-column > #posCheckoutFields .payment-method-buttons {
            display:grid !important;
            grid-template-columns:repeat(5,minmax(0,1fr));
            gap:6px;
        }
        #posForm > .pos-left-column > .pos-payment-column > #posCheckoutFields .payment-method-buttons button {
            min-width:0;
            min-height:44px;
            padding:7px 5px;
            border-radius:9px;
            white-space:nowrap;
        }
        #posForm > .pos-left-column > .pos-payment-column > #posCheckoutFields .payment-method-buttons button:focus-visible {
            outline:2px solid #07845f;
            outline-offset:2px;
        }
        @media (max-width:480px) {
            #posForm > .pos-left-column > .pos-payment-column > #posCheckoutFields .payment-method-buttons {
                grid-template-columns:repeat(3,minmax(0,1fr));
            }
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
            const saveDraftButton = document.getElementById('savePosDraft');
            const draftIdInput = document.getElementById('posDraftId');
            const draftModal = document.getElementById('posDraftModal');
            const draftList = document.getElementById('posDraftList');
            const draftCount = document.getElementById('posDraftCount');
            const draftListUrl = @json(route('pos.drafts.index'));
            const draftStoreUrl = @json(route('pos.drafts.store'));
            const draftDeleteUrl = @json(url('/pos/drafts'));
            const csrfToken = form.querySelector('input[name="_token"]').value;
            const discountInput = document.getElementById('discount');
            const discountType = document.getElementById('discountType');
            const discountValueLabel = document.getElementById('discountValueLabel');
            const materialTalanganInput = document.getElementById('materialTalangan');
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
            let currentInvoiceTotal = 0;
            const formatMoney = (value) => 'Rp ' + new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 }).format(value || 0);
            const escapeHtml = (value) => String(value ?? '').replace(/[&<>"']/g, (char) => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[char]));
            let draftCache = [];
            const notifyDraft = (message, isError = false) => {
                if (window.toastr) {
                    (isError ? window.toastr.error : window.toastr.success)(message);
                } else {
                    window.alert(message);
                }
            };
            const draftRequest = async (url, options = {}) => {
                const response = await fetch(url, {
                    ...options,
                    headers: {
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        ...(options.headers || {}),
                    },
                });
                const body = await response.json();
                if (!response.ok) {
                    const validationMessage = Object.values(body.errors || {}).flat()[0];
                    throw new Error(validationMessage || body.message || 'Permintaan draft gagal.');
                }
                return body;
            };

            function renderDraftList() {
                draftCount.textContent = String(draftCache.length);
                if (draftCache.length === 0) {
                    draftList.innerHTML = '<p class="text-muted">Belum ada draft penjualan hari ini.</p>';
                    return;
                }
                draftList.innerHTML = draftCache.map((draft) => `
                    <div class="pos-draft-row">
                        <div class="pos-draft-meta">
                            <strong>Draft #${draft.id} · ${formatMoney(draft.estimated_total)}</strong>
                            <small>${escapeHtml(draft.customer)} · ${draft.item_count} item · ${escapeHtml(draft.item_summary)} · ${escapeHtml(draft.updated_at)}</small>
                        </div>
                        <div class="pos-draft-actions">
                            <button type="button" class="btn btn-primary btn-xs" data-open-draft="${draft.id}">Buka</button>
                            <button type="button" class="btn btn-danger btn-xs" data-delete-draft="${draft.id}">Hapus</button>
                        </div>
                    </div>
                `).join('');
            }

            async function loadDraftList() {
                draftList.innerHTML = '<p class="text-muted">Memuat draft...</p>';
                try {
                    const result = await draftRequest(draftListUrl);
                    draftCache = result.drafts;
                    renderDraftList();
                } catch (error) {
                    draftList.innerHTML = `<p class="text-danger">${escapeHtml(error.message)}</p>`;
                    notifyDraft(error.message, true);
                }
            }

            function collectDraftData() {
                const items = [...cart.entries()].map(([key, quantity]) => {
                    const [type, rawId] = key.split(':');
                    if (type === 'custom') {
                        const item = customItems.get(Number(rawId));
                        return {
                            type,
                            custom_title: item.name,
                            custom_description: item.description,
                            custom_specifications: item.specifications,
                            unit_price: item.price,
                            quantity,
                        };
                    }
                    return {
                        type,
                        [type === 'ingredient' ? 'ingredient_id' : 'product_id']: Number(rawId),
                        quantity,
                    };
                });

                return {
                    draft_id: draftIdInput.value || null,
                    customer_mode: customerModeInput.value,
                    customer_id: customerIdInput.value || null,
                    customer_name: newCustomerName.value,
                    customer_phone: newCustomerPhone.value,
                    customer_address: newCustomerAddress.value,
                    items,
                    discount_type: discountType.value,
                    discount: discountInput.value || 0,
                    material_talangan: materialTalanganInput.value || 0,
                    payment_method: paymentMethod.value,
                    amount_received: receivedInput.value || 0,
                };
            }

            async function saveDraft() {
                saveDraftButton.disabled = true;
                try {
                    const result = await draftRequest(draftStoreUrl, {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify(collectDraftData()),
                    });
                    draftIdInput.value = result.draft.id;
                    notifyDraft(result.message);
                    await loadDraftList();
                } catch (error) {
                    notifyDraft(error.message, true);
                } finally {
                    renderCart();
                }
            }

            function restoreDraft(draftData, draftId) {
                const restoredCart = new Map();
                const restoredCustomItems = new Map();
                let nextCustomId = customItemId;
                for (const line of draftData.items || []) {
                    const quantity = Number(line.quantity);
                    if (line.type === 'product' || line.type === 'ingredient') {
                        const id = Number(line[line.type === 'ingredient' ? 'ingredient_id' : 'product_id']);
                        if (!itemFor(line.type, id)) {
                            throw new Error('Ada item draft yang sudah tidak tersedia pada unit ini.');
                        }
                        restoredCart.set(`${line.type}:${id}`, quantity);
                    } else if (line.type === 'custom') {
                        const id = ++nextCustomId;
                        restoredCustomItems.set(id, {
                            id,
                            name: line.custom_title,
                            price: Number(line.unit_price),
                            unit: 'item',
                            track_stock: false,
                            description: line.custom_description || '',
                            specifications: line.custom_specifications || '',
                        });
                        restoredCart.set(`custom:${id}`, quantity);
                    } else {
                        throw new Error('Tipe item draft tidak dikenal.');
                    }
                }
                if (restoredCart.size === 0) throw new Error('Draft ini tidak memiliki item.');
                if (draftData.customer_mode === 'existing' && draftData.customer_id && !customers.some((customer) => Number(customer.id) === Number(draftData.customer_id))) {
                    throw new Error('Customer pada draft sudah tidak tersedia. Draft tetap tersimpan.');
                }

                cart.clear();
                restoredCart.forEach((quantity, key) => cart.set(key, quantity));
                customItems.clear();
                restoredCustomItems.forEach((item, id) => customItems.set(id, item));
                customItemId = nextCustomId;
                draftIdInput.value = String(draftId);

                setCustomerMode(draftData.customer_mode || 'walkin');
                if (draftData.customer_mode === 'existing' && draftData.customer_id) {
                    customerIdInput.value = String(draftData.customer_id);
                    renderCustomerPicker();
                    const customer = customers.find((item) => Number(item.id) === Number(customerIdInput.value));
                    document.getElementById('posCustomerSelectionHint').textContent = `Dipilih: ${customer.name}${customer.phone ? ' · ' + customer.phone : ''}`;
                } else if (draftData.customer_mode === 'existing') {
                    document.getElementById('posCustomerSelectionHint').textContent = 'Pilih customer dari daftar.';
                } else if (draftData.customer_mode === 'new') {
                    newCustomerName.value = draftData.customer_name || '';
                    newCustomerPhone.value = draftData.customer_phone || '';
                    newCustomerAddress.value = draftData.customer_address || '';
                }
                discountType.value = draftData.discount_type || 'amount';
                discountInput.value = draftData.discount ?? '';
                materialTalanganInput.value = draftData.material_talangan ?? '';
                paymentMethod.value = draftData.payment_method || 'cash';
                paymentMethod.dispatchEvent(new Event('change', { bubbles: true }));
                updateDiscountMode();
                receivedInput.value = draftData.amount_received ?? '';
                renderCart();
            }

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
                    input.required = false;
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

                [...cart.entries()].reverse().forEach(([cartKey, quantity]) => {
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
                    removeButton.innerHTML = '<i class="fa fa-trash" aria-hidden="true"></i><span class="sr-only">Hapus</span>';
                    removeButton.title = `Hapus ${item.name}`;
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
                currentInvoiceTotal = total;
                discountInput.max = discountType.value === 'percent' ? '100' : subtotal.toFixed(2);
                const payableTotal = total;
                totalTitle.textContent = 'Total nota';
                totalLabel.textContent = formatMoney(total);
                submitButton.disabled = cart.size === 0;
                saveDraftButton.disabled = cart.size === 0;
                receivedInput.min = payableTotal.toFixed(2);
                if (paymentMethod.value !== 'cash') {
                    receivedInput.value = payableTotal.toFixed(2);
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

                // Re-setting an item moves the latest input to the top of the order list.
                cart.delete(key);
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
                if (!title.value.trim()) {
                    title.setCustomValidity('Masukkan nama item custom.');
                    title.reportValidity();
                    return;
                }
                title.setCustomValidity('');
                if (!priceInput.value || Number(priceInput.value) <= 0) {
                    priceInput.setCustomValidity('Masukkan harga satuan lebih dari 0.');
                    priceInput.reportValidity();
                    return;
                }
                priceInput.setCustomValidity('');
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
            document.getElementById('customTitle').addEventListener('input', function () {
                this.setCustomValidity('');
            });
            document.getElementById('customEstimatedPrice').addEventListener('input', function () {
                this.setCustomValidity('');
            });
            const syncPaymentButtons = () => {
                document.querySelectorAll('[data-payment-method]').forEach((button) => {
                    const active = button.dataset.paymentMethod === paymentMethod.value;
                    button.classList.toggle('is-active', active);
                    button.setAttribute('aria-selected', active ? 'true' : 'false');
                });
            };
            document.querySelectorAll('[data-payment-method]').forEach((button) => {
                button.addEventListener('click', () => {
                    paymentMethod.value = button.dataset.paymentMethod;
                    syncPaymentButtons();
                    paymentMethod.dispatchEvent(new Event('change', { bubbles: true }));
                });
            });
            const updateDiscountMode = () => {
                const isPercent = discountType.value === 'percent';
                discountValueLabel.textContent = isPercent ? 'Diskon (%)' : 'Diskon (Rp)';
                discountInput.max = isPercent ? '100' : '';
                discountInput.step = isPercent ? '0.01' : '0.01';
                document.querySelectorAll('[data-discount-type]').forEach((button) => {
                    const active = button.dataset.discountType === discountType.value;
                    button.classList.toggle('is-active', active);
                    button.setAttribute('aria-selected', active ? 'true' : 'false');
                });
                renderCart();
            };
            document.querySelectorAll('[data-discount-type]').forEach((button) => {
                button.addEventListener('click', () => {
                    discountType.value = button.dataset.discountType;
                    updateDiscountMode();
                });
            });
            saveDraftButton.addEventListener('click', saveDraft);
            document.getElementById('openPosDrafts').addEventListener('click', () => {
                loadDraftList();
            });
            draftList.addEventListener('click', async function (event) {
                const openButton = event.target.closest('[data-open-draft]');
                const deleteButton = event.target.closest('[data-delete-draft]');
                if (openButton) {
                    event.preventDefault();
                    const draft = draftCache.find((item) => Number(item.id) === Number(openButton.dataset.openDraft));
                    if (!draft) return;
                    try {
                        restoreDraft(draft.data, draft.id);
                        draftModal.querySelector('[data-close-modal="posDraftModal"]').click();
                        notifyDraft('Draft penjualan berhasil dibuka.');
                    } catch (error) {
                        notifyDraft(error.message, true);
                    }
                    return;
                }
                if (!deleteButton || !window.confirm('Hapus draft penjualan ini?')) return;
                try {
                    const result = await draftRequest(`${draftDeleteUrl}/${deleteButton.dataset.deleteDraft}`, { method: 'DELETE' });
                    notifyDraft(result.message);
                    await loadDraftList();
                } catch (error) {
                    notifyDraft(error.message, true);
                }
            });
            discountInput.addEventListener('input', renderCart);
            materialTalanganInput.addEventListener('input', renderCart);
            discountType.addEventListener('change', updateDiscountMode);
            receivedInput.addEventListener('input', updateReceivedValidity);
            paymentMethod.addEventListener('change', () => {
                syncPaymentButtons();
                setMode();
            });
            let saleSubmitting = false;
            form.addEventListener('submit', function (event) {
                if (saleSubmitting) {
                    event.preventDefault();
                    return;
                }
                if (cart.size === 0 || (customerModeInput.value === 'existing' && !customerIdInput.value)) {
                    event.preventDefault();
                    if (cart.size > 0 && window.toastr) window.toastr.error('Pilih customer yang akan ditautkan ke transaksi.');
                    return;
                }
                if (Number(materialTalanganInput.value || 0) > currentInvoiceTotal) {
                    event.preventDefault();
                    if (window.toastr) window.toastr.error('Material talangan tidak boleh melebihi total nota.');
                    return;
                }

                saleSubmitting = true;
                submitButton.disabled = true;
                submitButton.classList.add('is-submitting');
                submitButton.setAttribute('aria-busy', 'true');
                submitButton.innerHTML = '<i class="fa fa-spinner pos-submit-spinner" aria-hidden="true"></i> Menyimpan transaksi...';
            });
            const pickupSearch=document.getElementById('pickupOrderSearch');
            const pickupForm=document.getElementById('pickupCheckoutForm');
            const pickupAmount=document.getElementById('pickupAmountReceived');
            pickupSearch?.addEventListener('input',function(){const q=this.value.trim().toLocaleLowerCase('id');let visible=0;document.querySelectorAll('[data-pickup-order]').forEach(card=>{card.hidden=!card.dataset.search.includes(q);if(!card.hidden)visible++;});document.getElementById('pickupNoMatch').hidden=visible>0||!q;});
            document.getElementById('pickupOrderList')?.addEventListener('click',function(event){const card=event.target.closest('[data-pickup-order]');if(!card)return;document.querySelectorAll('[data-pickup-order]').forEach(item=>item.classList.toggle('is-selected',item===card));pickupForm.action=card.dataset.action;pickupForm.hidden=false;document.getElementById('pickupSelectedOrder').textContent=`${card.dataset.label} — Sisa tagihan ${formatMoney(Number(card.dataset.balance))}`;pickupAmount.min=Number(card.dataset.balance).toFixed(2);pickupAmount.value=Number(card.dataset.balance).toFixed(2);});
            renderProductPicker();
            renderIngredientPicker();
            updateDiscountMode();
            syncPaymentButtons();
            setMode();
        }());
    </script>
@endsection
