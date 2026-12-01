@extends('layouts.app')

@section('title', $pageTitle)

@section('content')
    <div class="wrapper wrapper-content animated fadeInRight">
        @include('modules.partials.alerts')
        <div class="mobile-order-switch" role="tablist" aria-label="Menu dan keranjang">
            <button type="button" class="is-active" role="tab" aria-selected="true" data-order-view="menu">Pilih menu</button>
            <button type="button" role="tab" aria-selected="false" data-order-view="cart">Keranjang <span id="mobileOrderCount">0</span></button>
        </div>
        <div class="row restaurant-order-layout">
            <div class="col-lg-7 mobile-order-panel is-current" id="orderMenuPanel">
                <div class="ibox">
                    <div class="ibox-title"><h5>Pilih Menu Resto</h5></div>
                    <div class="ibox-content">
                        <div class="form-group"><input id="menuSearch" type="search" class="form-control" placeholder="Cari nama menu..."></div>
                        <ul class="nav nav-tabs" id="menuTabs"></ul>
                        <div class="tab-content" id="menuTabContent"></div>
                    </div>
                </div>
            </div>
            <div class="col-lg-5 mobile-order-panel" id="orderCartPanel">
                <div class="ibox">
                    <div class="ibox-title"><h5>Keranjang Order</h5></div>
                    <div class="ibox-content">
                        <form method="POST" action="{{ $editingOrder ? route('restaurant-orders.update', $editingOrder) : route('restaurant-orders.store') }}" id="restaurantOrderForm" target="_blank">
                            @csrf
                            <div class="form-group">
                                <label>Meja</label>
                                <select name="dining_table_id" class="form-control js-select2" required>
                                    <option value="">Pilih meja</option>
                                    @foreach ($tables as $table)
                                        <option value="{{ $table->id }}" @selected(old('dining_table_id', $editingOrder?->dining_table_id) == $table->id)>{{ $table->name }} ({{ $table->capacity }} kursi)</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Sumber Order</label>
                                <select name="source" class="form-control js-select2">
                                    <option value="cashier" @selected(old('source', $editingOrder?->source) === 'cashier')>Kasir</option>
                                    <option value="qr" @selected(old('source', $editingOrder?->source) === 'qr')>Scan QR</option>
                                    <option value="takeaway" @selected(old('source', $editingOrder?->source) === 'takeaway')>Takeaway</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Catatan</label>
                                <textarea name="notes" class="form-control" rows="2">{{ old('notes', $editingOrder?->notes) }}</textarea>
                            </div>
                            <div class="row">
                                <div class="col-sm-6">
                                    <div class="form-group">
                                        <label>Diskon Rupiah</label>
                                        <input type="number" step="0.01" min="0" name="discount" id="orderDiscount" class="form-control" value="{{ old('discount', $editingOrder?->discount ?? 0) }}">
                                    </div>
                                </div>
                                <div class="col-sm-6">
                                    <div class="form-group">
                                        <label>Uang Diterima</label>
                                        <input type="number" step="0.01" min="0" name="cash_received" id="orderCashReceived" class="form-control" value="{{ old('cash_received', $editingOrder?->cash_received ?? 0) }}">
                                    </div>
                                </div>
                            </div>
                            <div id="orderList" class="m-b-md"></div>
                            <div id="hiddenOrderInputs"></div>
                            <div class="well well-sm">
                                <div><strong>Subtotal: <span id="orderSubtotal">Rp 0</span></strong></div>
                                <div><strong>Total Bayar: <span id="orderTotal">Rp 0</span></strong></div>
                                <div><strong>Kembalian: <span id="orderChange">Rp 0</span></strong></div>
                            </div>
                            <button type="submit" class="btn btn-primary btn-block">{{ $editingOrder ? 'Update Order & Cetak Nota' : 'Simpan Order & Cetak Nota' }}</button>
                            @if ($editingOrder)
                                <form method="POST" action="{{ route('restaurant-orders.destroy', $editingOrder) }}" class="m-t-sm" onsubmit="return confirm('Hapus order resto ini?')">
                                    @csrf
                                    <button type="submit" class="btn btn-danger btn-block">Hapus Order Ini</button>
                                </form>
                                <a href="{{ route('restaurant-orders.index') }}" class="btn btn-white btn-block">Batal Edit</a>
                            @endif
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-lg-12">
                <div class="ibox">
                    <div class="ibox-title"><h5>Daftar Order Resto</h5></div>
                    <div class="ibox-content table-responsive">
                        <table class="table table-striped js-datatable">
                            <thead><tr><th>No Order</th><th>Meja</th><th>Status</th><th>Subtotal</th><th>Total</th><th>Aksi</th></tr></thead>
                            <tbody>
                                @forelse ($orders as $order)
                                    <tr>
                                        <td>{{ $order->order_number }}</td>
                                        <td>{{ $order->table?->name ?: '-' }}</td>
                                        <td>
                                            <span class="label label-{{ $order->status === 'paid' ? 'primary' : ($order->status === 'checkout' ? 'success' : 'warning') }}">
                                                {{ strtoupper($order->status) }}
                                            </span>
                                        </td>
                                        <td>Rp {{ number_format($order->subtotal, 0, ',', '.') }}</td>
                                        <td>Rp {{ number_format($order->total, 0, ',', '.') }}</td>
                                        <td>
                                            @if ($order->payment_status === 'paid')
                                                <a href="{{ route('restaurant-orders.print', $order) }}" target="_blank" class="btn btn-xs btn-primary">Cetak Nota</a>
                                            @else
                                                <span class="text-muted small">Belum dibayar / order lama</span>
                                            @endif
                                            <a href="{{ route('restaurant-orders.index', ['edit' => $order->id]) }}" class="btn btn-xs btn-warning">Edit</a>
                                            <form method="POST" action="{{ route('restaurant-orders.destroy', $order) }}" style="display:inline-block" onsubmit="return confirm('Hapus order resto ini?')">
                                                @csrf
                                                <button type="submit" class="btn btn-xs btn-danger">Hapus</button>
                                            </form>
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="6" class="text-center text-muted">Belum ada order resto.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('scripts')
    @parent
    <style>
        .menu-card { display:flex; flex-direction:column; width:100%; min-height:0; height:100%; margin:0; overflow:hidden; padding:0; border:1px solid #e3ece7; border-radius:12px; background:#fff; color:#34443d; text-align:left; transition:.15s ease; }
        .menu-card:hover { border-color:#10a878; box-shadow:0 8px 18px rgba(5,150,105,.13); transform:translateY(-1px); }
        .menu-card img,.menu-card-placeholder { width:100%; height:clamp(86px,12vw,135px); object-fit:cover; }
        .menu-card-placeholder { display:grid; place-items:center; background:#eff8f3; color:#5aa888; font-size:30px; }
        .menu-card-copy { display:flex; flex:1; flex-direction:column; align-items:flex-start; gap:5px; padding:10px 12px; }
        .menu-card-copy strong { color:#263b31; }
        .menu-card-copy .menu-price { color:#087f5b; font-weight:700; }
        .menu-card-copy small { color:#71827a; }
        #menuTabs { overflow-x:auto; white-space:nowrap; }
        #menuTabs > li { float:none; display:inline-block; margin-right:4px; }
        #menuTabs > li > a { min-height:40px; padding:10px 14px; border-radius:999px; }
        #menuTabs > li.active > a { border:1px solid #07845f; background:#07845f; color:#fff; }
        #menuTabs { display:flex; gap:6px; margin-bottom:12px; overflow-x:auto; overflow-y:hidden; padding:2px 0 8px; white-space:nowrap; -webkit-overflow-scrolling:touch; }
        #menuTabs > li { flex:0 0 auto; }
        .menu-card-grid { display:grid; grid-template-columns:repeat(auto-fill,minmax(150px,1fr)); gap:10px; margin:0 !important; }
        .menu-card-grid > div { width:auto; padding:0; }

        .order-row {
            display: grid;
            grid-template-columns: 1fr auto auto auto;
            gap: 10px;
            align-items: center;
            padding: 10px 0;
            border-bottom: 1px solid #f3f3f4;
        }

        .qty-box {
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .qty-btn {
            width: 30px;
            height: 30px;
            border: 0;
            border-radius: 50%;
            background: #1c84c6;
            color: #fff;
            min-width:36px;
            min-height:36px;
        }
        .mobile-order-switch { display:none; }
        @media (max-width:767px) {
            .wrapper-content { padding:12px 8px 24px; }
            .ibox-content { padding:14px; }
            .menu-card-grid { grid-template-columns:repeat(2,minmax(0,1fr)); gap:8px; }
            .menu-card-copy { padding:8px; }
            .order-row { grid-template-columns:minmax(0,1fr) auto; gap:6px; }
            .order-row > div:nth-child(3) { justify-self:start; }
            .order-row > div:nth-child(4) { justify-self:end; }
            .qty-btn { min-width:40px; min-height:40px; }
        }
        @media (max-width:899px) {
            .mobile-order-switch { display:grid; grid-template-columns:1fr 1fr; gap:8px; margin:0 0 12px; }
            .mobile-order-switch button { min-height:46px; border:1px solid #dce9e2; border-radius:9px; background:#fff; color:#3c5147; font-weight:600; }
            .mobile-order-switch button.is-active { border-color:#07845f; background:#07845f; color:#fff; }
            #mobileOrderCount { display:inline-grid; min-width:22px; height:22px; place-items:center; margin-left:4px; border-radius:99px; background:#eaf8f1; color:#087f5b; font-size:12px; }
            .mobile-order-switch button.is-active #mobileOrderCount { background:#fff; }
            .mobile-order-panel { display:none; }
            .mobile-order-panel.is-current { display:block; }
        }
    </style>

    <script>
        const restaurantMenuItems = @json($menuItemsJson);
        const editingOrder = @json($editingOrderJson);
        const orderState = {};

        function groupedMenuItems() {
            const groups = {};
            restaurantMenuItems.forEach((item) => {
                const category = item.category || 'Lainnya';
                if (!groups[category]) groups[category] = [];
                groups[category].push(item);
            });
            return groups;
        }

        function escapeMenuHtml(value) {
            return String(value).replace(/[&<>"']/g, (char) => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[char]));
        }

        function formatRupiah(value) {
            return `Rp ${Number(value || 0).toLocaleString('id-ID')}`;
        }

        function renderMenuTabs() {
            const groups = groupedMenuItems();
            const tabList = document.getElementById('menuTabs');
            const tabContent = document.getElementById('menuTabContent');
            const keys = Object.keys(groups).filter((key) => groups[key].length > 0);

            tabList.innerHTML = keys.map((key, index) => `
                <li class="${index === 0 ? 'active' : ''}">
                    <a href="#menu-category-${index}" data-toggle="tab">${escapeMenuHtml(key)}</a>
                </li>
            `).join('');

            tabContent.innerHTML = keys.map((key, index) => `
                <div id="menu-category-${index}" class="tab-pane ${index === 0 ? 'active' : ''}">
                    <div class="row menu-card-grid" style="margin-top:12px;">
                        ${groups[key].map((item) => `
                            <div class="col-md-6">
                                <button type="button" class="menu-card" onclick="addMenuToOrder(${item.id})">
                                    ${item.image ? `<img src="${escapeMenuHtml(item.image)}" alt="">` : '<span class="menu-card-placeholder"><i class="fa fa-cutlery"></i></span>'}
                                    <span class="menu-card-copy"><strong>${escapeMenuHtml(item.name)}</strong><span class="menu-price">${formatRupiah(item.price)}</span><small>Klik untuk tambah</small></span>
                                </button>
                            </div>
                        `).join('')}
                    </div>
                </div>
            `).join('');
        }

        function addMenuToOrder(menuId) {
            const item = restaurantMenuItems.find((row) => Number(row.id) === Number(menuId));
            if (!item) return;

            if (!orderState[menuId]) {
                orderState[menuId] = { ...item, qty: 0 };
            }

            orderState[menuId].qty += 1;
            renderOrderList();
        }

        function updateQty(menuId, delta) {
            if (!orderState[menuId]) return;

            orderState[menuId].qty += delta;

            if (orderState[menuId].qty <= 0) {
                delete orderState[menuId];
            }

            renderOrderList();
        }

        function renderOrderList() {
            const list = document.getElementById('orderList');
            const hiddenInputs = document.getElementById('hiddenOrderInputs');
            const items = Object.values(orderState);
            const mobileCount = document.getElementById('mobileOrderCount');
            if (mobileCount) mobileCount.textContent = String(items.reduce((total, item) => total + Number(item.qty), 0));

            if (!items.length) {
                list.innerHTML = '<div class="text-muted">Belum ada menu dipilih.</div>';
                hiddenInputs.innerHTML = '';
                updateOrderPaymentSummary(0);
                return;
            }

            let total = 0;

            list.innerHTML = items.map((item) => {
                const subtotal = Number(item.price) * Number(item.qty);
                total += subtotal;

                return `
                    <div class="order-row">
                        <div>
                            <strong>${item.name}</strong>
                            <div class="small text-muted">${formatRupiah(item.price)}</div>
                        </div>
                        <div class="qty-box">
                            <button type="button" class="qty-btn" onclick="updateQty(${item.id}, -1)">-</button>
                            <strong>${item.qty}</strong>
                            <button type="button" class="qty-btn" onclick="updateQty(${item.id}, 1)">+</button>
                        </div>
                        <div><strong>${formatRupiah(subtotal)}</strong></div>
                        <div><button type="button" class="btn btn-xs btn-danger" onclick="updateQty(${item.id}, -${item.qty})">Hapus</button></div>
                    </div>
                `;
            }).join('');

            hiddenInputs.innerHTML = items.map((item, index) => `
                <input type="hidden" name="items[${index}][menu_item_id]" value="${item.id}">
                <input type="hidden" name="items[${index}][qty]" value="${item.qty}">
            `).join('');

            updateOrderPaymentSummary(total);
        }

        renderMenuTabs();
        document.getElementById('menuSearch').addEventListener('input', function () {
            const query = this.value.trim().toLocaleLowerCase('id');
            document.querySelectorAll('.menu-card-grid > div').forEach((card) => {
                card.hidden = !card.innerText.toLocaleLowerCase('id').includes(query);
            });
        });
        if (editingOrder && editingOrder.items) {
            editingOrder.items.forEach((item) => {
                const menu = restaurantMenuItems.find((row) => Number(row.id) === Number(item.menu_item_id));
                if (menu) {
                    orderState[menu.id] = { ...menu, qty: Number(item.qty) };
                }
            });
        }
        renderOrderList();

        function updateOrderPaymentSummary(subtotal) {
            const discount = Number(document.getElementById('orderDiscount').value || 0);
            const cashReceived = Number(document.getElementById('orderCashReceived').value || 0);
            const grandTotal = Math.max(subtotal - discount, 0);
            const change = Math.max(cashReceived - grandTotal, 0);

            document.getElementById('orderSubtotal').textContent = formatRupiah(subtotal);
            document.getElementById('orderTotal').textContent = formatRupiah(grandTotal);
            document.getElementById('orderChange').textContent = formatRupiah(change);
        }

        document.getElementById('orderDiscount').addEventListener('input', () => {
            const subtotal = Object.values(orderState).reduce((carry, item) => carry + (Number(item.price) * Number(item.qty)), 0);
            updateOrderPaymentSummary(subtotal);
        });

        document.getElementById('orderCashReceived').addEventListener('input', () => {
            const subtotal = Object.values(orderState).reduce((carry, item) => carry + (Number(item.price) * Number(item.qty)), 0);
            updateOrderPaymentSummary(subtotal);
        });

        document.querySelectorAll('[data-order-view]').forEach((button) => {
            button.addEventListener('click', function () {
                const view = this.dataset.orderView;
                document.querySelectorAll('[data-order-view]').forEach((tab) => {
                    const active = tab === this;
                    tab.classList.toggle('is-active', active);
                    tab.setAttribute('aria-selected', active ? 'true' : 'false');
                });
                document.getElementById('orderMenuPanel').classList.toggle('is-current', view === 'menu');
                document.getElementById('orderCartPanel').classList.toggle('is-current', view === 'cart');
                window.scrollTo({ top: 0, behavior: 'smooth' });
            });
        });

        document.getElementById('restaurantOrderForm').addEventListener('submit', () => {
            setTimeout(() => {
                Object.keys(orderState).forEach((key) => delete orderState[key]);
                document.getElementById('restaurantOrderForm').reset();
                if (window.jQuery && window.jQuery.fn.select2) {
                    window.jQuery('#restaurantOrderForm .js-select2').val(null).trigger('change');
                }
                renderOrderList();
                window.location = '{{ route('restaurant-orders.index') }}';
            }, 200);
        });
    </script>
@endsection
