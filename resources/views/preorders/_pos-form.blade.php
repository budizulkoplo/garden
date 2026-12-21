@php
    $isEdit = isset($order);
    $orderType = $isEdit ? $order->order_type : old('order_type', 'product');
    $customerMode = $isEdit ? null : old('customer_mode', 'new');
    $defaultItems = $isEdit
        ? $order->items->map(fn ($item) => ['product_id' => $item->product_id, 'quantity' => $item->quantity])->values()->all()
        : [];
    $initialItems = old('items', $defaultItems);
    $defaultCustomItems = [];
    if ($isEdit && $order->customItems->isNotEmpty()) {
        $defaultCustomItems = $order->customItems->map(fn ($item) => [
            'name' => $item->name,
            'description' => $item->description,
            'specifications' => $item->specifications,
            'quantity' => $item->quantity,
            'unit_price' => $item->unit_price,
        ])->values()->all();
    } elseif ($isEdit && $orderType === 'custom') {
        $defaultCustomItems = [[
            'name' => $order->title,
            'description' => $order->description,
            'specifications' => $order->specifications,
            'quantity' => 1,
            'unit_price' => $order->subtotal,
        ]];
    }
    $initialCustomItems = old('custom_items', $defaultCustomItems);
    $customerOptions = isset($customers) ? $customers->map(fn ($customer) => [
        'id' => $customer->id,
        'name' => $customer->name,
        'phone' => $customer->phone,
        'address' => $customer->address,
    ])->values() : collect();
    $productOptions = $products->map(fn ($product) => [
        'id' => $product->id,
        'name' => $product->name,
        'category' => $product->category?->name ?? 'Lainnya',
        'image' => $product->image_path ? asset('storage/'.$product->image_path) : null,
        'price' => (float) $product->selling_price,
        'unit' => $product->unit,
        'available' => (float) $product->available_quantity,
        'trackStock' => (bool) $product->track_stock,
    ])->values();
    $discountType = old('discount_type', $isEdit ? ($order->discount_type ?? 'amount') : 'amount');
    $discountValue = old('discount', $isEdit ? ($order->discount_value ?? $order->discount) : 0);
    $materialTalangan = old('material_talangan', $isEdit ? $order->material_talangan : 0);
    $pickupValue = old('pickup_at', $isEdit ? $order->pickup_at->format('Y-m-d\TH:i') : $pickupAt);
    $customerName = old('customer_name', $isEdit ? $order->customer_name : '');
    $customerPhone = old('customer_phone', $isEdit ? $order->customer_phone : '');
    $notes = old('notes', $isEdit ? $order->notes : '');
@endphp

