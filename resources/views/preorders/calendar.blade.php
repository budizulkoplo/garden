@extends('layouts.app')

@section('title', $pageTitle)

@php
    $statusLabels = [
        'reserved' => 'Menunggu konfirmasi',
        'confirmed' => 'Dikonfirmasi',
        'ready' => 'Siap diambil',
        'completed' => 'Selesai',
        'cancelled' => 'Dibatalkan',
    ];
    $paymentStatusLabels = ['unpaid' => 'Belum DP', 'dp' => 'DP', 'paid' => 'Lunas'];
@endphp

@section('content')
    <div class="wrapper wrapper-content animated fadeInRight preorder-page">
        <div class="row">
            <div class="col-lg-12">
                @if (session('success'))
                    <div class="alert alert-success">{{ session('success') }}</div>
                @endif
                @if ($errors->any())
                    <div class="alert alert-danger">{{ $errors->first() }}</div>
                @endif
            </div>
        </div>

        <div class="row preorder-main-row">
            <div class="col-lg-8 preorder-calendar-column">
                <div class="ibox">
                    <div class="ibox-title preorder-calendar-title">
                        <h5>Jadwal {{ $monthName }}</h5>
                        <div class="preorder-calendar-controls">
                            <form method="GET" class="form-inline preorder-month-form">
                                <div class="form-group">
                                    <select name="month" class="form-control" aria-label="Pilih bulan" onchange="this.form.submit()">
                                        @foreach ([1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'] as $number => $label)
                                            <option value="{{ $number }}" @selected($selectedMonth === $number)>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="form-group">
                                    <select name="year" class="form-control" aria-label="Pilih tahun" onchange="this.form.submit()">
                                        @for ($year = now()->year - 2; $year <= now()->year + 2; $year++)
                                            <option value="{{ $year }}" @selected($selectedYear === $year)>{{ $year }}</option>
                                        @endfor
                                    </select>
                                </div>
                            </form>
                            <a class="btn btn-primary preorder-create-button" href="{{ route('preorders.create') }}">
                                <i class="fa fa-plus"></i> Buat Pre-order
                            </a>
                        </div>
                    </div>
                    <div class="ibox-content">
                        <div class="preorder-day-panel" id="preorderDayPanel" hidden>
                            <div class="preorder-day-panel-head">
                                <div><span class="preorder-kicker">Jadwal terpilih</span><strong id="preorderDayPanelTitle">Daftar order</strong></div>
                                <button type="button" class="btn btn-xs btn-default" id="preorderDayPanelClose">Tutup</button>
                            </div>
                            <div id="preorderDayPanelList"></div>
                        </div>
                        <div class="preorder-legend">
                            <span><i class="preorder-dot preorder-dot-reserved"></i> Menunggu konfirmasi</span>
                            <span><i class="preorder-dot preorder-dot-confirmed"></i> Dikonfirmasi</span>
                            <span><i class="preorder-dot preorder-dot-ready"></i> Siap diambil</span>
                            <span><i class="preorder-dot preorder-dot-overdue"></i> Terlambat</span>
                        </div>
                        <div id="preorderCalendar" class="preorder-calendar" aria-label="Kalender pengambilan pre-order"></div>
                    </div>
                </div>
            </div>

            <div class="col-lg-4 preorder-upcoming-column">
                <div class="ibox">
                    <div class="ibox-title">
                        <h5><i class="fa fa-bell"></i> Pengambilan mendekat</h5>
                    </div>
                    <div class="ibox-content">
                        @if ($overdueCount)
                            <div class="alert alert-danger">
                                <strong>{{ $overdueCount }} pesanan terlambat.</strong>
                                Hubungi customer untuk konfirmasi.
                            </div>
                        @elseif ($todayPickupCount)
                            <div class="alert alert-warning">
                                <strong>{{ $todayPickupCount }} pesanan dijadwalkan hari ini.</strong>
                            </div>
                        @endif

                        @forelse ($pickupOrders as $order)
                            <article class="preorder-alert-card {{ $order->pickup_at->isPast() ? 'is-overdue' : ($order->pickup_at->isToday() ? 'is-today' : '') }}" data-order-edit="{{ route('preorders.edit', $order) }}" role="link" tabindex="0">
                                <div class="preorder-alert-head">
                                    <div class="preorder-alert-customer">
                                        <strong><i class="fa fa-user-circle"></i> {{ $order->customer_name }}</strong>
                                        <small><i class="fa fa-hashtag"></i> {{ $order->order_number }}</small>
                                    </div>
                                    <span class="label {{ $order->pickup_at->isPast() ? 'label-danger' : ($order->pickup_at->isToday() ? 'label-warning' : 'label-primary') }}">
                                        {{ $order->pickup_at->isPast() ? 'Terlambat' : ($order->pickup_at->isToday() ? 'Hari ini' : $order->pickup_at->format('d/m')) }}
                                    </span>
                                </div>
                                <div class="preorder-alert-meta">
                                    <span class="pickup-meta-time"><i class="fa fa-clock-o"></i> Jadwal: <b>{{ $order->pickup_at->format('d/m/Y H:i') }}</b></span>
                                    <span class="pickup-meta-phone"><i class="fa fa-phone"></i> Telepon: <b>{{ $order->customer_phone ?: 'Tidak ada nomor' }}</b></span>
                                    <span class="pickup-meta-total"><i class="fa fa-money"></i> Total: <b>Rp {{ number_format((float) $order->total, 0, ',', '.') }}</b></span>
                                    <span class="pickup-meta-balance"><i class="fa fa-credit-card"></i> {{ $paymentStatusLabels[$order->payment_status] ?? $order->payment_status }} - sisa <b>Rp {{ number_format((float) $order->balance_due, 0, ',', '.') }}</b></span>
                                </div>
                                <ul class="preorder-items-list">
                                    @if ($order->items->isEmpty() && $order->customItems->isEmpty() && $order->order_type === 'custom')
                                        <li class="preorder-item-line"><i class="fa fa-gift"></i><span><b>Pesanan custom</b> {{ $order->title }}</span></li>
                                        <li class="preorder-item-line"><i class="fa fa-align-left"></i><span>{{ $order->description }}</span></li>
                                        <li class="preorder-item-line"><i class="fa fa-list-alt"></i><span><b>Spesifikasi</b> {{ $order->specifications }}</span></li>
                                    @endif
                                    @foreach ($order->customItems as $customItem)
                                        <li class="preorder-item-line"><i class="fa fa-gift"></i><span><b>{{ $customItem->name }}</b> · {{ $customItem->description }}<br><small>Spesifikasi: {{ $customItem->specifications }}</small></span><b class="preorder-item-quantity">x {{ rtrim(rtrim(number_format((float) $customItem->quantity, 3, ',', '.'), '0'), ',') }}</b></li>
                                    @endforeach
                                    @foreach ($order->items as $item)
                                        <li class="preorder-item-line"><i class="fa fa-cube"></i><span>{{ $item->product_name }}</span><b class="preorder-item-quantity">x {{ rtrim(rtrim(number_format((float) $item->quantity, 3, ',', '.'), '0'), ',') }}</b></li>
                                    @endforeach
                                </ul>
                                <span class="label {{ $order->status === 'ready' ? 'label-success' : ($order->status === 'confirmed' ? 'label-primary' : 'label-info') }} preorder-status-label">
                                    <i class="fa {{ $order->status === 'ready' ? 'fa-check-circle' : ($order->status === 'confirmed' ? 'fa-thumbs-up' : 'fa-hourglass-half') }}"></i> {{ $statusLabels[$order->status] ?? $order->status }}
                                </span>
                            </article>
                        @empty
                            <div class="preorder-empty">
                                <i class="fa fa-calendar-check-o"></i>
                                <p>Tidak ada pengambilan yang jatuh tempo atau mendekat dalam tiga hari.</p>
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>

        <div class="row" id="preorderOrders">
            <div class="col-lg-12">
                <div class="ibox">
                    <div class="ibox-title">
                        <h5>Daftar pesanan {{ $monthName }}</h5>
                    </div>
                    <div class="ibox-content table-responsive">
                        <table class="table table-hover js-datatable preorder-orders-table">
                            <thead>
                                <tr><th>Pengambilan</th><th>No. Pre-order / Customer</th><th>Produk / Pesanan</th><th>Total</th><th>Status &amp; Pembayaran</th><th>Tindakan</th></tr>
                            </thead>
                            <tbody>
                            @forelse ($monthOrders as $order)
                                <tr>
                                    <td data-order="{{ $order->pickup_at->timestamp }}">
                                        {{ $order->pickup_at->format('d/m/Y H:i') }}
                                        @if (! in_array($order->status, ['completed', 'cancelled'], true) && $order->pickup_at->isPast())
                                            <br><span class="label label-danger">Terlambat</span>
                                        @endif
                                    </td>
                                    <td>
                                        <strong>{{ $order->order_number }}</strong><br>
                                        {{ $order->customer_name }}<br>
                                        <small class="text-muted">{{ $order->customer_phone ?: 'Tidak ada nomor telepon' }}</small>
                                    </td>
                                    <td>
                                        @if ($order->items->isEmpty() && $order->customItems->isEmpty() && $order->order_type === 'custom')
                                            <strong>Custom: {{ $order->title }}</strong>
                                            <div>{{ $order->description }}</div>
                                            <small class="text-muted">Spesifikasi: {{ $order->specifications }}</small>
                                        @endif
                                        @foreach ($order->customItems as $customItem)
                                            <div><strong>Custom: {{ $customItem->name }}</strong> x {{ rtrim(rtrim(number_format((float) $customItem->quantity, 3, ',', '.'), '0'), ',') }}</div>
                                            <small class="text-muted">{{ $customItem->description }} · Spesifikasi: {{ $customItem->specifications }}</small>
                                        @endforeach
                                        @foreach ($order->items as $item)
                                            <div>{{ $item->product_name }} x {{ rtrim(rtrim(number_format((float) $item->quantity, 3, ',', '.'), '0'), ',') }}</div>
                                        @endforeach
                                    </td>
                                    <td>Rp {{ number_format((float) $order->total, 0, ',', '.') }}</td>
                                    <td>
                                        <span class="label label-{{ $order->status === 'completed' ? 'success' : ($order->status === 'cancelled' ? 'default' : ($order->status === 'ready' ? 'primary' : 'info')) }}">{{ $statusLabels[$order->status] ?? $order->status }}</span>
                                        <span class="label label-{{ $order->payment_status === 'paid' ? 'success' : ($order->payment_status === 'dp' ? 'warning' : 'default') }}">{{ $paymentStatusLabels[$order->payment_status] ?? $order->payment_status }}</span>
                                        <small class="preorder-balance">Sisa Rp {{ number_format((float) $order->balance_due, 0, ',', '.') }}</small>
                                        @if ($order->status === 'cancelled' && $order->cancellation_reason)
                                            <small class="text-danger" title="Keterangan pembatalan">Alasan batal: {{ $order->cancellation_reason }}</small>
                                        @endif
                                    </td>
                                    <td>
                                        <div class="preorder-table-actions">
                                            @if (in_array($order->status, ['reserved', 'confirmed', 'ready'], true))
                                                <a class="btn btn-xs btn-warning" href="{{ route('preorders.edit', $order) }}"><i class="fa fa-pencil"></i> Edit</a>
                                            @endif
                                            @if ($order->status === 'reserved')
                                                <form method="POST" action="{{ route('preorders.status', $order) }}">
                                                    @csrf
                                                    <input type="hidden" name="status" value="confirmed">
                                                    <button class="btn btn-xs btn-primary" type="submit">Konfirmasi</button>
                                                </form>
                                            @endif
                                            @if (in_array($order->status, ['reserved', 'confirmed'], true))
                                                <form method="POST" action="{{ route('preorders.status', $order) }}">
                                                    @csrf
                                                    <input type="hidden" name="status" value="ready">
                                                    <button class="btn btn-xs btn-success" type="submit">Siap diambil</button>
                                                </form>
                                            @endif
                                            @if ($order->status === 'ready')
                                                <form method="POST" action="{{ route('preorders.status', $order) }}" class="preorder-pay-form">
                                                    @csrf
                                                    <input type="hidden" name="status" value="completed">
                                                    <input type="hidden" name="return_to" value="pos">
                                                    <span class="text-muted">{{ (float) $order->amount_paid > 0 ? 'Pelunasan' : 'Tunai / lunas' }}</span>
                                                    <select name="payment_method" class="form-control input-sm" aria-label="Metode pembayaran">
                                                        <option value="cash">Tunai</option><option value="transfer">Transfer</option><option value="card">Kartu</option><option value="qris">QRIS</option><option value="ewallet">E-wallet</option>
                                                    </select>
                                                    <input type="number" data-format-money name="amount_received" class="form-control input-sm" min="{{ $order->balance_due }}" step="0.01" value="{{ $order->balance_due }}" aria-label="Jumlah pembayaran" required>
                                                    <button class="btn btn-xs btn-primary" type="submit"><i class="fa fa-check"></i> {{ (float) $order->amount_paid > 0 ? 'Diambil dan dilunasi' : 'Diambil dan dibayar' }}</button>
                                                </form>
                                            @endif
                                            @if (in_array($order->status, ['reserved', 'confirmed', 'ready'], true))
                                                <form method="POST" action="{{ route('preorders.status', $order) }}" class="preorder-cancel-form">
                                                    @csrf
                                                    <input type="hidden" name="status" value="cancelled">
                                                    <details>
                                                        <summary class="btn btn-xs btn-default">Batalkan</summary>
                                                        <div class="preorder-cancel-reason">
                                                            <label for="cancel-reason-{{ $order->id }}">Keterangan pembatalan</label>
                                                            <textarea id="cancel-reason-{{ $order->id }}" name="cancellation_reason" class="form-control input-sm" rows="2" minlength="3" maxlength="1000" required placeholder="Contoh: customer tidak mengambil pesanan dan sudah dihubungi."></textarea>
                                                            <small>Stok akan dikembalikan. DP yang sudah dibayar tidak otomatis dikembalikan.</small>
                                                            <button class="btn btn-xs btn-danger" type="submit">Simpan pembatalan</button>
                                                        </div>
                                                    </details>
                                                </form>
                                            @endif
                                            <a class="btn btn-xs btn-default" href="{{ route('preorders.receipt', $order) }}"><i class="fa fa-print"></i> Nota Order</a>
                                            @if ($order->pos_sale_id)
                                                <a class="btn btn-xs btn-default" href="{{ route('pos.receipt', $order->pos_sale_id) }}">Nota Pelunasan</a>
                                                <a class="btn btn-xs btn-success" href="{{ route('pos.receipt.pdf', $order->pos_sale_id) }}">PDF Pelunasan</a>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="text-center text-muted">Belum ada pre-order pada bulan ini.</td></tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="preorder-modal-overlay" id="preorderModal" aria-hidden="true">
        <div class="preorder-modal" role="dialog" aria-modal="true" aria-labelledby="preorderModalTitle">
            <div class="preorder-modal-head">
                <div>
                    <span class="preorder-kicker">Stok dicadangkan setelah disimpan</span>
                    <h3 id="preorderModalTitle">Buat Pre-order</h3>
                </div>
                <button type="button" class="preorder-modal-close" id="closePreOrder" aria-label="Tutup">&times;</button>
            </div>
            <form method="POST" action="{{ route('preorders.store') }}" id="preorderForm" enctype="multipart/form-data">
                @csrf
                <input type="hidden" name="order_type" id="preorderType" value="product">
                <div class="preorder-modal-body">
                    <div class="row preorder-customer-row">
                        <div class="col-md-6 form-group">
                            <label for="pickupAt">Tanggal dan waktu pengambilan</label>
                            <input type="datetime-local" name="pickup_at" id="pickupAt" class="form-control" required>
                        </div>
                        <div class="col-md-6 form-group preorder-customer-section">
                            <label>Customer</label>
                            <input type="hidden" name="customer_mode" id="preorderCustomerMode" value="new">
                            <input type="hidden" name="customer_id" id="preorderCustomerId" value="">
                            <div class="preorder-customer-switch" role="tablist" aria-label="Pilih customer">
                                <button type="button" class="is-active" data-preorder-customer-mode="new" role="tab" aria-selected="true"><i class="fa fa-plus"></i> Customer baru</button>
                                <button type="button" data-preorder-customer-mode="existing" role="tab" aria-selected="false">Existing</button>
                            </div>
                            <div id="preorderNewCustomerPanel">
                                <div class="form-group"><label for="customerName">Nama customer</label><input type="text" name="customer_name" id="customerName" class="form-control" maxlength="255" required></div>
                                <div class="form-group"><label for="customerPhone">Nomor telepon</label><input type="text" name="customer_phone" id="customerPhone" class="form-control" maxlength="50" required></div>
                                <div class="form-group"><label for="customerAddress">Alamat</label><textarea name="customer_address" id="customerAddress" class="form-control" rows="2" maxlength="2000" required></textarea></div>
                            </div>
                            <div id="preorderExistingCustomerPanel" class="preorder-existing-customer" hidden>
                                <input type="search" id="preorderCustomerSearch" class="form-control" placeholder="Cari nama atau nomor telepon..." aria-label="Cari customer pre-order">
                                <div id="preorderCustomerPicker" class="preorder-customer-grid"></div>
                                <small id="preorderCustomerHint" class="text-muted">Pilih customer dari daftar.</small>
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="preorderReferencePhoto">Foto contoh produk (opsional)</label>
                        <input type="file" name="reference_photo" id="preorderReferencePhoto" class="form-control" accept="image/jpeg,image/png,image/webp">
                        <small class="text-muted">Format JPG, PNG, atau WebP, maksimal 5 MB.</small>
                    </div>

                    <div class="preorder-type-switch" role="tablist" aria-label="Jenis pre-order">
                        <button type="button" class="is-active" data-preorder-type="product" role="tab" aria-selected="true"><i class="fa fa-cubes"></i> Produk</button>
                        <button type="button" data-preorder-type="custom" role="tab" aria-selected="false"><i class="fa fa-pencil-square-o"></i> Custom</button>
                    </div>
                    <div id="preorderProductMode">
                    <div class="preorder-products-head">
                        <div>
                            <h4>Produk pesanan</h4>
                            <small class="text-muted">Ketuk produk untuk menambahkannya. Ketuk lagi untuk menambah jumlah.</small>
                        </div>
                    </div>
                    <input type="search" id="preorderProductSearch" class="form-control preorder-product-search" placeholder="Cari nama produk..." aria-label="Cari produk pre-order">
                    <div id="preorderCategoryTabs" class="preorder-category-tabs" role="tablist" aria-label="Kategori produk"></div>
                    <div id="preorderProductPicker" class="preorder-product-picker"></div>
                    <div class="preorder-selected-heading"><strong>Produk dipilih</strong><span id="preorderSelectedCount">0 item</span></div>
                    <div id="preorderItems"></div>
                    </div>
                    <div id="preorderCustomMode" hidden>
                        <div class="form-group">
                            <label for="preorderCustomTitle">Nama pesanan custom</label>
                            <input type="text" name="custom_title" id="preorderCustomTitle" class="form-control" maxlength="255" disabled>
                        </div>
                        <div class="form-group">
                            <label for="preorderEstimatedPrice">Estimasi harga (Rp)</label>
                            <input type="number" data-format-money name="estimated_price" id="preorderEstimatedPrice" class="form-control" min="0.01" step="0.01" disabled>
                        </div>
                        <div class="form-group">
                            <label for="preorderCustomDescription">Deskripsi</label>
                            <textarea name="custom_description" id="preorderCustomDescription" class="form-control" rows="2" maxlength="5000" disabled></textarea>
                        </div>
                        <div class="form-group">
                            <label for="preorderCustomSpecifications">Spesifikasi pesanan</label>
                            <textarea name="custom_specifications" id="preorderCustomSpecifications" class="form-control" rows="2" maxlength="5000" disabled></textarea>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="preorderDiscountType">Jenis diskon</label>
                        <select name="discount_type" id="preorderDiscountType" class="form-control">
                            <option value="amount">Nominal (Rp)</option>
                            <option value="percent">Persentase (%)</option>
                        </select>
                        <label for="preorderDiscount" id="preorderDiscountLabel" class="m-t-xs">Diskon (Rp)</label>
                        <input type="number" data-format-money name="discount" id="preorderDiscount" class="form-control" min="0" step="0.01" value="0">
                    </div>
                    <div class="preorder-total">
                        <span>Total pre-order</span>
                        <strong id="preorderTotal">Rp 0</strong>
                    </div>
                    <div class="row">
                        <div class="col-sm-6 form-group">
                            <label for="preorderDownPayment">DP awal (opsional, Rp)</label>
                            <input type="number" data-format-money name="down_payment" id="preorderDownPayment" class="form-control" min="0" step="0.01" value="0">
                            <small id="preorderBalanceSummary" class="text-muted">Sisa pembayaran: Rp 0</small>
                        </div>
                        <div class="col-sm-6 form-group" id="preorderDownPaymentMethodGroup" hidden>
                            <label for="preorderDownPaymentMethod">Metode pembayaran DP</label>
                            <select name="down_payment_method" id="preorderDownPaymentMethod" class="form-control">
                                <option value="">Pilih metode</option>
                                <option value="cash">Tunai</option><option value="transfer">Transfer</option><option value="card">Kartu</option><option value="qris">QRIS</option><option value="ewallet">E-wallet</option>
                            </select>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="preorderNotes">Catatan</label>
                        <textarea name="notes" id="preorderNotes" class="form-control" rows="2" maxlength="1000"></textarea>
                    </div>
                </div>
                <div class="preorder-modal-footer">
                    <button class="btn btn-default" type="button" id="cancelPreOrder">Batal</button>
                    <button class="btn btn-primary" type="submit">Simpan &amp; Cadangkan Stok</button>
                </div>
            </form>
        </div>
    </div>
@endsection

@section('scripts')
    @parent
    <style>
        .preorder-kicker { font-size:11px; font-weight:700; letter-spacing:.08em; text-transform:uppercase; }
        .preorder-calendar-title { display:flex; align-items:center; justify-content:space-between; gap:16px; }
        .preorder-calendar-controls { display:flex; align-items:center; justify-content:flex-end; gap:10px; }
        .preorder-month-form { display:flex; align-items:center; gap:8px; margin:0; }
        .preorder-month-form .form-group { margin:0; }
        .preorder-calendar-title select { min-width:120px; }
        .preorder-create-button { min-height:40px; padding:8px 14px; white-space:nowrap; }
        .preorder-legend { display:flex; flex-wrap:wrap; gap:12px 18px; margin-bottom:16px; font-size:12px; }
        .preorder-dot { display:inline-block; width:9px; height:9px; margin-right:5px; border-radius:50%; }
        .preorder-dot-reserved { background:#0ea5a4; }
        .preorder-dot-confirmed { background:#059669; }
        .preorder-dot-ready { background:#16a34a; }
        .preorder-dot-overdue { background:#dc2626; }
        .preorder-calendar { display:grid; grid-template-columns:repeat(7,minmax(0,1fr)); gap:8px; }
        .preorder-weekday { padding:9px 4px; color:#52645c; background:#f1f7f4; border-radius:7px; text-align:center; font-size:12px; font-weight:700; }
        .preorder-day { display:flex; width:100%; min-height:128px; flex-direction:column; align-items:stretch; justify-content:flex-start; padding:8px; overflow:hidden; color:#263a33; background:#fff; border:1px solid #e3ece7; border-radius:8px; text-align:left; }
        .preorder-day:hover:not(:disabled),.preorder-day:focus { border-color:#059669; box-shadow:0 0 0 2px rgba(5,150,105,.12); outline:0; }
        .preorder-day:disabled { cursor:default; opacity:.72; }
        .preorder-day.is-outside { background:#f8faf9; color:#91a29a; }
        .preorder-day.is-today { border:2px solid #059669; }
        .preorder-day-top { display:grid; width:100%; flex:0 0 auto; grid-template-columns:minmax(0,1fr) auto; grid-template-areas:"date count" "add add"; align-items:start; gap:4px; font-weight:700; }
        .preorder-day-number { grid-area:date; align-self:start; justify-self:start; }
        .preorder-day-count { display:inline-flex; min-width:20px; height:20px; align-items:center; justify-content:center; padding:0 5px; color:#fff; background:#047857; border-radius:12px; font-size:11px; }
        .preorder-day-top .preorder-day-count { grid-area:count; align-self:start; justify-self:end; }
        .preorder-day-events { display:grid; gap:5px; margin-top:8px; }
        .preorder-day-event { display:grid; grid-template-columns:auto minmax(0,1fr); align-items:center; gap:5px; padding:4px 5px; overflow:hidden; color:#854d0e; background:#fef3c7; border-left:3px solid #f59e0b; border-radius:4px; font-size:10px; }
        .preorder-event-time { color:#315b4a; font-weight:700; white-space:nowrap; }
        .preorder-event-customer { min-width:0; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
        .preorder-day-event.is-ready { color:#166534; background:#fef3c7; border-left-color:#16a34a; }
        .preorder-day-event.is-overdue { color:#991b1b; background:#fef3c7; border-left-color:#dc2626; }
        .preorder-day-event.is-completed { color:#475569; background:#fef3c7; border-left-color:#94a3b8; }
        .preorder-day-event.is-cancelled { color:#6b7280; background:#fef3c7; border-left-color:#9ca3af; text-decoration:line-through; }
        .preorder-alert-card { padding:13px 0; border-bottom:1px solid #e8f0ec; }
        .preorder-alert-card:last-child { border-bottom:0; }
        .preorder-alert-card.is-overdue { border-left:3px solid #dc2626; padding-left:10px; }
        .preorder-alert-card.is-today { border-left:3px solid #d97706; padding-left:10px; }
        .preorder-alert-head,.preorder-status-actions,.preorder-products-head,.preorder-total { display:flex; align-items:center; justify-content:space-between; gap:8px; }
        .preorder-alert-customer strong { display:block; color:#174b3b; font-size:14px; }
        .preorder-alert-customer strong i { margin-right:4px; color:#07845f; }
        .preorder-alert-head small { display:block; margin-top:4px; color:#72847a; font-size:11px; }
        .preorder-alert-head small i { color:#0e7490; }
        .preorder-alert-meta { display:grid; gap:6px; margin-top:10px; color:#40534a; font-size:12px; }
        .preorder-alert-meta span { display:flex; align-items:center; gap:6px; }
        .preorder-alert-meta i { width:15px; text-align:center; }
        .pickup-meta-time i { color:#2563eb; }.pickup-meta-time b { color:#1d4ed8; }
        .pickup-meta-phone i { color:#0891b2; }.pickup-meta-phone b { color:#0e7490; }
        .pickup-meta-total i { color:#7c3aed; }.pickup-meta-total b { color:#6d28d9; }
        .pickup-meta-balance i { color:#d97706; }.pickup-meta-balance b { color:#b45309; }
        .preorder-items-list { display:grid; gap:5px; margin:10px 0; padding:0; color:#334a40; font-size:12px; list-style:none; }
        .preorder-item-line { display:flex; align-items:flex-start; gap:7px; padding:6px 8px; border-radius:6px; background:#f1f8f4; }
        .preorder-item-line>i { width:14px; padding-top:2px; color:#059669; text-align:center; }
        .preorder-item-line>span { flex:1; }.preorder-item-quantity { padding:1px 6px; border-radius:10px; background:#d1fae5; color:#047857; white-space:nowrap; }
        .preorder-status-label { display:inline-flex; align-items:center; gap:5px; padding:5px 8px; }
        .preorder-table-actions { display:flex; flex-wrap:wrap; align-items:center; gap:5px; min-width:190px; }
        .preorder-table-actions form { display:flex; flex-wrap:wrap; align-items:center; gap:5px; margin:0; }
        .preorder-cancel-form details { position:relative; }
        .preorder-cancel-form summary { display:list-item; cursor:pointer; list-style:none; }
        .preorder-cancel-form summary::-webkit-details-marker { display:none; }
        .preorder-cancel-reason { position:absolute; z-index:5; top:26px; right:0; width:260px; padding:10px; border:1px solid #dce5e1; border-radius:7px; background:#fff; box-shadow:0 5px 16px rgba(22,44,35,.14); }
        .preorder-cancel-reason label,.preorder-cancel-reason small { display:block; margin-bottom:6px; }
        .preorder-cancel-reason .btn { margin-top:8px; }
        .preorder-pay-form select { width:110px; }
        .preorder-pay-form input { width:120px; }
        .preorder-empty { padding:28px 10px; color:#71827a; text-align:center; }
        .preorder-empty i { display:block; margin-bottom:8px; color:#059669; font-size:26px; }
        .preorder-main-row { display:grid; grid-template-columns:minmax(0,2fr) minmax(320px,1fr); align-items:stretch; }
        .preorder-main-row > [class*="col-"] { width:auto; float:none; min-width:0; }
        .preorder-main-row > .col-lg-8 > .ibox,
        .preorder-main-row > .col-lg-4 > .ibox { height:100%; margin-bottom:0; }
        .preorder-main-row > .col-lg-4 > .ibox { display:flex; min-height:0; flex-direction:column; }
        .preorder-main-row > .col-lg-4 > .ibox > .ibox-content { min-height:0; flex:1 1 auto; overflow-y:auto; scrollbar-width:thin; }
        .preorder-main-row > .col-lg-4 > .ibox > .ibox-content > .alert:first-child { flex:0 0 auto; }
        .preorder-day-panel { padding:11px; margin-bottom:12px; border:1px solid #dce9e3; border-radius:9px; background:#f8fcfa; }
        .preorder-day-panel .preorder-kicker { color:#07845f; }
        .preorder-day-panel-head { display:flex; align-items:center; justify-content:space-between; gap:8px; margin-bottom:8px; }
        .preorder-day-panel-head strong { display:block; margin-top:3px; color:#1f493b; font-size:14px; }
        .preorder-day-order { display:block; padding:9px; margin-top:7px; border:1px solid #e2eee8; border-left:3px solid #059669; border-radius:7px; background:#fff; color:#30483e; text-decoration:none; }
        .preorder-day-order:hover { border-color:#059669; background:#effaf5; text-decoration:none; }
        .preorder-day-order strong,.preorder-day-order small { display:block; }
        .preorder-day-order small { margin-top:3px; color:#71827a; }
        .preorder-day-order .label { float:right; margin-top:-2px; }
        .preorder-day-empty { padding:12px 4px; color:#71827a; font-size:12px; }
        .preorder-alert-card[data-order-edit] { cursor:pointer; }
        .preorder-day-add { display:inline-flex; width:100%; min-height:32px; grid-area:add; align-items:center; justify-content:center; gap:6px; padding:0 10px; border:1px solid #07845f; border-radius:8px; background:#07845f; color:#fff; font-size:11px; font-weight:700; line-height:1; white-space:nowrap; cursor:pointer; box-sizing:border-box; }
        .preorder-day-add:hover,.preorder-day-add:focus { background:#066c4e; border-color:#066c4e; color:#fff; outline:0; }
        .preorder-day-add .fa { font-size:13px; }
        .preorder-main-row { display:grid !important; grid-template-columns:minmax(0,2fr) minmax(320px,1fr); align-items:stretch; }
        .preorder-main-row > .preorder-calendar-column,
        .preorder-main-row > .preorder-upcoming-column { display:flex; min-width:0; min-height:0; float:none; width:auto; }
        .preorder-main-row > .preorder-calendar-column > .ibox,
        .preorder-main-row > .preorder-upcoming-column > .ibox { display:flex; width:100%; min-height:0; flex:1 1 auto; flex-direction:column; margin-bottom:0; }
        .preorder-main-row > .preorder-upcoming-column > .ibox > .ibox-content { min-height:0; flex:1 1 auto; overflow-y:auto; overflow-x:hidden; scrollbar-width:thin; }
        .preorder-modal-overlay { position:fixed; inset:0; z-index:2200; display:none; align-items:center; justify-content:center; padding:20px; background:rgba(2,44,34,.58); }
        .preorder-modal-overlay.is-open { display:flex; }
        .preorder-modal { width:min(780px,100%); max-height:calc(100vh - 40px); overflow:hidden; background:#fff; border-radius:12px; box-shadow:0 20px 60px rgba(0,0,0,.22); }
        .preorder-modal-head,.preorder-modal-footer { display:flex; align-items:center; justify-content:space-between; gap:14px; padding:16px 22px; }
        .preorder-modal-head { color:#fff; background:linear-gradient(135deg,#064e3b,#059669); }
        .preorder-modal-head h3 { margin:5px 0 0; color:#fff; }
        .preorder-modal-close { color:#fff; background:transparent; border:0; font-size:28px; line-height:1; }
        .preorder-modal-body { max-height:calc(100vh - 170px); overflow:auto; padding:20px 22px; }
        .preorder-modal-footer { justify-content:flex-end; border-top:1px solid #e8f0ec; }
        .preorder-products-head { margin:8px 0 12px; }
        .preorder-products-head h4 { margin:0 0 4px; }
        .preorder-type-switch { display:grid; grid-template-columns:1fr 1fr; gap:8px; margin-bottom:16px; }
        .preorder-type-switch button { min-height:44px; border:1px solid #dce9e2; border-radius:9px; background:#fff; color:#43584d; font-weight:600; }
        .preorder-type-switch button.is-active { border-color:#07845f; background:#eaf8f1; color:#087f5b; box-shadow:inset 0 0 0 1px #07845f; }
        .preorder-customer-switch { display:flex; gap:6px; margin:0 0 8px; }
        .preorder-customer-switch button { min-height:36px; padding:7px 10px; border:1px solid #dce9e2; border-radius:8px; background:#fff; color:#43584d; }
        .preorder-customer-switch button.is-active { border-color:#07845f; background:#eaf8f1; color:#087f5b; font-weight:600; }
        .preorder-existing-customer { padding:8px; border:1px solid #e5eee9; border-radius:8px; background:#fbfdfc; }
        .preorder-customer-grid { display:grid; grid-template-columns:repeat(auto-fill,minmax(140px,1fr)); gap:6px; max-height:130px; overflow:auto; margin:7px 0; }
        .preorder-customer-option { min-width:0; padding:7px 9px; border:1px solid #e1ebe5; border-radius:7px; background:#fff; text-align:left; }
        .preorder-customer-option.is-selected { border-color:#07845f; background:#eaf8f1; }
        .preorder-customer-option strong,.preorder-customer-option small { display:block; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
        .preorder-customer-option small { margin-top:3px; color:#71827a; }
        .preorder-item-row { display:grid; grid-template-columns:minmax(0,1fr) 110px 38px; gap:9px; align-items:center; margin-bottom:8px; padding:9px; background:#f7faf8; border:1px solid #e5eee9; border-radius:8px; }
        .preorder-item-row .form-group { margin:0; }
        .preorder-item-summary { min-width:0; }
        .preorder-item-summary strong { display:block; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
        .preorder-item-summary small { color:#74857d; }
        .preorder-product-search { margin-bottom:8px; }
        .preorder-category-tabs { display:flex; gap:6px; margin-bottom:10px; overflow-x:auto; padding:2px 1px 8px; white-space:nowrap; -webkit-overflow-scrolling:touch; }
        .preorder-category-tabs button { flex:0 0 auto; min-height:38px; padding:8px 13px; border:1px solid #dce9e2; border-radius:999px; background:#fff; color:#43584d; }
        .preorder-category-tabs button.is-active { border-color:#07845f; background:#07845f; color:#fff; }
        .preorder-product-picker { display:grid; grid-template-columns:repeat(auto-fill,minmax(140px,1fr)); gap:9px; max-height:270px; overflow:auto; padding:1px 2px 8px; }
        .preorder-product-card { position:relative; display:flex; min-width:0; flex-direction:column; gap:5px; padding:8px; border:1px solid #e1ebe5; border-radius:10px; background:#fff; color:#34443d; text-align:left; }
        .preorder-product-card:hover:not(:disabled),.preorder-product-card.is-selected { border-color:#07845f; box-shadow:0 0 0 1px #07845f; }
        .preorder-product-card:disabled { opacity:.5; cursor:not-allowed; }
        .preorder-product-card img,.preorder-product-placeholder { width:100%; height:76px; border-radius:7px; object-fit:cover; }
        .preorder-product-placeholder { display:grid; place-items:center; background:#eff8f3; color:#5aa888; font-size:24px; }
        .preorder-product-card strong { color:#087f5b; }
        .preorder-product-card small { color:#71827a; }
        .preorder-product-badge { position:absolute; top:12px; right:12px; display:grid; min-width:23px; height:23px; place-items:center; padding:0 5px; border-radius:99px; background:#07845f; color:#fff; font-weight:700; }
        .preorder-selected-heading { display:flex; justify-content:space-between; gap:8px; margin:8px 0; }
        .preorder-total { padding:14px 0; margin:4px 0 16px; border-top:1px solid #e8f0ec; font-size:15px; }
        .preorder-total strong { color:#047857; font-size:20px; }
        /* Keep the calendar on the left and the upcoming-orders panel on the right. */
        @media (min-width:992px) {
            .preorder-main-row {
                display:grid !important;
                grid-template-columns:minmax(0, 2fr) minmax(320px, 1fr) !important;
                grid-template-rows:minmax(0, 1fr) !important;
                grid-auto-flow:row !important;
                align-items:stretch !important;
                direction:ltr !important;
                width:100% !important;
                margin-left:0 !important;
                margin-right:0 !important;
            }
            .preorder-main-row > .preorder-calendar-column,
            .preorder-main-row > .preorder-upcoming-column {
                position:static !important;
                display:flex !important;
                width:auto !important;
                max-width:none !important;
                min-width:0 !important;
                margin:0 !important;
                float:none !important;
                box-sizing:border-box !important;
            }
            .preorder-main-row > .preorder-calendar-column {
                grid-column:1 !important;
                grid-row:1 !important;
                order:1 !important;
            }
            .preorder-main-row > .preorder-upcoming-column {
                grid-column:2 !important;
                grid-row:1 !important;
                order:2 !important;
            }
            .preorder-main-row > .preorder-calendar-column > .ibox,
            .preorder-main-row > .preorder-upcoming-column > .ibox {
                width:100% !important;
                height:100% !important;
                min-height:0 !important;
                margin-bottom:0 !important;
            }
            .preorder-main-row > .preorder-upcoming-column > .ibox {
                display:flex !important;
                flex-direction:column !important;
            }
            .preorder-main-row > .preorder-upcoming-column > .ibox > .ibox-content {
                flex:1 1 auto !important;
                min-height:0 !important;
                overflow-y:auto !important;
                overflow-x:hidden !important;
                scrollbar-width:thin;
            }
            /* The calendar determines the row height; the order list must not enlarge it. */
            .preorder-main-row {
                grid-template-rows:auto !important;
                align-items:start !important;
            }
            .preorder-main-row > .preorder-calendar-column,
            .preorder-main-row > .preorder-calendar-column > .ibox {
                height:auto !important;
                align-self:start !important;
            }
            .preorder-main-row > .preorder-upcoming-column {
                height:var(--preorder-calendar-height, 0px) !important;
                max-height:var(--preorder-calendar-height, 0px) !important;
                align-self:start !important;
            }
            .preorder-main-row > .preorder-upcoming-column > .ibox {
                height:100% !important;
                max-height:100% !important;
            }
        }
        @media (max-width:991px) { .preorder-main-row { display:block !important; } .preorder-main-row > .preorder-upcoming-column { margin-top:14px; } .preorder-day { min-height:105px; padding:6px; } .preorder-day-event { font-size:9px; } }
        @media (max-width:600px) { .preorder-calendar-title { align-items:flex-start; flex-direction:column; } .preorder-calendar-controls { width:100%; align-items:stretch; flex-direction:column; } .preorder-month-form { display:grid; grid-template-columns:1fr 1fr; } .preorder-calendar-title select { width:100%; min-width:0; } .preorder-create-button { width:100%; min-height:48px; } .preorder-calendar { gap:4px; } .preorder-weekday { font-size:10px; } .preorder-day { min-height:78px; padding:4px; } .preorder-day-top { gap:3px; } .preorder-day-events { gap:2px; margin-top:4px; } .preorder-day-event { grid-template-columns:1fr; gap:1px; padding:2px; font-size:8px; } .preorder-event-time,.preorder-event-customer { max-width:100%; } .preorder-day-add { width:26px; height:26px; min-height:26px; flex-basis:26px; padding:0; border-radius:50%; font-size:19px; } .preorder-day-add span { display:none; } .preorder-day-count { min-width:17px; height:17px; font-size:9px; } .preorder-item-row { grid-template-columns:minmax(0,1fr) 82px 34px; gap:6px; padding:7px; } .preorder-product-picker { grid-template-columns:repeat(2,minmax(0,1fr)); gap:7px; max-height:230px; } .preorder-product-card { padding:7px; } .preorder-product-card img,.preorder-product-placeholder { height:68px; } }

        .preorder-page { max-width:1800px; margin:0 -5px; padding:16px 10px 30px; }
        .preorder-page > .row { margin-right:0; margin-left:0; }
        .preorder-page > .row + .row { margin-top:16px; }
        .preorder-page > .row > .col-lg-12 { width:100%; padding:0; }
        .preorder-page .ibox { margin-bottom:0; }
        .preorder-main-row { display:grid !important; grid-template-columns:minmax(0,2fr) minmax(320px,1fr) !important; gap:16px; width:100%; margin:0 !important; align-items:stretch !important; }
        .preorder-main-row > .preorder-calendar-column,
        .preorder-main-row > .preorder-upcoming-column { display:flex !important; min-width:0; width:auto !important; max-width:none !important; margin:0 !important; padding:0; float:none; box-sizing:border-box; }
        .preorder-main-row > .preorder-calendar-column > .ibox,
        .preorder-main-row > .preorder-upcoming-column > .ibox { width:100%; margin:0; }
        .preorder-main-row > .preorder-upcoming-column > .ibox > .ibox-content { overflow-x:hidden; }
        #preorderOrders { margin:16px 0 0 !important; }
        #preorderOrders > .col-lg-12 { width:100%; padding:0; float:none; }
        #preorderOrders .table-responsive { margin:0; }
        .preorder-day-add { box-sizing:border-box; }

        @media (max-width:991px) {
            .preorder-main-row { display:grid !important; grid-template-columns:minmax(0,1fr) !important; gap:16px; }
            .preorder-main-row > .preorder-calendar-column,
            .preorder-main-row > .preorder-upcoming-column { grid-column:1 !important; grid-row:auto !important; height:auto !important; max-height:none !important; }
            .preorder-main-row > .preorder-calendar-column > .ibox,
            .preorder-main-row > .preorder-upcoming-column > .ibox { height:auto !important; max-height:none !important; }
            .preorder-main-row > .preorder-upcoming-column > .ibox > .ibox-content { overflow:visible !important; }
        }
    </style>
    <script>
        (function () {
            const calendarData = {{ \Illuminate\Support\Js::from($calendarMap) }};
            const products = {{ \Illuminate\Support\Js::from($products->map(fn ($product) => [
                'id' => $product->id,
                'name' => $product->name,
                'category' => $product->category?->name ?? 'Lainnya',
                'image' => $product->image_path ? asset('storage/' . $product->image_path) : null,
                'sku' => $product->sku,
                'price' => (float) $product->selling_price,
                'unit' => $product->unit,
                'stock' => (float) $product->available_quantity,
                'track_stock' => $product->track_stock,
            ])->values()) }};
            const month = {{ $selectedMonth }};
            const year = {{ $selectedYear }};
            const editBaseUrl = @json(url('/pre-order'));
            const createOrderUrl = @json(route('preorders.create'));
            const customers = {{ \Illuminate\Support\Js::from($customers->map(fn ($customer) => [
                'id' => $customer->id,
                'name' => $customer->name,
                'phone' => $customer->phone,
                'address' => $customer->address,
            ])->values()) }};
            const calendar = document.getElementById('preorderCalendar');
            const modal = document.getElementById('preorderModal');
            const form = document.getElementById('preorderForm');
            const dayPanel = document.getElementById('preorderDayPanel');
            const dayPanelTitle = document.getElementById('preorderDayPanelTitle');
            const dayPanelList = document.getElementById('preorderDayPanelList');
            const preorderTypeInput = document.getElementById('preorderType');
            const preorderCustomerMode = document.getElementById('preorderCustomerMode');
            const preorderCustomerId = document.getElementById('preorderCustomerId');
            const customerNameInput = document.getElementById('customerName');
            const customerPhoneInput = document.getElementById('customerPhone');
            const customerAddressInput = document.getElementById('customerAddress');
            const dayNames = ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'];
            const statusLabels = {
                reserved: 'Menunggu konfirmasi',
                confirmed: 'Dikonfirmasi',
                ready: 'Siap diambil',
                completed: 'Selesai',
                cancelled: 'Dibatalkan'
            };
            const formatter = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 });
            const selectedProducts = new Map();
            let activeProductCategory = 'Semua';

            function formatMoney(value) {
                return 'Rp ' + formatter.format(value || 0);
            }

            function createCalendar() {
                dayNames.forEach((name) => {
                    const weekday = document.createElement('div');
                    weekday.className = 'preorder-weekday';
                    weekday.textContent = name;
                    calendar.appendChild(weekday);
                });

                const firstDay = new Date(year, month - 1, 1);
                const offset = (firstDay.getDay() + 6) % 7;
                const daysInMonth = new Date(year, month, 0).getDate();
                const today = new Date();
                const todayString = [
                    today.getFullYear(),
                    String(today.getMonth() + 1).padStart(2, '0'),
                    String(today.getDate()).padStart(2, '0')
                ].join('-');
                const totalCells = Math.ceil((offset + daysInMonth) / 7) * 7;

                for (let cellIndex = 0; cellIndex < totalCells; cellIndex += 1) {
                    const dayNumber = cellIndex - offset + 1;
                    const day = document.createElement('button');
                    day.type = 'button';
                    day.className = 'preorder-day';

                    if (dayNumber < 1 || dayNumber > daysInMonth) {
                        day.classList.add('is-outside');
                        day.disabled = true;
                        calendar.appendChild(day);
                        continue;
                    }

                    const date = `${year}-${String(month).padStart(2, '0')}-${String(dayNumber).padStart(2, '0')}`;
                    const orders = calendarData[date] || [];
                    const top = document.createElement('div');
                    top.className = 'preorder-day-top';
                    const number = document.createElement('span');
                    number.className = 'preorder-day-number';
                    number.textContent = String(dayNumber);
                    top.appendChild(number);
                    if (orders.length) {
                        const count = document.createElement('span');
                        count.className = 'preorder-day-count';
                        count.textContent = String(orders.length);
                        top.appendChild(count);
                    }
                    if (date >= todayString) {
                        const addOrder = document.createElement('span');
                        addOrder.className = 'preorder-day-add';
                        addOrder.innerHTML = '<i class="fa fa-plus" aria-hidden="true"></i><span>Buat Order</span>';
                        addOrder.title = 'Tambah order pada tanggal ini';
                        addOrder.setAttribute('aria-label', 'Tambah order pada tanggal ini');
                        addOrder.addEventListener('click', (event) => {
                            event.stopPropagation();
                            window.location.href = `${createOrderUrl}?pickup_date=${encodeURIComponent(date)}`;
                        });
                        top.appendChild(addOrder);
                    }
                    day.appendChild(top);

                    if (date === todayString) day.classList.add('is-today');
                    const eventList = document.createElement('div');
                    eventList.className = 'preorder-day-events';
                    orders.slice(0, 3).forEach((order) => {
                        const event = document.createElement('span');
                        event.className = 'preorder-day-event';
                        if (order.status === 'ready') event.classList.add('is-ready');
                        if (date < todayString && !['completed', 'cancelled'].includes(order.status)) event.classList.add('is-overdue');
                        if (order.status === 'completed') event.classList.add('is-completed');
                        if (order.status === 'cancelled') event.classList.add('is-cancelled');
                        const eventTime = document.createElement('span');
                        eventTime.className = 'preorder-event-time';
                        eventTime.textContent = order.pickup_time;
                        const eventCustomer = document.createElement('span');
                        eventCustomer.className = 'preorder-event-customer';
                        eventCustomer.textContent = order.order_type === 'custom' ? order.title : order.customer_name;
                        event.append(eventTime, eventCustomer);
                        event.title = `${order.order_number} · ${order.customer_name} · ${statusLabels[order.status] || order.status}`;
                        event.addEventListener('click', (clickEvent) => {
                            clickEvent.stopPropagation();
                            window.location.href = `${editBaseUrl}/${order.id}/edit`;
                        });
                        eventList.appendChild(event);
                    });
                    if (orders.length > 3) {
                        const more = document.createElement('small');
                        more.textContent = `+${orders.length - 3} lainnya`;
                        eventList.appendChild(more);
                    }
                    day.appendChild(eventList);
                    day.addEventListener('click', () => renderDayOrders(date));
                    calendar.appendChild(day);
                }
            }

            function renderDayOrders(date) {
                const orders = calendarData[date] || [];
                const dateLabel = new Date(`${date}T12:00:00`).toLocaleDateString('id-ID', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
                dayPanelTitle.textContent = `Order ${dateLabel}`;
                dayPanelList.innerHTML = orders.map((order) => `
                    <a class="preorder-day-order" href="${editBaseUrl}/${order.id}/edit">
                        <span class="label label-${order.status === 'ready' ? 'success' : (order.status === 'confirmed' ? 'primary' : 'info')}">${escapeHtml(statusLabels[order.status] || order.status)}</span>
                        <strong>${escapeHtml(order.pickup_time)} · ${escapeHtml(order.order_type === 'custom' ? order.title : order.customer_name)}</strong>
                        <small>${escapeHtml(order.order_number)} · ${formatMoney(order.total)} · klik untuk edit</small>
                    </a>
                `).join('') || '<div class="preorder-day-empty">Tidak ada order pada tanggal ini.</div>';
                dayPanel.hidden = false;
                dayPanel.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            }

            function recalculateTotal() {
                let subtotal = 0;
                if (preorderTypeInput.value === 'custom') {
                    subtotal = Number(document.getElementById('preorderEstimatedPrice').value || 0);
                } else {
                    document.querySelectorAll('.preorder-item-row').forEach((row) => {
                        const product = products.find((item) => item.id === Number(row.querySelector('.preorder-product').value));
                        const quantity = Number(row.querySelector('.preorder-quantity').value || 0);
                        subtotal += (product?.price || 0) * quantity;
                    });
                }
                const discountInput = document.getElementById('preorderDiscount');
                const discountValue = Number(discountInput.value || 0);
                const discountType = document.getElementById('preorderDiscountType').value;
                const isCustomOrder = preorderTypeInput.value === 'custom';
                const maxDiscountValue = discountType === 'percent'
                    ? (isCustomOrder && subtotal > 0 ? Math.max(Math.floor(((subtotal - 0.01) / subtotal) * 10000) / 100, 0) : 100)
                    : (isCustomOrder ? Math.max(subtotal - 0.01, 0) : subtotal);
                discountInput.max = maxDiscountValue.toFixed(2);
                discountInput.setCustomValidity(discountValue > maxDiscountValue
                    ? (isCustomOrder ? 'Diskon harus lebih kecil dari subtotal.' : 'Diskon tidak boleh melebihi subtotal.')
                    : '');
                const discount = discountType === 'percent'
                    ? subtotal * Math.min(discountValue, 100) / 100
                    : Math.min(discountValue, subtotal);
                const total = Math.max(subtotal - discount, 0);
                const downPaymentInput = document.getElementById('preorderDownPayment');
                const downPayment = Number(downPaymentInput.value || 0);
                downPaymentInput.max = Math.max(total - 0.01, 0).toFixed(2);
                downPaymentInput.setCustomValidity(downPayment > 0 && downPayment >= total
                    ? 'DP harus lebih kecil dari total pre-order.'
                    : '');
                document.getElementById('preorderTotal').textContent = formatMoney(total);
                document.getElementById('preorderBalanceSummary').textContent = `Sisa pembayaran: ${formatMoney(Math.max(total - downPayment, 0))}`;
                const paymentMethod = document.getElementById('preorderDownPaymentMethod');
                const hasDownPayment = downPayment > 0;
                document.getElementById('preorderDownPaymentMethodGroup').hidden = !hasDownPayment;
                paymentMethod.required = hasDownPayment;
            }

            function escapeHtml(value) {
                return String(value).replace(/[&<>"']/g, (char) => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[char]));
            }

            function renderPreorderCustomerPicker() {
                const query = document.getElementById('preorderCustomerSearch').value.trim().toLocaleLowerCase('id');
                const holder = document.getElementById('preorderCustomerPicker');
                const matches = customers.filter((customer) => `${customer.name} ${customer.phone || ''} ${customer.address || ''}`.toLocaleLowerCase('id').includes(query));
                holder.innerHTML = matches.map((customer) => `
                    <button type="button" class="preorder-customer-option ${Number(preorderCustomerId.value) === Number(customer.id) ? 'is-selected' : ''}" data-preorder-customer-id="${customer.id}">
                        <strong>${escapeHtml(customer.name)}</strong><small>${escapeHtml(customer.phone || 'Tanpa nomor telepon')} · ${escapeHtml(customer.address || 'Alamat belum diisi')}</small>
                    </button>
                `).join('') || '<small class="text-muted">Customer tidak ditemukan.</small>';
            }

            function setPreorderCustomerMode(mode) {
                const isExisting = mode === 'existing';
                preorderCustomerMode.value = mode;
                document.getElementById('preorderExistingCustomerPanel').hidden = !isExisting;
                document.getElementById('preorderNewCustomerPanel').hidden = isExisting;
                customerNameInput.disabled = isExisting;
                customerPhoneInput.disabled = isExisting;
                customerAddressInput.disabled = isExisting;
                customerNameInput.required = !isExisting;
                customerPhoneInput.required = !isExisting;
                customerAddressInput.required = !isExisting;
                if (!isExisting) preorderCustomerId.value = '';
                if (isExisting) renderPreorderCustomerPicker();
                document.querySelectorAll('[data-preorder-customer-mode]').forEach((button) => {
                    const active = button.dataset.preorderCustomerMode === mode;
                    button.classList.toggle('is-active', active);
                    button.setAttribute('aria-selected', active ? 'true' : 'false');
                });
            }

            function renderProductCategories() {
                const categories = ['Semua', ...new Set(products.map((product) => product.category || 'Lainnya'))];
                const tabs = document.getElementById('preorderCategoryTabs');
                if (!categories.includes(activeProductCategory)) activeProductCategory = 'Semua';
                tabs.innerHTML = categories.map((category) => `
                    <button type="button" class="${category === activeProductCategory ? 'is-active' : ''}" data-product-category="${escapeHtml(category)}" role="tab" aria-selected="${category === activeProductCategory ? 'true' : 'false'}">${escapeHtml(category)}</button>
                `).join('');
            }

            function renderProductPicker() {
                const search = document.getElementById('preorderProductSearch').value.trim().toLocaleLowerCase('id');
                const holder = document.getElementById('preorderProductPicker');
                const visibleProducts = products.filter((product) => {
                    const inCategory = activeProductCategory === 'Semua' || (product.category || 'Lainnya') === activeProductCategory;
                    return inCategory && product.name.toLocaleLowerCase('id').includes(search);
                });
                holder.innerHTML = visibleProducts.map((product) => {
                    const quantity = selectedProducts.get(product.id) || 0;
                    const outOfStock = product.track_stock && product.stock <= 0;
                    return `
                        <button type="button" class="preorder-product-card ${quantity ? 'is-selected' : ''}" data-preorder-product="${product.id}" ${outOfStock ? 'disabled' : ''} aria-pressed="${quantity > 0}">
                            ${product.image ? `<img src="${escapeHtml(product.image)}" alt="">` : '<span class="preorder-product-placeholder"><i class="fa fa-leaf"></i></span>'}
                            ${quantity ? `<span class="preorder-product-badge">${quantity}</span>` : ''}
                            <strong>${escapeHtml(product.name)}</strong>
                            <small>${formatMoney(product.price)}${product.track_stock ? ` · stok ${product.stock} ${escapeHtml(product.unit)}` : ` / ${escapeHtml(product.unit)}`}</small>
                        </button>
                    `;
                }).join('') || '<p class="text-muted">Produk tidak ditemukan.</p>';
            }

            function renderSelectedProducts() {
                const holder = document.getElementById('preorderItems');
                const selected = [...selectedProducts.entries()];
                document.getElementById('preorderSelectedCount').textContent = `${selected.length} produk`;
                holder.innerHTML = selected.map(([productId, quantity], index) => {
                    const product = products.find((item) => item.id === productId);
                    if (!product) return '';
                    return `
                        <div class="preorder-item-row" data-selected-product="${product.id}">
                            <input type="hidden" class="preorder-product" name="items[${index}][product_id]" value="${product.id}">
                            <div class="preorder-item-summary"><strong>${escapeHtml(product.name)}</strong><small>${formatMoney(product.price)} / ${escapeHtml(product.unit)}</small></div>
                            <input type="number" class="form-control preorder-quantity" name="items[${index}][quantity]" min="0.001" ${product.track_stock ? `max="${product.stock}"` : ''} step="0.001" value="${quantity}" aria-label="Jumlah ${escapeHtml(product.name)}">
                            <button type="button" class="btn btn-default btn-sm" data-remove-product="${product.id}" aria-label="Hapus ${escapeHtml(product.name)}">&times;</button>
                        </div>
                    `;
                }).join('') || '<p class="text-muted">Belum ada produk dipilih.</p>';
                recalculateTotal();
            }

            function addItemRow(productId) {
                const product = products.find((item) => item.id === Number(productId));
                if (!product) return;
                const nextQuantity = (selectedProducts.get(product.id) || 0) + 1;
                if (product.track_stock && nextQuantity > product.stock) {
                    if (window.toastr) window.toastr.error(`Stok ${product.name} tidak mencukupi.`);
                    return;
                }
                selectedProducts.set(product.id, nextQuantity);
                renderProductPicker();
                renderSelectedProducts();
            }

            function openModal(date) {
                form.reset();
                setPreorderCustomerMode('new');
                setPreorderType('product');
                const now = new Date();
                const defaultPickup = new Date(`${date}T12:00:00`);
                if (defaultPickup <= now) defaultPickup.setTime(now.getTime() + 60 * 60 * 1000);
                const localDate = [
                    defaultPickup.getFullYear(),
                    String(defaultPickup.getMonth() + 1).padStart(2, '0'),
                    String(defaultPickup.getDate()).padStart(2, '0')
                ].join('-');
                const localTime = [
                    String(defaultPickup.getHours()).padStart(2, '0'),
                    String(defaultPickup.getMinutes()).padStart(2, '0')
                ].join(':');
                document.getElementById('pickupAt').value = `${localDate}T${localTime}`;
                document.getElementById('preorderItems').replaceChildren();
                selectedProducts.clear();
                activeProductCategory = 'Semua';
                document.getElementById('preorderProductSearch').value = '';
                renderProductCategories();
                renderProductPicker();
                renderSelectedProducts();
                recalculateTotal();
                modal.classList.add('is-open');
                modal.setAttribute('aria-hidden', 'false');
                document.getElementById('customerName').focus();
            }

            function setPreorderType(type) {
                preorderTypeInput.value = type;
                const isCustom = type === 'custom';
                document.getElementById('preorderProductMode').hidden = isCustom;
                document.getElementById('preorderCustomMode').hidden = !isCustom;
                ['preorderCustomTitle', 'preorderEstimatedPrice', 'preorderCustomDescription', 'preorderCustomSpecifications'].forEach((id) => {
                    const input = document.getElementById(id);
                    input.disabled = !isCustom;
                    input.required = isCustom && ['preorderCustomTitle', 'preorderEstimatedPrice', 'preorderCustomDescription', 'preorderCustomSpecifications'].includes(id);
                });
                if (isCustom) {
                    selectedProducts.clear();
                    renderProductPicker();
                    renderSelectedProducts();
                }
                document.querySelectorAll('[data-preorder-type]').forEach((button) => {
                    const active = button.dataset.preorderType === type;
                    button.classList.toggle('is-active', active);
                    button.setAttribute('aria-selected', active ? 'true' : 'false');
                });
                document.querySelector('#preorderForm button[type="submit"]').textContent = isCustom
                    ? 'Simpan Pre-order Custom'
                    : 'Simpan & Cadangkan Stok';
                recalculateTotal();
            }

            function closeModal() {
                modal.classList.remove('is-open');
                modal.setAttribute('aria-hidden', 'true');
            }

            document.querySelectorAll('[data-preorder-type]').forEach((button) => {
                button.addEventListener('click', () => setPreorderType(button.dataset.preorderType));
            });
            document.getElementById('preorderCategoryTabs').addEventListener('click', (event) => {
                const button = event.target.closest('[data-product-category]');
                if (!button) return;
                activeProductCategory = button.dataset.productCategory;
                renderProductCategories();
                renderProductPicker();
            });
            document.getElementById('preorderProductSearch').addEventListener('input', renderProductPicker);
            document.getElementById('preorderProductPicker').addEventListener('click', (event) => {
                const card = event.target.closest('[data-preorder-product]');
                if (card && !card.disabled) addItemRow(Number(card.dataset.preorderProduct));
            });
            document.getElementById('preorderItems').addEventListener('click', (event) => {
                const remove = event.target.closest('[data-remove-product]');
                if (!remove) return;
                selectedProducts.delete(Number(remove.dataset.removeProduct));
                renderProductPicker();
                renderSelectedProducts();
            });
            document.getElementById('preorderItems').addEventListener('input', (event) => {
                if (!event.target.matches('.preorder-quantity')) return;
                const row = event.target.closest('[data-selected-product]');
                if (!row) return;
                selectedProducts.set(Number(row.dataset.selectedProduct), Number(event.target.value || 0));
                recalculateTotal();
                renderProductPicker();
            });
            document.getElementById('preorderDiscount').addEventListener('input', recalculateTotal);
            document.getElementById('preorderDiscountType').addEventListener('change', function () {
                const isPercent = this.value === 'percent';
                document.getElementById('preorderDiscountLabel').textContent = isPercent ? 'Diskon (%)' : 'Diskon (Rp)';
                document.getElementById('preorderDiscount').max = isPercent ? '100' : '';
                recalculateTotal();
            });
            document.getElementById('preorderDownPayment').addEventListener('input', recalculateTotal);
            document.getElementById('preorderEstimatedPrice').addEventListener('input', recalculateTotal);
            document.getElementById('closePreOrder').addEventListener('click', closeModal);
            document.getElementById('cancelPreOrder').addEventListener('click', closeModal);
            modal.addEventListener('click', (event) => {
                if (event.target === modal) closeModal();
            });
            document.addEventListener('keydown', (event) => {
                if (event.key === 'Escape' && modal.classList.contains('is-open')) closeModal();
            });
            document.querySelectorAll('[data-preorder-customer-mode]').forEach((button) => {
                button.addEventListener('click', () => setPreorderCustomerMode(button.dataset.preorderCustomerMode));
            });
            document.getElementById('preorderCustomerSearch').addEventListener('input', renderPreorderCustomerPicker);
            document.getElementById('preorderCustomerPicker').addEventListener('click', (event) => {
                const option = event.target.closest('[data-preorder-customer-id]');
                if (!option) return;
                preorderCustomerId.value = option.dataset.preorderCustomerId;
                renderPreorderCustomerPicker();
                const customer = customers.find((item) => Number(item.id) === Number(preorderCustomerId.value));
                document.getElementById('preorderCustomerHint').textContent = customer
                    ? `Dipilih: ${customer.name}${customer.phone ? ' · ' + customer.phone : ''}`
                    : 'Pilih customer dari daftar.';
            });
            document.getElementById('preorderDayPanelClose').addEventListener('click', () => {
                dayPanel.hidden = true;
            });
            document.querySelectorAll('[data-order-edit]').forEach((card) => {
                card.addEventListener('click', () => {
                    window.location.href = card.dataset.orderEdit;
                });
                card.addEventListener('keydown', (event) => {
                    if (event.key === 'Enter' || event.key === ' ') {
                        event.preventDefault();
                        window.location.href = card.dataset.orderEdit;
                    }
                });
            });
            form.addEventListener('submit', (event) => {
                if (preorderCustomerMode.value === 'existing' && !preorderCustomerId.value) {
                    event.preventDefault();
                    if (window.toastr) window.toastr.error('Pilih customer dari daftar terlebih dahulu.');
                }
            });

            renderProductCategories();
            renderProductPicker();
            createCalendar();

            const preorderMainRow = document.querySelector('.preorder-main-row');
            const preorderCalendarBox = document.querySelector('.preorder-calendar-column > .ibox');
            function syncPreorderUpcomingHeight() {
                if (!preorderMainRow || !preorderCalendarBox) return;
                if (window.innerWidth < 992) {
                    preorderMainRow.style.removeProperty('--preorder-calendar-height');
                    return;
                }
                const calendarHeight = Math.ceil(preorderCalendarBox.getBoundingClientRect().height);
                preorderMainRow.style.setProperty('--preorder-calendar-height', `${calendarHeight}px`);
            }
            syncPreorderUpcomingHeight();
            window.addEventListener('resize', syncPreorderUpcomingHeight);
            if (window.ResizeObserver) {
                new ResizeObserver(syncPreorderUpcomingHeight).observe(preorderCalendarBox);
            }
        }());
    </script>
@endsection
