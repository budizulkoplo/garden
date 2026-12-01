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

        <div class="row">
            <div class="col-lg-12">
                <div class="ibox">
                    <div class="ibox-content preorder-banner">
                        <div>
                            <span class="preorder-kicker">Pesanan unit toko</span>
                            <h2>Kalender Pre-order</h2>
                            <p>Atur pesanan, cadangkan stok, dan pantau jadwal pengambilan customer.</p>
                            @if ($products->isEmpty())
                                <small>Untuk pre-order produk, tambahkan produk dahulu. Order custom bisa dibuat dari <a href="{{ route('pos.index') }}">menu Penjualan</a>.</small>
                            @endif
                        </div>
                        <button class="btn btn-white btn-lg" type="button" id="newPreOrder" @disabled($products->isEmpty())>
                            <i class="fa fa-plus"></i> Buat Pre-order
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-lg-8">
                <div class="ibox">
                    <div class="ibox-title preorder-calendar-title">
                        <h5>Jadwal {{ $monthName }}</h5>
                        <form method="GET" class="form-inline">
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
                    </div>
                    <div class="ibox-content">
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

            <div class="col-lg-4">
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
                            <article class="preorder-alert-card {{ $order->pickup_at->isPast() ? 'is-overdue' : ($order->pickup_at->isToday() ? 'is-today' : '') }}">
                                <div class="preorder-alert-head">
                                    <div>
                                        <strong>{{ $order->customer_name }}</strong>
                                        <small>{{ $order->order_number }}</small>
                                    </div>
                                    <span class="label {{ $order->pickup_at->isPast() ? 'label-danger' : ($order->pickup_at->isToday() ? 'label-warning' : 'label-primary') }}">
                                        {{ $order->pickup_at->isPast() ? 'Terlambat' : ($order->pickup_at->isToday() ? 'Hari ini' : $order->pickup_at->format('d/m')) }}
                                    </span>
                                </div>
                                <div class="preorder-alert-meta">
                                    <span><i class="fa fa-clock-o"></i> {{ $order->pickup_at->format('d/m/Y H:i') }}</span>
                                    <span><i class="fa fa-phone"></i> {{ $order->customer_phone ?: 'Tidak ada nomor' }}</span>
                                    <span><i class="fa fa-money"></i> Rp {{ number_format((float) $order->total, 0, ',', '.') }}</span>
                                    <span><i class="fa fa-credit-card"></i> {{ $paymentStatusLabels[$order->payment_status] ?? $order->payment_status }} · sisa Rp {{ number_format((float) $order->balance_due, 0, ',', '.') }}</span>
                                </div>
                                <ul class="preorder-items-list">
                                    @if ($order->order_type === 'custom')
                                        <li><strong>Custom:</strong> {{ $order->title }}</li>
                                        <li>{{ $order->description }}</li>
                                        <li><strong>Spesifikasi:</strong> {{ $order->specifications }}</li>
                                    @endif
                                    @foreach ($order->items as $item)
                                        <li>{{ $item->product_name }} × {{ rtrim(rtrim(number_format((float) $item->quantity, 3, ',', '.'), '0'), ',') }}</li>
                                    @endforeach
                                </ul>
                                <span class="label {{ $order->status === 'ready' ? 'label-success' : ($order->status === 'confirmed' ? 'label-primary' : 'label-info') }}">
                                    {{ $statusLabels[$order->status] ?? $order->status }}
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
                        <table class="table table-hover">
                            <thead>
                                <tr><th>Pengambilan</th><th>No. Pre-order / Customer</th><th>Produk / Pesanan</th><th>Total</th><th>Status &amp; Pembayaran</th><th>Tindakan</th></tr>
                            </thead>
                            <tbody>
                            @forelse ($monthOrders as $order)
                                <tr>
                                    <td>{{ $order->pickup_at->format('d/m/Y H:i') }}</td>
                                    <td>
                                        <strong>{{ $order->order_number }}</strong><br>
                                        {{ $order->customer_name }}<br>
                                        <small class="text-muted">{{ $order->customer_phone ?: 'Tidak ada nomor telepon' }}</small>
                                    </td>
                                    <td>
                                        @if ($order->order_type === 'custom')
                                            <strong>Custom: {{ $order->title }}</strong>
                                            <div>{{ $order->description }}</div>
                                            <small class="text-muted">Spesifikasi: {{ $order->specifications }}</small>
                                        @endif
                                        @foreach ($order->items as $item)
                                            <div>{{ $item->product_name }} × {{ rtrim(rtrim(number_format((float) $item->quantity, 3, ',', '.'), '0'), ',') }}</div>
                                        @endforeach
                                    </td>
                                    <td>Rp {{ number_format((float) $order->total, 0, ',', '.') }}</td>
                                    <td>
                                        <span class="label label-{{ $order->status === 'completed' ? 'success' : ($order->status === 'cancelled' ? 'default' : ($order->status === 'ready' ? 'primary' : 'info')) }}">{{ $statusLabels[$order->status] ?? $order->status }}</span>
                                        <span class="label label-{{ $order->payment_status === 'paid' ? 'success' : ($order->payment_status === 'dp' ? 'warning' : 'default') }}">{{ $paymentStatusLabels[$order->payment_status] ?? $order->payment_status }}</span>
                                        <small class="preorder-balance">Sisa Rp {{ number_format((float) $order->balance_due, 0, ',', '.') }}</small>
                                    </td>
                                    <td>
                                        <div class="preorder-table-actions">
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
                                                    <span class="text-muted">{{ (float) $order->amount_paid > 0 ? 'Pelunasan' : 'Tunai / lunas' }}</span>
                                                    <select name="payment_method" class="form-control input-sm" aria-label="Metode pembayaran">
                                                        <option value="cash">Tunai</option><option value="transfer">Transfer</option><option value="card">Kartu</option><option value="qris">QRIS</option><option value="ewallet">E-wallet</option>
                                                    </select>
                                                    <input type="number" name="amount_received" class="form-control input-sm" min="{{ $order->balance_due }}" step="0.01" value="{{ $order->balance_due }}" aria-label="Jumlah pembayaran" required>
                                                    <button class="btn btn-xs btn-primary" type="submit">{{ (float) $order->amount_paid > 0 ? 'Diambil &amp; dilunasi' : 'Diambil &amp; dibayar' }}</button>
                                                </form>
                                            @endif
                                            @if (in_array($order->status, ['reserved', 'confirmed', 'ready'], true))
                                                <form method="POST" action="{{ route('preorders.status', $order) }}" onsubmit="return confirm('Batalkan pre-order ini? Stok yang dicadangkan akan dikembalikan.{{ (float) $order->amount_paid > 0 ? ' DP yang sudah dibayar tidak otomatis dikembalikan.' : '' }}')">
                                                    @csrf
                                                    <input type="hidden" name="status" value="cancelled">
                                                    <button class="btn btn-xs btn-default" type="submit">Batalkan</button>
                                                </form>
                                            @endif
                                            @if ($order->pos_sale_id)
                                                <a class="btn btn-xs btn-default" href="{{ route('pos.receipt', $order->pos_sale_id) }}">Nota</a>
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
            <form method="POST" action="{{ route('preorders.store') }}" id="preorderForm">
                @csrf
                <div class="preorder-modal-body">
                    <div class="row">
                        <div class="col-md-6 form-group">
                            <label for="pickupAt">Tanggal dan waktu pengambilan</label>
                            <input type="datetime-local" name="pickup_at" id="pickupAt" class="form-control" required>
                        </div>
                        <div class="col-md-6 form-group">
                            <label for="preorderCustomer">Pilih customer terdaftar (opsional)</label>
                            <select name="customer_id" id="preorderCustomer" class="form-control">
                                <option value="">Customer baru</option>
                                @foreach ($customers as $customer)
                                    <option value="{{ $customer->id }}" data-name="{{ $customer->name }}" data-phone="{{ $customer->phone }}">{{ $customer->name }}{{ $customer->phone ? ' · ' . $customer->phone : '' }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6 form-group">
                            <label for="customerName">Nama customer</label>
                            <input type="text" name="customer_name" id="customerName" class="form-control" maxlength="255" required>
                        </div>
                        <div class="col-md-6 form-group">
                            <label for="customerPhone">Nomor telepon</label>
                            <input type="text" name="customer_phone" id="customerPhone" class="form-control" maxlength="50">
                        </div>
                    </div>

                    <div class="preorder-products-head">
                        <div>
                            <h4>Produk pesanan</h4>
                            <small class="text-muted">Stok produk yang dilacak akan dicadangkan sekarang.</small>
                        </div>
                        <button type="button" class="btn btn-default btn-sm" id="addPreOrderItem">
                            <i class="fa fa-plus"></i> Tambah produk
                        </button>
                    </div>
                    <div id="preorderItems"></div>
                    <div class="form-group">
                        <label for="preorderDiscount">Diskon (Rp)</label>
                        <input type="number" name="discount" id="preorderDiscount" class="form-control" min="0" step="0.01" value="0">
                    </div>
                    <div class="preorder-total">
                        <span>Total pre-order</span>
                        <strong id="preorderTotal">Rp 0</strong>
                    </div>
                    <div class="row">
                        <div class="col-sm-6 form-group">
                            <label for="preorderDownPayment">DP awal (opsional, Rp)</label>
                            <input type="number" name="down_payment" id="preorderDownPayment" class="form-control" min="0" step="0.01" value="0">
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
        .preorder-banner { display:flex; align-items:center; justify-content:space-between; gap:20px; padding:24px 28px; color:#fff; background:linear-gradient(135deg,#064e3b,#059669); border-radius:12px; }
        .preorder-banner h2 { margin:6px 0; color:#fff; }
        .preorder-banner p,.preorder-kicker { color:rgba(255,255,255,.82); }
        .preorder-banner a { color:#fff; text-decoration:underline; }
        .preorder-banner .btn-white,.preorder-banner .btn-white:hover,.preorder-banner .btn-white:focus { color:#047857; background:#fff; border-color:#fff; }
        .preorder-kicker { font-size:11px; font-weight:700; letter-spacing:.08em; text-transform:uppercase; }
        .preorder-calendar-title { display:flex; align-items:center; justify-content:space-between; gap:16px; }
        .preorder-calendar-title form { display:flex; gap:8px; }
        .preorder-calendar-title select { min-width:120px; }
        .preorder-legend { display:flex; flex-wrap:wrap; gap:12px 18px; margin-bottom:16px; font-size:12px; }
        .preorder-dot { display:inline-block; width:9px; height:9px; margin-right:5px; border-radius:50%; }
        .preorder-dot-reserved { background:#0ea5a4; }
        .preorder-dot-confirmed { background:#059669; }
        .preorder-dot-ready { background:#16a34a; }
        .preorder-dot-overdue { background:#dc2626; }
        .preorder-calendar { display:grid; grid-template-columns:repeat(7,minmax(0,1fr)); gap:8px; }
        .preorder-weekday { padding:9px 4px; color:#52645c; background:#f1f7f4; border-radius:7px; text-align:center; font-size:12px; font-weight:700; }
        .preorder-day { min-height:128px; padding:8px; overflow:hidden; color:#263a33; background:#fff; border:1px solid #e3ece7; border-radius:8px; text-align:left; }
        .preorder-day:hover:not(:disabled),.preorder-day:focus { border-color:#059669; box-shadow:0 0 0 2px rgba(5,150,105,.12); outline:0; }
        .preorder-day:disabled { cursor:default; opacity:.72; }
        .preorder-day.is-outside { background:#f8faf9; color:#91a29a; }
        .preorder-day.is-today { border:2px solid #059669; }
        .preorder-day-top { display:flex; align-items:center; justify-content:space-between; font-weight:700; }
        .preorder-day-count { display:inline-flex; min-width:20px; height:20px; align-items:center; justify-content:center; padding:0 5px; color:#fff; background:#047857; border-radius:12px; font-size:11px; }
        .preorder-day-events { display:grid; gap:5px; margin-top:8px; }
        .preorder-day-event { display:block; padding:4px 5px; overflow:hidden; color:#065f46; background:#ecfdf5; border-left:3px solid #059669; border-radius:4px; font-size:10px; text-overflow:ellipsis; white-space:nowrap; }
        .preorder-day-event.is-ready { color:#166534; background:#f0fdf4; border-left-color:#16a34a; }
        .preorder-day-event.is-overdue { color:#991b1b; background:#fef2f2; border-left-color:#dc2626; }
        .preorder-day-event.is-completed { color:#475569; background:#f1f5f9; border-left-color:#94a3b8; }
        .preorder-day-event.is-cancelled { color:#6b7280; background:#f3f4f6; border-left-color:#9ca3af; text-decoration:line-through; }
        .preorder-alert-card { padding:13px 0; border-bottom:1px solid #e8f0ec; }
        .preorder-alert-card:last-child { border-bottom:0; }
        .preorder-alert-card.is-overdue { border-left:3px solid #dc2626; padding-left:10px; }
        .preorder-alert-card.is-today { border-left:3px solid #d97706; padding-left:10px; }
        .preorder-alert-head,.preorder-status-actions,.preorder-products-head,.preorder-total { display:flex; align-items:center; justify-content:space-between; gap:8px; }
        .preorder-alert-head small { display:block; margin-top:3px; color:#74857d; }
        .preorder-alert-meta { display:grid; gap:4px; margin-top:8px; color:#5f7068; font-size:12px; }
        .preorder-items-list { margin:8px 0; padding-left:18px; color:#52645c; font-size:12px; }
        .preorder-table-actions { display:flex; flex-wrap:wrap; align-items:center; gap:5px; min-width:190px; }
        .preorder-table-actions form { display:flex; flex-wrap:wrap; align-items:center; gap:5px; margin:0; }
        .preorder-pay-form select { width:110px; }
        .preorder-pay-form input { width:120px; }
        .preorder-empty { padding:28px 10px; color:#71827a; text-align:center; }
        .preorder-empty i { display:block; margin-bottom:8px; color:#059669; font-size:26px; }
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
        .preorder-item-row { display:grid; grid-template-columns:minmax(0,1fr) 120px 38px; gap:9px; align-items:end; margin-bottom:10px; padding:10px; background:#f7faf8; border:1px solid #e5eee9; border-radius:8px; }
        .preorder-item-row .form-group { margin:0; }
        .preorder-total { padding:14px 0; margin:4px 0 16px; border-top:1px solid #e8f0ec; font-size:15px; }
        .preorder-total strong { color:#047857; font-size:20px; }
        @media (max-width:991px) { .preorder-day { min-height:105px; padding:6px; } .preorder-day-event { font-size:9px; } }
        @media (max-width:600px) { .preorder-banner,.preorder-calendar-title { align-items:flex-start; flex-direction:column; } .preorder-calendar { gap:3px; } .preorder-weekday { font-size:10px; } .preorder-day { min-height:78px; padding:4px; } .preorder-day-events { gap:2px; margin-top:4px; } .preorder-day-event { padding:2px; font-size:8px; } .preorder-day-count { min-width:17px; height:17px; font-size:9px; } .preorder-item-row { grid-template-columns:1fr 85px 32px; gap:5px; padding:6px; } }
    </style>
    <script>
        (function () {
            const calendarData = {{ \Illuminate\Support\Js::from($calendarMap) }};
            const products = {{ \Illuminate\Support\Js::from($products->map(fn ($product) => [
                'id' => $product->id,
                'name' => $product->name,
                'sku' => $product->sku,
                'price' => (float) $product->selling_price,
                'unit' => $product->unit,
                'stock' => (float) $product->available_quantity,
                'track_stock' => $product->track_stock,
            ])->values()) }};
            const month = {{ $selectedMonth }};
            const year = {{ $selectedYear }};
            const calendar = document.getElementById('preorderCalendar');
            const modal = document.getElementById('preorderModal');
            const form = document.getElementById('preorderForm');
            const dayNames = ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'];
            const statusLabels = {
                reserved: 'Menunggu konfirmasi',
                confirmed: 'Dikonfirmasi',
                ready: 'Siap diambil',
                completed: 'Selesai',
                cancelled: 'Dibatalkan'
            };
            const formatter = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 });
            let itemRowIndex = 0;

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
                    number.textContent = String(dayNumber);
                    top.appendChild(number);
                    if (orders.length) {
                        const count = document.createElement('span');
                        count.className = 'preorder-day-count';
                        count.textContent = String(orders.length);
                        top.appendChild(count);
                    }
                    day.appendChild(top);

                    if (date === todayString) day.classList.add('is-today');
                    if (date < todayString) day.disabled = true;
                    const eventList = document.createElement('div');
                    eventList.className = 'preorder-day-events';
                    orders.slice(0, 3).forEach((order) => {
                        const event = document.createElement('span');
                        event.className = 'preorder-day-event';
                        if (order.status === 'ready') event.classList.add('is-ready');
                        if (date < todayString && !['completed', 'cancelled'].includes(order.status)) event.classList.add('is-overdue');
                        if (order.status === 'completed') event.classList.add('is-completed');
                        if (order.status === 'cancelled') event.classList.add('is-cancelled');
                        event.textContent = `${order.pickup_time} ${order.order_type === 'custom' ? order.title : order.customer_name}`;
                        event.title = `${order.order_number} · ${order.customer_name} · ${statusLabels[order.status] || order.status}`;
                        eventList.appendChild(event);
                    });
                    if (orders.length > 3) {
                        const more = document.createElement('small');
                        more.textContent = `+${orders.length - 3} lainnya`;
                        eventList.appendChild(more);
                    }
                    day.appendChild(eventList);
                    day.addEventListener('click', () => openModal(date));
                    calendar.appendChild(day);
                }
            }

            function recalculateTotal() {
                let subtotal = 0;
                document.querySelectorAll('.preorder-item-row').forEach((row) => {
                    const product = products.find((item) => item.id === Number(row.querySelector('.preorder-product').value));
                    const quantity = Number(row.querySelector('.preorder-quantity').value || 0);
                    subtotal += (product?.price || 0) * quantity;
                });
                const discount = Math.min(Number(document.getElementById('preorderDiscount').value || 0), subtotal);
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

            function addItemRow() {
                const row = document.createElement('div');
                row.className = 'preorder-item-row';

                const productGroup = document.createElement('div');
                productGroup.className = 'form-group';
                const productLabel = document.createElement('label');
                productLabel.textContent = 'Produk';
                const select = document.createElement('select');
                select.className = 'form-control preorder-product';
                select.name = `items[${itemRowIndex}][product_id]`;
                select.required = true;
                const placeholder = document.createElement('option');
                placeholder.value = '';
                placeholder.textContent = 'Pilih produk';
                select.appendChild(placeholder);
                products.forEach((product) => {
                    const option = document.createElement('option');
                    option.value = String(product.id);
                    option.textContent = `${product.name} · ${formatMoney(product.price)}${product.track_stock ? ` · stok ${product.stock} ${product.unit}` : ''}`;
                    option.disabled = product.track_stock && product.stock <= 0;
                    select.appendChild(option);
                });
                select.addEventListener('change', recalculateTotal);
                productGroup.append(productLabel, select);

                const quantityGroup = document.createElement('div');
                quantityGroup.className = 'form-group';
                const quantityLabel = document.createElement('label');
                quantityLabel.textContent = 'Jumlah';
                const quantity = document.createElement('input');
                quantity.type = 'number';
                quantity.className = 'form-control preorder-quantity';
                quantity.name = `items[${itemRowIndex}][quantity]`;
                quantity.min = '0.001';
                quantity.step = '0.001';
                quantity.value = '1';
                quantity.required = true;
                quantity.addEventListener('input', recalculateTotal);
                quantityGroup.append(quantityLabel, quantity);

                const remove = document.createElement('button');
                remove.type = 'button';
                remove.className = 'btn btn-default btn-sm';
                remove.setAttribute('aria-label', 'Hapus produk');
                remove.textContent = '×';
                remove.addEventListener('click', () => {
                    row.remove();
                    recalculateTotal();
                });

                row.append(productGroup, quantityGroup, remove);
                document.getElementById('preorderItems').appendChild(row);
                itemRowIndex += 1;
            }

            function openModal(date) {
                form.reset();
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
                itemRowIndex = 0;
                addItemRow();
                recalculateTotal();
                modal.classList.add('is-open');
                modal.setAttribute('aria-hidden', 'false');
                document.getElementById('customerName').focus();
            }

            function closeModal() {
                modal.classList.remove('is-open');
                modal.setAttribute('aria-hidden', 'true');
            }

            document.getElementById('newPreOrder').addEventListener('click', () => {
                const now = new Date();
                const today = [
                    now.getFullYear(),
                    String(now.getMonth() + 1).padStart(2, '0'),
                    String(now.getDate()).padStart(2, '0')
                ].join('-');
                openModal(today);
            });
            document.getElementById('addPreOrderItem').addEventListener('click', addItemRow);
            document.getElementById('preorderDiscount').addEventListener('input', recalculateTotal);
            document.getElementById('preorderDownPayment').addEventListener('input', recalculateTotal);
            document.getElementById('closePreOrder').addEventListener('click', closeModal);
            document.getElementById('cancelPreOrder').addEventListener('click', closeModal);
            modal.addEventListener('click', (event) => {
                if (event.target === modal) closeModal();
            });
            document.addEventListener('keydown', (event) => {
                if (event.key === 'Escape' && modal.classList.contains('is-open')) closeModal();
            });
            document.getElementById('preorderCustomer').addEventListener('change', function () {
                const option = this.options[this.selectedIndex];
                document.getElementById('customerName').value = option.dataset.name || '';
                document.getElementById('customerPhone').value = option.dataset.phone || '';
            });

            createCalendar();
        }());
    </script>
@endsection