<div class="wrapper wrapper-content animated fadeInRight pos-page preorder-pos-page">
    <div class="preorder-pos-heading">
        <div>
            <a href="{{ route('preorders.index') }}" class="preorder-back-link"><i class="fa fa-arrow-left"></i> Kalender Pre-order</a>
            <h2>{{ $isEdit ? 'Edit Pre-order' : 'Buat Pre-order' }}</h2>
        </div>
        @if($isEdit)
            <span class="preorder-order-number"><i class="fa fa-file-text-o"></i> {{ $order->order_number }}</span>
        @endif
    </div>

    @if($errors->any())
        <div class="alert alert-danger" role="alert">
            <strong>Periksa kembali data pre-order.</strong>
            <ul class="m-b-none m-t-xs">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif
    @if($isEdit)
        <div class="alert alert-info preorder-edit-notice">DP yang sudah dibayar dipertahankan. Nilai DP tidak diubah saat mengedit pesanan. Stok akan disesuaikan saat perubahan disimpan.</div>
    @endif

    <div class="row pos-layout">
        <div class="col-lg-8">
            <div class="ibox">
                <div class="ibox-title"><h5>{{ $isEdit ? 'Edit Pre-order' : 'Buat Pre-order' }}</h5></div>
                <div class="ibox-content">
                    <form method="POST" action="{{ $isEdit ? route('preorders.update', $order) : route('preorders.store') }}"
                        id="preorderPosForm" class="preorder-pos-form" data-mode="{{ $isEdit ? 'edit' : 'create' }}"
                        data-order-type="{{ $orderType }}" data-paid="{{ $isEdit ? (float)$order->amount_paid : 0 }}"
                        enctype="multipart/form-data">
                        @csrf
                        @if($isEdit)
                            @method('PUT')
                        @else
                            <input type="hidden" name="order_type" id="preorderOrderType" value="{{ $orderType }}">
                            <input type="hidden" name="customer_mode" id="preorderCustomerMode" value="{{ $customerMode }}">
                        @endif
                        @if($isEdit)
                            <input type="hidden" name="replace_items" value="1">
                            <input type="hidden" name="replace_custom_items" value="1">
                        @endif

                        <div class="preorder-left-column">
                            <section class="preorder-catalog-column">
                                <div class="preorder-schedule-panel">
                                    <div class="preorder-section-heading">
                                        <span class="preorder-heading-icon"><i class="fa fa-calendar"></i></span>
                                        <div><strong>Jadwal pengambilan</strong><small>Atur tanggal dan waktu pesanan diambil.</small></div>
                                    </div>
                                    <label for="preorderPickupAt">Tanggal dan waktu</label>
                                    <input id="preorderPickupAt" type="datetime-local" name="pickup_at" class="form-control" required value="{{ $pickupValue }}">
                                    <div class="form-group m-t-sm">
                                        <label for="preorderReferencePhoto">Foto contoh produk (opsional)</label>
                                        <input id="preorderReferencePhoto" type="file" name="reference_photo" class="form-control" accept="image/jpeg,image/png,image/webp">
                                        <small class="text-muted">Format JPG, PNG, atau WebP, maksimal 5 MB.</small>
                                        @if($isEdit && $order->reference_photo_path)
                                            <div class="m-t-xs"><a href="{{ asset('storage/'.$order->reference_photo_path) }}" target="_blank" rel="noopener">Lihat foto yang tersimpan</a></div>
                                        @endif
                                    </div>
                                </div>

                                <div class="pos-mode-control">
                                    <span class="pos-section-label">{{ $isEdit ? 'Jenis item' : 'Pilih jenis item' }}</span>
                                    <div class="sale-mode-switch preorder-type-switch" role="tablist" aria-label="Jenis pre-order">
                                        <button type="button" class="sale-mode-option" data-preorder-type="product">
                                            <i class="fa fa-shopping-basket"></i><span>Produk</span>
                                        </button>
                                        <button type="button" class="sale-mode-option" data-preorder-type="custom">
                                            <i class="fa fa-calendar-plus-o"></i><span>Pesanan khusus</span>
                                        </button>
                                    </div>
                                </div>

                                <section id="preorderProductPanel" class="sale-mode-panel" @if($orderType === 'custom') hidden @endif>
                                    <div class="pos-panel-heading preorder-catalog-heading">
                                        <div><strong>Pilih produk</strong><small>Produk dan pesanan khusus dapat digabung dalam satu pre-order.</small></div>
                                        <input id="preorderProductSearch" type="search" class="form-control" placeholder="Cari produk..." aria-label="Cari produk">
                                    </div>
                                    <div id="preorderCategoryTabs" class="preorder-category-tabs"></div>
                                    <div id="preorderProductPicker" class="pos-product-grid"></div>
                                    <p id="preorderNoProducts" class="text-muted preorder-empty-state" hidden>Produk tidak ditemukan.</p>
                                    <button type="button" class="btn btn-default btn-block pos-mobile-next" data-scroll-to="preorderCheckoutFields"><i class="fa fa-arrow-down"></i> Lanjut ke pembayaran</button>
                                </section>

                                <section id="preorderCustomPanel" class="sale-mode-panel" @if($orderType !== 'custom') hidden @endif>
                                    <div class="pos-panel-heading">
                                        <div><strong>Detail pesanan khusus</strong><small>Tambahkan satu atau beberapa item dalam pre-order ini.</small></div>
                                        <button type="button" class="btn btn-warning preorder-add-custom-item" id="preorderAddCustomItem"><i class="fa fa-plus"></i> Tambah pesanan khusus</button>
                                    </div>
                                    <div id="preorderCustomItems" class="preorder-custom-items"></div>
                                </section>
                            </section>

                            <section class="pos-payment-column preorder-payment-column">
                                <div id="preorderCheckoutFields" class="preorder-checkout-fields">
                                    <div class="preorder-checkout-heading">
                                        <div><span class="pos-order-kicker">Pembayaran</span><strong>Diskon & uang muka</strong></div>
                                        <i class="fa fa-credit-card"></i>
                                    </div>
                                    <div class="preorder-checkout-grid">
                                        <div class="form-group" id="preorderDiscountGroup">
                                            <label>Diskon</label>
                                            <select name="discount_type" id="preorderDiscountType" class="sr-only">
                                                <option value="amount" @selected($discountType === 'amount')>Nominal (Rp)</option>
                                                <option value="percent" @selected($discountType === 'percent')>Persentase (%)</option>
                                            </select>
                                            <div class="preorder-discount-controls">
                                                <div class="discount-type-buttons" role="tablist" aria-label="Jenis diskon">
                                                    <button type="button" data-discount-type="amount">Rp</button>
                                                    <button type="button" data-discount-type="percent">%</button>
                                                </div>
                                                <label for="preorderDiscount" class="sr-only">Nilai diskon</label>
                                                <input id="preorderDiscount" name="discount" type="number" data-format-money min="0" step="0.01" value="{{ $discountValue }}" class="form-control" placeholder="Jumlah diskon">
                                            </div>
                                        </div>

                                        <div class="form-group">
                                            <label for="preorderMaterialTalangan">Material talangan (Rp)</label>
                                            <input id="preorderMaterialTalangan" name="material_talangan" type="number" data-format-money min="0" step="0.01" value="{{ $materialTalangan }}" class="form-control">
                                        </div>

                                        @if(!$isEdit)
                                            <div class="form-group preorder-down-payment-group" id="preorderDownPaymentGroup">
                                                <label for="preorderDownPayment">DP / pembayaran penuh (Rp)</label>
                                                <input id="preorderDownPayment" name="down_payment" type="number" data-format-money min="0" step="0.01" value="{{ old('down_payment', 0) }}" class="form-control">
                                            </div>
                                            <div class="form-group" id="preorderDownPaymentMethodGroup" hidden>
                                                <label>Metode pembayaran DP</label>
                                                <select name="down_payment_method" id="preorderDownPaymentMethod" class="sr-only">
                                                    <option value="">Pilih metode pembayaran</option>
                                                    <option value="cash" @selected(old('down_payment_method') === 'cash')>Tunai</option>
                                                    <option value="transfer" @selected(old('down_payment_method') === 'transfer')>Transfer</option>
                                                    <option value="card" @selected(old('down_payment_method') === 'card')>Kartu</option>
                                                    <option value="qris" @selected(old('down_payment_method') === 'qris')>QRIS</option>
                                                    <option value="ewallet" @selected(old('down_payment_method') === 'ewallet')>E-wallet</option>
                                                </select>
                                                <div class="payment-method-buttons preorder-dp-methods" role="tablist" aria-label="Metode pembayaran DP">
                                                    <button type="button" data-down-payment-method="cash"><i class="fa fa-money"></i><span>Tunai</span></button>
                                                    <button type="button" data-down-payment-method="transfer"><i class="fa fa-exchange"></i><span>Transfer</span></button>
                                                    <button type="button" data-down-payment-method="card"><i class="fa fa-credit-card"></i><span>Kartu</span></button>
                                                    <button type="button" data-down-payment-method="qris"><i class="fa fa-qrcode"></i><span>QRIS</span></button>
                                                    <button type="button" data-down-payment-method="ewallet"><i class="fa fa-mobile"></i><span>E-wallet</span></button>
                                                </div>
                                            </div>
                                        @else
                                            <div class="form-group preorder-paid-info">
                                                <label>DP sudah dibayar</label>
                                                <div class="preorder-paid-value">Rp {{ number_format((float)$order->amount_paid, 0, ',', '.') }}</div>
                                                <small>Perubahan DP dilakukan melalui pembayaran, bukan edit pesanan.</small>
                                            </div>
                                        @endif

                                        <div class="form-group preorder-notes-group">
                                            <label for="preorderNotes">Catatan</label>
                                            <textarea id="preorderNotes" name="notes" class="form-control" rows="3" maxlength="1000" placeholder="Catatan tambahan (opsional)">{{ $notes }}</textarea>
                                        </div>
                                    </div>
                                </div>
                            </section>
                        </div>

                        <aside class="pos-order-column preorder-order-column">
                            <section class="pos-order-card preorder-cart-card">
                                <div class="pos-cart-heading">
                                    <div><span class="pos-order-kicker">Pesanan aktif</span><strong>Order detail</strong></div>
                                    <span class="pos-cart-count"><i class="fa fa-shopping-basket"></i></span>
                                </div>
                                <div class="pos-cart-list preorder-cart-list">
                                    <table class="table">
                                        <thead><tr><th>Item</th><th>Harga</th><th>Jumlah</th><th>Subtotal</th><th></th></tr></thead>
                                        <tbody id="preorderCartItems"></tbody>
                                    </table>
                                </div>
                                <div id="preorderEmptyCart" class="preorder-empty-cart">Keranjang masih kosong.</div>
                            </section>

                            <section class="pos-customer-card preorder-customer-card">
                                <div class="pos-customer-card-heading">
                                    <span>Customer</span><small>{{ $isEdit ? 'Data pemesan' : 'Wajib diisi untuk pre-order' }}</small>
                                </div>
                                @if($isEdit)
                                    <div class="preorder-edit-customer-grid">
                                        <div class="form-group">
                                            <label for="preorderCustomerName">Nama customer</label>
                                            <input id="preorderCustomerName" name="customer_name" class="form-control" maxlength="255" required value="{{ $customerName }}">
                                        </div>
                                        <div class="form-group">
                                            <label for="preorderCustomerPhone">Nomor telepon</label>
                                            <input id="preorderCustomerPhone" name="customer_phone" class="form-control" maxlength="50" value="{{ $customerPhone }}">
                                        </div>
                                    </div>
                                @else
                                    <input type="hidden" name="customer_id" id="preorderCustomerId" value="{{ old('customer_id') }}">
                                    <div class="customer-mode-switch preorder-customer-mode-switch" role="tablist" aria-label="Pilih customer">
                                        <button type="button" data-customer-mode="new"><i class="fa fa-plus"></i> Baru</button>
                                        <button type="button" data-customer-mode="existing">Existing</button>
                                    </div>
                                    <div id="preorderNewCustomerPanel" class="preorder-new-customer-panel">
                                        <div class="form-group">
                                            <label for="preorderCustomerName">Nama customer</label>
                                            <input id="preorderCustomerName" name="customer_name" class="form-control" maxlength="255" required value="{{ $customerName }}">
                                        </div>
                                        <div class="form-group">
                                            <label for="preorderCustomerPhone">Nomor telepon</label>
                                            <input id="preorderCustomerPhone" name="customer_phone" class="form-control" maxlength="50" required value="{{ $customerPhone }}">
                                        </div>
                                        <div class="form-group">
                                            <label for="preorderCustomerAddress">Alamat</label>
                                            <textarea id="preorderCustomerAddress" name="customer_address" class="form-control" rows="2" maxlength="2000" required>{{ old('customer_address') }}</textarea>
                                        </div>
                                    </div>
                                    <div id="preorderExistingCustomerPanel" class="customer-picker-panel" hidden>
                                        <input id="preorderCustomerSearch" type="search" class="form-control" placeholder="Cari nama atau nomor telepon..." aria-label="Cari customer">
                                        <div id="preorderCustomerPicker" class="customer-picker-grid"></div>
                                        <small id="preorderCustomerHint" class="text-muted">Pilih customer dari daftar.</small>
                                    </div>
                                @endif
                            </section>

                            <section class="pos-order-summary preorder-order-summary">
                                <div class="preorder-summary-lines">
                                    <div><span>Subtotal</span><strong id="preorderSubtotal">Rp 0</strong></div>
                                    <div><span>Diskon</span><strong id="preorderDiscountValue">− Rp 0</strong></div>
                                </div>
                                <div class="pos-total-row preorder-total-row">
                                    <span>Total nota</span><strong id="preorderTotal">Rp 0</strong>
                                </div>
                                <div class="preorder-balance-row">
                                    <span>Total pembayaran</span><strong id="preorderPayableTotal">Rp 0</strong>
                                </div>
                                <div class="preorder-balance-row">
                                    <span>{{ $isEdit ? 'Sisa setelah DP' : 'Sisa pembayaran' }}</span><strong id="preorderBalance">Rp 0</strong>
                                </div>
                                <div id="preorderFormError" class="preorder-form-error" role="alert" hidden></div>
                                <div class="pos-submit-panel preorder-submit-panel">
                                    <button type="submit" id="preorderSubmit" class="btn btn-primary btn-block btn-lg">
                                        <i class="fa fa-check-circle" data-submit-icon aria-hidden="true"></i>
                                        <span data-submit-label>{{ $isEdit ? 'Simpan perubahan' : 'Simpan Pre-order' }}</span>
                                    </button>
                                    <a href="{{ route('preorders.index') }}" class="preorder-cancel-link">Batal dan kembali</a>
                                </div>
                            </section>
                        </aside>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.preorder-pos-page{max-width:none;margin:0;padding-top:8px}
.preorder-pos-heading{display:flex;align-items:center;justify-content:space-between;margin:0 0 10px}
.preorder-pos-heading h2{margin:8px 0 0;color:#173b31;font-size:22px;font-weight:800}
.preorder-back-link{color:#07845f;font-size:12px;font-weight:700}
.preorder-order-number{padding:9px 13px;border:1px solid #dce9e3;border-radius:10px;background:#fff;color:#315b4a;font-size:12px;font-weight:700}
.preorder-edit-notice{margin-bottom:14px;border:1px solid #d7ebe1;border-radius:10px;background:#eff8f3;color:#4d6e5f}
.preorder-pos-page .pos-layout{display:block;margin:0}
.preorder-pos-page .pos-layout>.col-lg-8{width:100%;padding:0;float:none}
.preorder-pos-page .pos-layout>.col-lg-8>.ibox{margin:0;border:0;background:transparent;box-shadow:none}
.preorder-pos-page .pos-layout>.col-lg-8>.ibox>.ibox-title{display:none!important}
.preorder-pos-page .pos-layout>.col-lg-8>.ibox>.ibox-content{padding:0;border:0;border-radius:0;background:transparent}
.preorder-pos-form{display:flex;width:100%;max-width:100%;min-width:0;align-items:stretch;gap:14px;box-sizing:border-box}
.preorder-left-column{display:flex;width:calc(74% - 7px);min-width:0;flex:0 0 calc(74% - 7px);flex-direction:column;gap:14px}
.preorder-catalog-column{display:flex;min-width:0;flex-direction:column;gap:14px}
.preorder-order-column{display:flex;width:calc(26% - 7px);min-width:0;flex:0 0 calc(26% - 7px);flex-direction:column;gap:10px}
.preorder-schedule-panel,.preorder-checkout-fields,.preorder-cart-card,.preorder-customer-card,.preorder-order-summary{min-width:0;border:1px solid #e1ebe6;border-radius:16px;background:#fff;box-shadow:0 5px 16px rgba(23,59,49,.045)}
.preorder-schedule-panel{padding:14px 18px}
.preorder-section-heading{display:flex;align-items:center;gap:10px;margin-bottom:12px}
.preorder-heading-icon{display:grid;width:32px;height:32px;place-items:center;border-radius:9px;background:#e9f8f1;color:#07966c}
.preorder-section-heading strong,.preorder-section-heading small{display:block}
.preorder-section-heading strong{color:#28443a;font-size:13px}
.preorder-section-heading small{margin-top:3px;color:#8a9b94;font-size:10px}
.preorder-schedule-panel>label,.preorder-checkout-fields label,.preorder-customer-card label{margin-bottom:6px;color:#5d7067;font-size:11px;font-weight:700}
.preorder-schedule-panel .form-control,.preorder-checkout-fields .form-control,.preorder-customer-card .form-control{height:39px;border-color:#e3ece7;border-radius:8px;box-shadow:none;font-size:12px}
.preorder-schedule-panel .form-control:focus,.preorder-checkout-fields .form-control:focus,.preorder-customer-card .form-control:focus{border-color:#0aa879;box-shadow:0 0 0 3px rgba(10,168,121,.1)}
.preorder-pos-form .pos-mode-control{margin:0}
.preorder-pos-form .pos-section-label{display:block;margin-bottom:9px;color:#789087;font-size:11px;letter-spacing:.08em;text-transform:uppercase}
.preorder-type-switch{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}
.preorder-pos-form .sale-mode-option{display:flex;min-height:56px;align-items:center;justify-content:flex-start;gap:9px;padding:10px 14px;border:1px solid #dce9e2;border-radius:12px;background:#fff;color:#40534a;text-align:left;font-weight:600}
.preorder-pos-form .preorder-type-switch .sale-mode-option{width:100%;min-width:0}
.preorder-pos-form .sale-mode-option i{display:grid;width:32px;height:32px;flex:0 0 32px;place-items:center;border-radius:9px;background:#e9f8f1;color:#07845f;font-size:15px}
.preorder-pos-form .sale-mode-option span{color:#28443a;font-size:13px}
.preorder-pos-form .sale-mode-option.is-active{border-color:#0aa879;background:#edfbf5;box-shadow:inset 0 0 0 1px #0aa879}
.preorder-pos-form .sale-mode-option.is-active span{color:#087f5b}
.preorder-pos-form .sale-mode-option:disabled{cursor:default;opacity:1}
.preorder-pos-form .sale-mode-panel{min-width:0;height:clamp(300px,44vh,470px);padding:16px;margin:0;border:1px solid #e1ebe6;border-radius:16px;background:#fff}
.preorder-pos-form .sale-mode-panel:not([hidden]){display:flex;flex-direction:column;overflow:hidden}
.preorder-pos-form .sale-mode-panel[hidden]{display:none!important}
.preorder-pos-form .pos-panel-heading{display:flex;flex:0 0 auto;align-items:center;justify-content:space-between;gap:12px;margin-bottom:11px}
.preorder-pos-form .pos-panel-heading strong,.preorder-pos-form .pos-panel-heading small{display:block}
.preorder-pos-form .pos-panel-heading strong{color:#173b31;font-size:15px}
.preorder-pos-form .pos-panel-heading small{margin-top:3px;color:#869790;font-size:11px}
.preorder-catalog-heading .form-control{width:min(270px,48%);height:38px;border-color:#e3ece7;border-radius:8px;font-size:12px}
.preorder-category-tabs{display:flex;flex:0 0 auto;gap:7px;margin:0 0 8px;overflow-x:auto;padding:2px 1px 8px;scrollbar-width:thin}
.preorder-category-tabs button{flex:0 0 auto;min-height:36px;padding:8px 13px;border:1px solid #e1ebe5;border-radius:999px;background:#fff;color:#4e6258;font-size:11px}
.preorder-category-tabs button.is-active{border-color:#07845f;background:#07845f;color:#fff}
.preorder-pos-form .pos-product-grid{display:grid;min-height:0;flex:1 1 auto;grid-template-columns:repeat(auto-fill,minmax(150px,1fr));align-content:start;gap:12px;overflow:auto;padding:4px 2px 4px 0}
.preorder-pos-form .pos-product-card{display:flex;min-width:0;min-height:180px;flex-direction:column;align-items:stretch;gap:6px;padding:10px;border:1px solid #e5eee9;border-radius:14px;background:#fff;color:#34443d;text-align:left;transition:.15s ease}
.preorder-pos-form .pos-product-card:hover:not(:disabled){transform:translateY(-2px);border-color:#0aa879;box-shadow:0 8px 18px rgba(10,168,121,.13)}
.preorder-pos-form .pos-product-card:disabled{cursor:not-allowed;opacity:.5}
.preorder-pos-form .pos-product-card img,.preorder-pos-form .pos-product-placeholder{width:100%;height:100px;object-fit:cover;border-radius:10px}
.preorder-pos-form .pos-product-placeholder{display:grid;place-items:center;background:linear-gradient(135deg,#e7f8f0,#f5fbf8);color:#49a783;font-size:25px}
.preorder-pos-form .pos-product-name{min-height:32px;overflow:hidden;color:#294239;font-size:12px;font-weight:600;line-height:1.35}
.preorder-pos-form .pos-product-card strong{color:#087f5b;font-size:13px}
.preorder-pos-form .pos-product-card small{color:#71827a;font-size:10px}
.preorder-empty-state,.preorder-empty-cart{padding:16px;color:#9aa9a2;text-align:center;font-size:12px}
.preorder-add-custom-item{flex:0 0 auto;border:1px solid #e6b422;border-radius:8px;background:#ffed9b;color:#755800;font-size:11px;font-weight:700}
.preorder-add-custom-item:hover,.preorder-add-custom-item:focus{border-color:#d6a500;background:#ffe47a;color:#604900}
.preorder-custom-items{display:grid;min-height:0;flex:1 1 auto;align-content:start;gap:10px;overflow:auto;padding-right:3px}
.preorder-custom-item{padding:12px;border:1px solid #f0df9e;border-radius:11px;background:#fffdf4}
.preorder-custom-item-heading{display:flex;align-items:center;justify-content:space-between;gap:8px;margin-bottom:9px;color:#705b12;font-size:11px;font-weight:800}
.preorder-custom-item-fields{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:0 10px}
.preorder-custom-item-fields .form-group{min-width:0;margin:0 0 9px}
.preorder-custom-item-fields .form-group:first-child,.preorder-custom-item-fields .form-group:nth-child(4),.preorder-custom-item-fields .form-group:nth-child(5){grid-column:1/-1}
.preorder-custom-item-fields textarea{height:auto!important;min-height:60px}
.preorder-custom-item-fields .form-control{background:#fff}
.preorder-custom-item-empty{padding:18px;border:1px dashed #e6d58f;border-radius:10px;color:#8d7a38;text-align:center;font-size:12px}
.preorder-pos-form .pos-mobile-next{display:none}
.preorder-pos-form .preorder-payment-column{display:block;min-width:0;margin:0}
.preorder-checkout-fields{padding:14px}
.preorder-checkout-heading{display:flex;align-items:center;justify-content:space-between;margin-bottom:12px}
.preorder-checkout-heading strong,.preorder-checkout-heading span{display:block}
.preorder-checkout-heading strong{margin-top:3px;color:#28443a;font-size:14px}
.preorder-checkout-heading>i{color:#07966c}
.preorder-checkout-grid{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1fr);gap:0 12px}
.preorder-checkout-grid>.form-group{min-width:0;margin-bottom:11px}
.preorder-checkout-grid>#preorderDiscountGroup,.preorder-checkout-grid>#preorderDownPaymentGroup{padding:10px;border:1px solid #e6eee9;border-radius:10px;background:#fbfdfc}
.preorder-checkout-grid>#preorderDownPaymentGroup{border-color:#efd77d;background:#fff9df}
.preorder-checkout-grid>#preorderDownPaymentGroup .form-control{border-color:#e8d374}
.preorder-checkout-grid>#preorderDownPaymentMethodGroup{grid-column:1/-1}
.preorder-checkout-grid .preorder-notes-group{grid-column:1/-1}
.preorder-checkout-grid textarea.form-control{height:auto;min-height:74px}
.preorder-pos-form .discount-type-buttons,.preorder-pos-form .payment-method-buttons{display:flex;flex-wrap:wrap;gap:5px}
.preorder-pos-form .preorder-discount-controls{display:grid;grid-template-columns:84px minmax(0,1fr);align-items:center;gap:7px}
.preorder-pos-form .discount-type-buttons{display:flex;gap:4px}
.preorder-pos-form .discount-type-buttons button,.preorder-pos-form .payment-method-buttons button{display:inline-flex;min-height:34px;flex:1 1 auto;align-items:center;justify-content:center;gap:5px;padding:6px 9px;border:1px solid #dce9e3;border-radius:8px;background:#fff;color:#5e7169;font-size:10px;font-weight:600}
.preorder-pos-form .discount-type-buttons button{min-width:38px;min-height:39px;padding:6px;flex:1 1 38px}
.preorder-pos-form .discount-type-buttons button.is-active,.preorder-pos-form .payment-method-buttons button.is-active{border-color:#079f72;background:#e9f8f1;color:#087f5b;box-shadow:inset 0 0 0 1px #079f72}
.preorder-pos-form .payment-method-buttons button i{color:#6c9b87}
.preorder-pos-form .payment-method-buttons button.is-active i{color:#079f72}
.preorder-dp-methods{margin-top:7px}
.preorder-paid-value{padding:10px;border:1px solid #e1ebe5;border-radius:8px;background:#f7fbf9;color:#087f5b;font-size:15px;font-weight:800}
.preorder-paid-info small{display:block;margin-top:5px;color:#8a9b94;font-size:10px}
.preorder-cart-card{display:flex;min-height:300px;max-height:clamp(300px,44vh,470px);flex-direction:column;overflow:hidden}
.preorder-pos-form .pos-cart-heading{display:flex;flex:0 0 auto;align-items:center;justify-content:space-between;padding:15px 16px 12px;border-bottom:1px solid #e6efeb}
.preorder-pos-form .pos-cart-heading strong,.preorder-pos-form .pos-cart-heading span{display:block}
.preorder-pos-form .pos-cart-heading strong{margin-top:3px;color:#173b31;font-size:16px}
.preorder-pos-form .pos-order-kicker{color:#94a49d;font-size:10px;letter-spacing:.06em;text-transform:uppercase}
.preorder-pos-form .pos-cart-count{display:grid!important;width:30px;height:30px;place-items:center;border-radius:9px;background:#e9f8f1;color:#07966c}
.preorder-cart-list{min-height:0;flex:1 1 auto;overflow:auto;padding:8px 10px}
.preorder-cart-list table{width:100%;min-width:360px!important;table-layout:fixed;margin:0}
.preorder-cart-list th:nth-child(1),.preorder-cart-list td:nth-child(1){width:29%}
.preorder-cart-list th:nth-child(2),.preorder-cart-list td:nth-child(2){width:20%}
.preorder-cart-list th:nth-child(3),.preorder-cart-list td:nth-child(3){width:20%}
.preorder-cart-list th:nth-child(4),.preorder-cart-list td:nth-child(4){width:22%}
.preorder-cart-list th:nth-child(5),.preorder-cart-list td:nth-child(5){width:9%}
.preorder-cart-list thead th{padding:8px 4px 10px;border-bottom:1px solid #edf3ef;color:#93a29c;font-size:9px;font-weight:700;letter-spacing:.04em;text-transform:uppercase}
.preorder-cart-list tbody tr{border-bottom:1px solid #f0f4f2}
.preorder-cart-list tbody td{padding:10px 4px;border-top:0;color:#30473d;font-size:11px;vertical-align:middle;word-break:break-word}
.preorder-cart-list tbody td:first-child{color:#285b4b;font-weight:700}
.preorder-cart-list tbody td:nth-child(4){color:#07845f;font-weight:800}
.preorder-cart-list .pos-cart-quantity{width:100%;min-width:0;height:32px;padding:5px;border-radius:7px;font-size:11px}
.preorder-cart-list .preorder-cart-custom-input{width:100%;min-width:0;height:30px;padding:4px 5px;border:1px solid #e3ece7;border-radius:6px;background:#fff;color:#30473d;font-size:10px;box-shadow:none}
.preorder-cart-list .preorder-cart-custom-input:focus{border-color:#0aa879;box-shadow:0 0 0 2px rgba(10,168,121,.1)}
.preorder-remove-item{display:grid;width:26px;height:26px;place-items:center;border:0;border-radius:6px;background:#fff0f1;color:#d25560}
.preorder-customer-card{padding:14px 16px}
.preorder-pos-form .pos-customer-card-heading{display:flex;align-items:center;justify-content:space-between;margin-bottom:10px;color:#536d62;font-size:11px;font-weight:800}
.preorder-pos-form .pos-customer-card-heading small{color:#99aaa2;font-size:10px;font-weight:400}
.preorder-pos-form .customer-mode-switch{display:flex;flex-wrap:wrap;gap:7px;margin:0 0 10px}
.preorder-pos-form .customer-mode-switch button{min-height:35px;padding:7px 11px;border:1px solid #dce9e2;border-radius:9px;background:#fff;color:#43584d;font-size:11px}
.preorder-pos-form .customer-mode-switch button.is-active{border-color:#07845f;background:#eaf8f1;color:#087f5b;font-weight:600}
.preorder-pos-form .customer-picker-panel{padding:9px;border:1px solid #e5eee9;border-radius:9px;background:#fbfdfc}
.preorder-pos-form .customer-picker-panel .form-control{height:36px}
.preorder-pos-form .customer-picker-grid{display:grid;max-height:170px;grid-template-columns:1fr;gap:6px;overflow:auto;margin:8px 0}
.preorder-pos-form .customer-option{min-width:0;padding:8px 10px;border:1px solid #e1ebe5;border-radius:8px;background:#fff;text-align:left}
.preorder-pos-form .customer-option.is-selected{border-color:#07845f;background:#eaf8f1;box-shadow:inset 0 0 0 1px #07845f}
.preorder-pos-form .customer-option strong,.preorder-pos-form .customer-option small{display:block;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.preorder-pos-form .customer-option strong{color:#315b4a;font-size:11px}
.preorder-pos-form .customer-option small{margin-top:3px;color:#71827a;font-size:10px}
.preorder-pos-form .preorder-new-customer-panel .form-group,.preorder-edit-customer-grid .form-group{margin-bottom:9px}
.preorder-pos-form .preorder-new-customer-panel .form-group:last-child,.preorder-edit-customer-grid .form-group:last-child{margin-bottom:0}
.preorder-pos-form .preorder-order-summary{display:flex;flex:0 0 auto;flex-direction:column;gap:0;padding:14px}
.preorder-summary-lines{display:grid;gap:8px;padding:2px 0 11px}
.preorder-summary-lines>div,.preorder-balance-row{display:flex;justify-content:space-between;gap:10px;color:#72847c;font-size:11px}
.preorder-summary-lines strong,.preorder-balance-row strong{color:#435950}
.preorder-pos-form .preorder-total-row{min-height:54px;padding:12px 0!important;margin:0 0 8px;border-top:1px solid #e8f0ec;border-bottom:1px solid #e8f0ec;background:transparent;font-size:12px}
.preorder-pos-form .preorder-total-row strong{color:#c0394b!important;font-size:21px}
.preorder-balance-row{padding:0 0 12px;color:#5d7067}
.preorder-balance-row strong{color:#087f5b;font-weight:800}
.preorder-submit-panel{padding:0;border:0;background:transparent;box-shadow:none}
.preorder-submit-panel .btn{min-height:48px;border:0;border-radius:11px;background:#0aa879;box-shadow:0 7px 16px rgba(10,168,121,.18);font-size:13px;font-weight:700}
.preorder-submit-panel .btn:hover{background:#078e68}
.preorder-submit-panel .btn:disabled{opacity:.55}
.preorder-submit-panel .btn.is-submitting{cursor:wait}
.preorder-cancel-link{display:block;margin-top:10px;color:#899891;text-align:center;font-size:11px}
.preorder-form-error{margin:0 0 10px;padding:9px 10px;border-radius:8px;background:#fff0f1;color:#a84149;font-size:11px}
.preorder-audit-wrapper{max-width:1680px;margin:0 auto;padding-top:0}
.preorder-audit-card{padding:18px;border:1px solid #e1ebe6;border-radius:16px;background:#fff;box-shadow:0 5px 16px rgba(23,59,49,.045)}
.preorder-audit-heading{display:flex;align-items:center;justify-content:space-between;margin-bottom:12px}
.preorder-audit-heading h3{margin:4px 0 0;color:#244339;font-size:15px;font-weight:800}
.preorder-audit-heading>i{color:#07845f}
.preorder-edit-audit{padding:12px;margin:8px 0;border:1px solid #e3ece7;border-radius:9px;background:#fbfdfc}
.preorder-edit-audit>strong{color:#315b4a}
.preorder-edit-audit>small{float:right;color:#71827a}
.preorder-edit-audit>div{padding-top:8px;margin-top:8px;border-top:1px solid #e8f0ec}
.preorder-edit-audit span{white-space:pre-line}
.preorder-edit-audit i{margin:0 5px;color:#07845f}
@media(max-width:1099px) and (min-width:768px){.preorder-left-column{width:calc(72% - 7px);flex-basis:calc(72% - 7px)}.preorder-order-column{width:calc(28% - 7px);flex-basis:calc(28% - 7px)}.preorder-pos-form .pos-product-grid{grid-template-columns:repeat(auto-fill,minmax(125px,1fr));gap:10px}.preorder-pos-form .pos-product-card{min-height:165px}.preorder-pos-form .pos-product-card img,.preorder-pos-form .pos-product-placeholder{height:88px}}
@media(max-width:767px){
    .preorder-pos-page{padding:10px 0 18px}
    .preorder-pos-heading{padding:0 4px}
    .preorder-pos-heading h2{font-size:19px}
    .preorder-pos-page .pos-layout>.col-lg-8>.ibox>.ibox-content{padding:12px!important}
    .preorder-pos-form{flex-direction:column;gap:12px}
    .preorder-left-column,.preorder-order-column{width:100%;max-width:none;min-width:0;flex:none}
    .preorder-left-column,.preorder-catalog-column,.preorder-order-column{gap:12px}
    .preorder-schedule-panel,.preorder-checkout-fields,.preorder-cart-card,.preorder-customer-card,.preorder-order-summary{border-radius:13px}
    .preorder-pos-form .sale-mode-option{min-height:52px;gap:6px;padding:7px;font-size:11px}
    .preorder-pos-form .sale-mode-option i{width:27px;height:27px;flex-basis:27px;font-size:12px}
    .preorder-pos-form .sale-mode-option span{font-size:11px}
    .preorder-pos-form .sale-mode-panel:not([hidden]){display:block;height:auto;min-height:0;max-height:none;overflow:visible;padding:11px}
    .preorder-pos-form .pos-panel-heading{align-items:flex-start;flex-direction:column}
    .preorder-catalog-heading .form-control{width:100%}
    .preorder-pos-form .pos-product-grid{height:auto;max-height:none;grid-template-columns:repeat(2,minmax(0,1fr));gap:8px;overflow:visible}
    .preorder-pos-form .pos-product-card{min-height:152px;padding:8px}
    .preorder-pos-form .pos-product-card img,.preorder-pos-form .pos-product-placeholder{height:82px}
    .preorder-pos-form .pos-mobile-next{display:flex;min-height:44px;align-items:center;justify-content:center;margin-top:12px;border-color:#07845f;background:#fff;color:#087f5b}
    .preorder-custom-item-fields{grid-template-columns:repeat(2,minmax(0,1fr));gap:0 8px}
    .preorder-custom-item-fields .form-group:nth-child(3),.preorder-custom-item-fields .form-group:nth-child(4),.preorder-custom-item-fields .form-group:nth-child(5){grid-column:1/-1}
    .preorder-checkout-grid{grid-template-columns:1fr}
    .preorder-checkout-grid .preorder-notes-group{grid-column:1}
    .preorder-pos-form .preorder-discount-controls{grid-template-columns:84px minmax(0,1fr)}
    .preorder-cart-card{min-height:0;max-height:none}
    .preorder-cart-list{max-height:280px}
    .preorder-pos-form .preorder-order-summary{gap:0}
    .preorder-submit-panel .btn{min-height:50px}
}
@media(min-width:768px){
    .preorder-pos-form{gap:12px}
    .preorder-left-column{width:calc(70% - 6px)!important;max-width:calc(70% - 6px)!important;flex:0 0 calc(70% - 6px)!important}
    .preorder-order-column{width:calc(30% - 6px)!important;max-width:calc(30% - 6px)!important;flex:0 0 calc(30% - 6px)!important}
    .preorder-pos-form .sale-mode-panel{height:auto;min-height:0;max-height:calc(100vh - 280px)}
    .preorder-pos-form .pos-product-grid{height:auto;max-height:calc(100vh - 360px);flex:0 1 auto;grid-template-columns:repeat(auto-fill,minmax(132px,1fr));gap:9px}
    .preorder-pos-form .pos-product-card{min-height:158px}
    .preorder-pos-form .pos-product-card img,.preorder-pos-form .pos-product-placeholder{height:86px}
    .preorder-pos-form .form-control:not(.sr-only){min-height:42px}
    .preorder-pos-form textarea.form-control:not(.sr-only){min-height:72px}
    .preorder-pos-form .sale-mode-option,.preorder-checkout-fields button{min-height:44px}
}
@media(max-width:900px) and (min-width:768px){
    .preorder-left-column{width:calc(62% - 6px)!important;max-width:calc(62% - 6px)!important;flex-basis:calc(62% - 6px)!important}
    .preorder-order-column{width:calc(38% - 6px)!important;max-width:calc(38% - 6px)!important;flex-basis:calc(38% - 6px)!important}
    .preorder-cart-list table{min-width:300px!important}
}
</style>

<script>
(function () {
    const form = document.getElementById('preorderPosForm');
    if (!form) return;

    const editMode = form.dataset.mode === 'edit';
    const products = {{ \Illuminate\Support\Js::from($productOptions) }};
    const customers = {{ \Illuminate\Support\Js::from($customerOptions) }};
    const initialItems = {{ \Illuminate\Support\Js::from($initialItems) }};
    const initialCustomItems = {{ \Illuminate\Support\Js::from($initialCustomItems) }};
    let customItems = initialCustomItems.map((item) => ({ ...item }));
    const selected = new Map(initialItems.map((item) => [Number(item.product_id), Number(item.quantity)])
        .filter(([id, quantity]) => id && quantity > 0 && products.some((product) => Number(product.id) === id)));
    const productTypeField = document.getElementById('preorderOrderType');
    const customerModeField = document.getElementById('preorderCustomerMode');
    const productPanel = document.getElementById('preorderProductPanel');
    const customPanel = document.getElementById('preorderCustomPanel');
    const customItemsContainer = document.getElementById('preorderCustomItems');
    const cartItems = document.getElementById('preorderCartItems');
    const searchField = document.getElementById('preorderProductSearch');
    const typeButtons = document.querySelectorAll('[data-preorder-type]');
    const customerIdField = document.getElementById('preorderCustomerId');
    const newCustomerPanel = document.getElementById('preorderNewCustomerPanel');
    const existingCustomerPanel = document.getElementById('preorderExistingCustomerPanel');
    const errorBox = document.getElementById('preorderFormError');
    const submitButton = document.getElementById('preorderSubmit');
    const submitIcon = submitButton.querySelector('[data-submit-icon]');
    const submitLabel = submitButton.querySelector('[data-submit-label]');
    const downPaymentField = document.getElementById('preorderDownPayment');
    const materialTalanganField = document.getElementById('preorderMaterialTalangan');
    const downPaymentMethodGroup = document.getElementById('preorderDownPaymentMethodGroup');
    const downPaymentMethod = document.getElementById('preorderDownPaymentMethod');
    const amountPaid = Number(form.dataset.paid) || 0;
    let activeType = form.dataset.orderType === 'custom' ? 'custom' : 'product';
    let customerMode = customerModeField ? customerModeField.value : 'new';
    let activeCategory = 'Semua';
    let submissionStarted = false;

    const escapeHtml = (value) => String(value ?? '').replace(/[&<>"']/g, (character) => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;'
    }[character]));
    const money = (value) => 'Rp ' + Math.round(Number(value) || 0).toLocaleString('id-ID');
    const findProduct = (id) => products.find((product) => Number(product.id) === Number(id));

    function showError(message) {
        errorBox.textContent = message;
        errorBox.hidden = false;
    }

    function renderCategories() {
        const names = ['Semua', ...new Set(products.map((product) => product.category))];
        const tabs = document.getElementById('preorderCategoryTabs');
        tabs.innerHTML = names.map((name) =>
            `<button type="button" class="${name === activeCategory ? 'is-active' : ''}" data-category="${escapeHtml(name)}">${escapeHtml(name)}</button>`
        ).join('');
    }

    function renderProducts() {
        const query = searchField.value.trim().toLocaleLowerCase();
        const visible = products.filter((product) =>
            (activeCategory === 'Semua' || product.category === activeCategory)
            && product.name.toLocaleLowerCase().includes(query)
        );
        document.getElementById('preorderNoProducts').hidden = visible.length > 0;
        document.getElementById('preorderProductPicker').innerHTML = visible.map((product) => {
            const unavailable = !editMode && product.trackStock && product.available < 0.001;
            const image = product.image
                ? `<img src="${escapeHtml(product.image)}" alt="" loading="lazy">`
                : '<span class="pos-product-placeholder"><i class="fa fa-leaf"></i></span>';
            return `<button type="button" class="pos-product-card" data-product-id="${product.id}" ${unavailable ? 'disabled' : ''}>
                ${image}<span class="pos-product-name">${escapeHtml(product.name)}</span>
                <strong>${money(product.price)}${product.unit ? ` / ${escapeHtml(product.unit)}` : ''}</strong>
                <small>${escapeHtml(product.category)}${product.trackStock ? ` · Stok ${escapeHtml(product.available)}` : ''}</small>
            </button>`;
        }).join('');
    }

    function calculateTotals() {
        let subtotal = 0;
        selected.forEach((quantity, id) => {
            const product = findProduct(id);
            if (product) subtotal += product.price * quantity;
        });
        subtotal += customItems.reduce((sum, item) =>
            sum + (Number(item.quantity) || 0) * (Number(item.unit_price) || 0), 0);
        const discountInput = Math.max(0, Number(document.getElementById('preorderDiscount').value) || 0);
        const discount = document.getElementById('preorderDiscountType').value === 'percent'
            ? subtotal * Math.min(discountInput, 100) / 100
            : Math.min(discountInput, subtotal);
        return { subtotal, discount, total: Math.max(0, subtotal - discount) };
    }

    function renderCustomItems() {
        if (customItems.length === 0) {
            customItemsContainer.innerHTML = '<div class="preorder-custom-item-empty">Belum ada pesanan khusus. Tekan tombol tambah untuk memulai.</div>';
            return;
        }
        customItemsContainer.innerHTML = customItems.map((item, index) => `
            <article class="preorder-custom-item" data-custom-index="${index}">
                <div class="preorder-custom-item-heading">
                    <span><i class="fa fa-gift"></i> Pesanan khusus ${index + 1}</span>
                    <button type="button" class="preorder-remove-item" data-remove-custom-item="${index}" aria-label="Hapus pesanan khusus ${index + 1}"><i class="fa fa-trash"></i></button>
                </div>
                <div class="preorder-custom-item-fields">
                    <div class="form-group">
                        <label>Nama pesanan</label>
                        <input type="text" name="custom_items[${index}][name]" class="form-control" maxlength="255" value="${escapeHtml(item.name)}" data-custom-field data-custom-property="name" required>
                    </div>
                    <div class="form-group">
                        <label>Jumlah</label>
                        <input type="number" name="custom_items[${index}][quantity]" class="form-control" min="0.001" step="0.001" value="${escapeHtml(item.quantity ?? 1)}" data-custom-field data-custom-property="quantity" required>
                    </div>
                    <div class="form-group">
                        <label>Harga satuan (Rp)</label>
                        <input type="number" name="custom_items[${index}][unit_price]" class="form-control" data-format-money min="0.01" step="0.01" value="${escapeHtml(item.unit_price)}" data-custom-field data-custom-property="unit_price" required>
                    </div>
                    <div class="form-group">
                        <label>Deskripsi</label>
                        <textarea name="custom_items[${index}][description]" class="form-control" rows="2" maxlength="5000" data-custom-field data-custom-property="description" required>${escapeHtml(item.description)}</textarea>
                    </div>
                    <div class="form-group">
                        <label>Spesifikasi</label>
                        <textarea name="custom_items[${index}][specifications]" class="form-control" rows="2" maxlength="5000" data-custom-field data-custom-property="specifications" required>${escapeHtml(item.specifications)}</textarea>
                    </div>
                </div>
            </article>
        `).join('');
        customItemsContainer.querySelectorAll('[data-custom-field]').forEach((field) => {
            field.disabled = false;
            field.required = activeType === 'custom';
        });
    }

    function renderCart() {
        const rows = Array.from(selected.entries()).filter(([id]) => findProduct(id));
        const productRows = rows.map(([id, quantity], index) => {
            const product = findProduct(id);
            const max = !editMode && product.trackStock ? `max="${escapeHtml(product.available)}"` : '';
            return `<tr data-selected-product="${product.id}">
                <td>${escapeHtml(product.name)}</td>
                <td>${money(product.price)}</td>
                <td><input class="form-control pos-cart-quantity" type="number" name="items[${index}][quantity]" min="0.001" step="0.001" ${max} value="${escapeHtml(quantity)}" aria-label="Jumlah ${escapeHtml(product.name)}"><input type="hidden" name="items[${index}][product_id]" value="${product.id}"></td>
                <td>${money(product.price * quantity)}</td>
                <td><button type="button" class="preorder-remove-item" data-remove-product="${product.id}" aria-label="Hapus ${escapeHtml(product.name)}"><i class="fa fa-trash"></i></button></td>
            </tr>`;
        }).join('');
        const customRows = customItems.map((item, index) => {
            const quantity = Number(item.quantity) || 0;
            const price = Number(item.unit_price) || 0;
            return `<tr data-cart-custom-index="${index}">
                <td><input type="text" class="form-control preorder-cart-custom-input" value="${escapeHtml(item.name)}" maxlength="255" data-cart-custom-property="name" data-custom-index="${index}" aria-label="Nama pesanan khusus ${index + 1}"></td>
                <td><input type="number" class="form-control preorder-cart-custom-input" data-format-money value="${escapeHtml(item.unit_price)}" min="0.01" step="0.01" data-cart-custom-property="unit_price" data-custom-index="${index}" aria-label="Harga pesanan khusus ${index + 1}"></td>
                <td><input type="number" class="form-control preorder-cart-custom-input" value="${escapeHtml(item.quantity ?? 1)}" min="0.001" step="0.001" data-cart-custom-property="quantity" data-custom-index="${index}" aria-label="Jumlah pesanan khusus ${index + 1}"></td>
                <td data-custom-line-subtotal>${money(price * quantity)}</td>
                <td><button type="button" class="preorder-remove-item" data-remove-custom-item="${index}" aria-label="Hapus pesanan khusus ${index + 1}"><i class="fa fa-trash"></i></button></td>
            </tr>`;
        }).join('');
        cartItems.innerHTML = productRows + customRows;
        const emptyCart = rows.length === 0 && customItems.length === 0;
        const emptyCartMessage = document.getElementById('preorderEmptyCart');
        emptyCartMessage.textContent = 'Keranjang masih kosong.';
        emptyCartMessage.hidden = !emptyCart;
        cartItems.closest('table').hidden = emptyCart;
        updateTotals();
    }

    function updateTotals() {
        const { subtotal, discount, total } = calculateTotals();
        const downPayment = downPaymentField ? Math.max(0, Number(downPaymentField.value) || 0) : amountPaid;
        const payableTotal = total;
        document.getElementById('preorderSubtotal').textContent = money(subtotal);
        document.getElementById('preorderDiscountValue').textContent = '− ' + money(discount);
        document.getElementById('preorderTotal').textContent = money(total);
        document.getElementById('preorderPayableTotal').textContent = money(payableTotal);
        document.getElementById('preorderBalance').textContent = money(Math.max(0, payableTotal - downPayment));
        if (downPaymentMethodGroup) {
            downPaymentMethodGroup.hidden = downPayment <= 0;
            downPaymentMethod.disabled = downPayment <= 0;
            downPaymentMethod.required = downPayment > 0;
        }
        document.getElementById('preorderSubmit').disabled = selected.size === 0 && customItems.length === 0;
    }

    function setOrderType(type) {
        activeType = type;
        if (productTypeField) productTypeField.value = type;
        productPanel.hidden = type !== 'product';
        customPanel.hidden = type !== 'custom';
        customPanel.querySelectorAll('[data-custom-field]').forEach((field) => {
            field.disabled = false;
            field.required = type === 'custom';
        });
        document.getElementById('preorderAddCustomItem').disabled = type !== 'custom';
        renderCustomItems();
        typeButtons.forEach((button) => {
            const active = button.dataset.preorderType === type;
            button.classList.toggle('is-active', active);
            button.setAttribute('aria-selected', active ? 'true' : 'false');
        });
        renderCart();
    }

    function setCustomerMode(mode) {
        customerMode = mode;
        if (customerModeField) customerModeField.value = mode;
        const isExisting = mode === 'existing';
        newCustomerPanel.hidden = isExisting;
        existingCustomerPanel.hidden = !isExisting;
        newCustomerPanel.querySelectorAll('input, textarea').forEach((field) => {
            field.disabled = isExisting;
            field.required = !isExisting;
        });
        customerIdField.disabled = !isExisting;
        document.querySelectorAll('[data-customer-mode]').forEach((button) => {
            button.classList.toggle('is-active', button.dataset.customerMode === mode);
            button.setAttribute('aria-selected', button.dataset.customerMode === mode ? 'true' : 'false');
        });
        renderCustomers();
    }

    function renderCustomers() {
        if (!existingCustomerPanel) return;
        const query = document.getElementById('preorderCustomerSearch').value.trim().toLocaleLowerCase();
        const selectedId = customerIdField.value;
        const filtered = customers.filter((customer) =>
            `${customer.name} ${customer.phone || ''}`.toLocaleLowerCase().includes(query)
        );
        document.getElementById('preorderCustomerPicker').innerHTML = filtered.map((customer) =>
            `<button type="button" class="customer-option${String(customer.id) === String(selectedId) ? ' is-selected' : ''}" data-customer-id="${customer.id}">
                <strong>${escapeHtml(customer.name)}</strong><small>${escapeHtml(customer.phone || 'Tidak ada nomor telepon')}</small>
            </button>`
        ).join('') || '<p class="text-muted">Customer tidak ditemukan.</p>';
        const customer = customers.find((item) => String(item.id) === String(selectedId));
        document.getElementById('preorderCustomerHint').textContent = customer
            ? `Dipilih: ${customer.name}${customer.phone ? ' · ' + customer.phone : ''}`
            : 'Pilih customer dari daftar.';
    }

    function setDownPaymentMethod(method) {
        if (!downPaymentMethod) return;
        downPaymentMethod.value = method;
        document.querySelectorAll('[data-down-payment-method]').forEach((button) => {
            button.classList.toggle('is-active', button.dataset.downPaymentMethod === method);
        });
    }

    document.getElementById('preorderProductPicker').addEventListener('click', (event) => {
        const button = event.target.closest('[data-product-id]');
        if (!button) return;
        const product = findProduct(button.dataset.productId);
        if (!product) return;
        const currentQuantity = selected.get(Number(product.id)) || 0;
        let quantity = currentQuantity + 1;
        if (!editMode && currentQuantity === 0 && product.trackStock && product.available < 1) {
            quantity = product.available;
        }
        if (!editMode && product.trackStock && quantity > product.available) {
            showError(`Stok ${product.name} tidak mencukupi.`);
            return;
        }
        selected.set(Number(product.id), quantity);
        errorBox.hidden = true;
        renderCart();
    });

    document.getElementById('preorderAddCustomItem').addEventListener('click', () => {
        customItems.push({ name: '', description: '', specifications: '', quantity: 1, unit_price: '' });
        renderCustomItems();
        renderCart();
        customItemsContainer.querySelector(`[data-custom-index="${customItems.length - 1}"] input`)?.focus();
    });
    customItemsContainer.addEventListener('input', (event) => {
        const field = event.target.closest('[data-custom-property]');
        if (!field) return;
        const row = field.closest('[data-custom-index]');
        customItems[Number(row.dataset.customIndex)][field.dataset.customProperty] = field.value;
        renderCart();
    });
    customItemsContainer.addEventListener('click', (event) => {
        const button = event.target.closest('[data-remove-custom-item]');
        if (!button) return;
        customItems.splice(Number(button.dataset.removeCustomItem), 1);
        renderCustomItems();
        renderCart();
    });

    document.getElementById('preorderCategoryTabs').addEventListener('click', (event) => {
        const button = event.target.closest('[data-category]');
        if (!button) return;
        activeCategory = button.dataset.category;
        renderCategories();
        renderProducts();
    });
    searchField.addEventListener('input', renderProducts);
    cartItems.addEventListener('input', (event) => {
        const customInput = event.target.closest('[data-cart-custom-property]');
        if (customInput) {
            const index = Number(customInput.dataset.customIndex);
            const property = customInput.dataset.cartCustomProperty;
            customItems[index][property] = customInput.value;
            const row = customInput.closest('tr');
            const quantity = Number(customItems[index].quantity) || 0;
            const price = Number(customItems[index].unit_price) || 0;
            row.querySelector('[data-custom-line-subtotal]').textContent = money(quantity * price);
            const detailInput = customItemsContainer.querySelector(
                `[data-custom-index="${index}"] [data-custom-property="${property}"]`
            );
            if (detailInput) detailInput.value = customInput.value;
            updateTotals();
            return;
        }
        const input = event.target.closest('.pos-cart-quantity');
        if (!input) return;
        const row = input.closest('[data-selected-product]');
        const id = Number(row.dataset.selectedProduct);
        const product = findProduct(id);
        let quantity = Math.max(0.001, Number(input.value) || 0.001);
        if (!editMode && product.trackStock && quantity > product.available) {
            if (product.available < 0.001) {
                showError(`Stok ${product.name} tidak mencukupi.`);
                selected.delete(id);
                renderCart();
                return;
            }
            quantity = product.available;
            input.value = String(quantity);
        }
        selected.set(id, quantity);
        row.querySelector('td:nth-child(4)').textContent = money(product.price * quantity);
        updateTotals();
    });
    cartItems.addEventListener('click', (event) => {
        const customButton = event.target.closest('[data-remove-custom-item]');
        if (customButton) {
            customItems.splice(Number(customButton.dataset.removeCustomItem), 1);
            renderCustomItems();
            renderCart();
            return;
        }
        const button = event.target.closest('[data-remove-product]');
        if (!button) return;
        selected.delete(Number(button.dataset.removeProduct));
        renderCart();
    });
    typeButtons.forEach((button) => {
        button.addEventListener('click', () => {
            setOrderType(button.dataset.preorderType);
        });
    });
    document.querySelectorAll('[data-customer-mode]').forEach((button) => {
        button.addEventListener('click', () => setCustomerMode(button.dataset.customerMode));
    });
    if (existingCustomerPanel) {
        document.getElementById('preorderCustomerSearch').addEventListener('input', renderCustomers);
        document.getElementById('preorderCustomerPicker').addEventListener('click', (event) => {
            const button = event.target.closest('[data-customer-id]');
            if (!button) return;
            customerIdField.value = button.dataset.customerId;
            renderCustomers();
        });
    }
    document.querySelectorAll('[data-discount-type]').forEach((button) => {
        button.addEventListener('click', () => {
            document.getElementById('preorderDiscountType').value = button.dataset.discountType;
            document.querySelectorAll('[data-discount-type]').forEach((option) => {
                option.classList.toggle('is-active', option.dataset.discountType === button.dataset.discountType);
            });
            document.getElementById('preorderDiscount').max = button.dataset.discountType === 'percent' ? '100' : '';
            updateTotals();
        });
    });
    document.querySelectorAll('[data-down-payment-method]').forEach((button) => {
        button.addEventListener('click', () => setDownPaymentMethod(button.dataset.downPaymentMethod));
    });
    document.getElementById('preorderDiscount').addEventListener('input', updateTotals);
    materialTalanganField.addEventListener('input', updateTotals);
    if (downPaymentField) downPaymentField.addEventListener('input', updateTotals);
    const mobileNextButton = document.querySelector('[data-scroll-to="preorderCheckoutFields"]');
    if (mobileNextButton) {
        mobileNextButton.addEventListener('click', () => {
            document.getElementById('preorderCheckoutFields').scrollIntoView({ behavior: 'smooth', block: 'center' });
        });
    }
    form.addEventListener('submit', (event) => {
        if (submissionStarted) {
            event.preventDefault();
            return;
        }

        errorBox.hidden = true;
        const { subtotal, discount, total } = calculateTotals();
        const downPayment = downPaymentField ? Number(downPaymentField.value) || 0 : amountPaid;
        const materialTalangan = Math.max(0, Number(materialTalanganField.value) || 0);
        const payableTotal = total;
        const discountInput = Math.max(0, Number(document.getElementById('preorderDiscount').value) || 0);
        const discountType = document.getElementById('preorderDiscountType').value;
        if (selected.size === 0 && customItems.length === 0) {
            event.preventDefault();
            showError('Tambahkan minimal satu produk atau pesanan khusus.');
            return;
        }
        const incompleteCustomItem = customItems.find((item) =>
            !String(item.name || '').trim()
            || !String(item.description || '').trim()
            || !String(item.specifications || '').trim()
            || !(Number(item.quantity) > 0)
            || !(Number(item.unit_price) > 0)
        );
        if (incompleteCustomItem) {
            event.preventDefault();
            setOrderType('custom');
            showError('Lengkapi nama, deskripsi, spesifikasi, jumlah, dan harga untuk setiap pesanan khusus.');
            return;
        }
        if (!editMode && customerMode === 'existing' && !customerIdField.value) {
            event.preventDefault();
            showError('Pilih customer terdaftar terlebih dahulu.');
            return;
        }
        if (discountType === 'percent' && discountInput > 100) {
            event.preventDefault();
            showError('Diskon persentase tidak boleh lebih dari 100%.');
            return;
        }
        if (discount > subtotal || ((editMode || activeType === 'custom') && discount >= subtotal)) {
            event.preventDefault();
            showError('Diskon harus lebih kecil dari subtotal pesanan.');
            return;
        }
        if (materialTalangan > total) {
            event.preventDefault();
            showError('Material talangan tidak boleh melebihi total pre-order.');
            return;
        }
        if (downPaymentMethodGroup && downPayment > 0 && !downPaymentMethod.value) {
            event.preventDefault();
            showError('Pilih metode pembayaran untuk DP.');
            return;
        }
        if (!editMode && downPayment > total) {
            event.preventDefault();
            showError('DP tidak boleh melebihi total pre-order.');
            return;
        }
        if (editMode && total < amountPaid) {
            event.preventDefault();
            showError('Total baru tidak boleh kurang dari jumlah yang sudah dibayarkan.');
            return;
        }

        if (!editMode && productTypeField) {
            productTypeField.value = selected.size > 0 ? 'product' : 'custom';
        }
        submissionStarted = true;
        submitButton.disabled = true;
        submitButton.classList.add('is-submitting');
        submitButton.setAttribute('aria-busy', 'true');
        submitIcon.className = 'fa fa-spinner fa-spin';
        submitLabel.textContent = editMode ? 'Menyimpan perubahan...' : 'Menyimpan pre-order...';
    });

    renderCategories();
    renderProducts();
    document.querySelectorAll('[data-discount-type]').forEach((button) => {
        const active = button.dataset.discountType === document.getElementById('preorderDiscountType').value;
        button.classList.toggle('is-active', active);
    });
    document.getElementById('preorderDiscount').max =
        document.getElementById('preorderDiscountType').value === 'percent' ? '100' : '';
    if (downPaymentMethod) {
        setDownPaymentMethod(downPaymentMethod.value);
    }
    renderCustomItems();
    if (!editMode) setCustomerMode(customerMode);
    setOrderType(activeType);
}());
</script>
