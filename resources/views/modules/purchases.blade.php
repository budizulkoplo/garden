@extends('layouts.app')

@section('title', $pageTitle)

@section('content')
    <div class="wrapper wrapper-content animated fadeInRight">
        <div class="row"><div class="col-lg-12">
            <div class="ibox">
                <div class="ibox-title inventory-list-heading">
                    <div><h5>Belanja Stok</h5><small class="text-muted">Penerimaan barang menambah stok dan memperbarui HPP dengan biaya rata-rata tertimbang.</small></div>
                    <div class="purchase-actions">
                        <a class="btn btn-default btn-sm" href="{{ route('purchases.debts') }}"><i class="fa fa-credit-card"></i> Hutang</a>
                        <button class="btn btn-primary btn-sm" type="button" data-open-modal="purchaseFormPanel"><i class="fa fa-plus"></i> Catat belanja</button>
                    </div>
                </div>
                <div class="ibox-content table-responsive">
                    <table class="table table-hover js-datatable">
                        <thead><tr><th>Tanggal</th><th>No. transaksi</th><th>Supplier</th><th>Barang</th><th>Pembayaran</th><th class="text-right">Total</th><th>Aksi</th></tr></thead>
                        <tbody>
                        @forelse ($purchases as $purchase)
                            @php($remaining = max(0, (float) $purchase->total - (float) $purchase->paid_amount))
                            <tr>
                                <td>{{ $purchase->purchase_date->format('d-m-Y') }}</td>
                                <td><strong>{{ $purchase->invoice_number }}</strong></td>
                                <td>{{ $purchase->supplier_name ?: '-' }}</td>
                                <td>
                                    @foreach ($purchase->items as $item)
                                        <span class="purchase-item">{{ $item->ingredient_name }} · {{ format_qty($item->qty) }} {{ $item->unit }}</span>
                                    @endforeach
                                </td>
                                <td><span class="label {{ $purchase->payment_method === 'tempo' ? 'label-warning' : 'label-success' }}">{{ $purchase->payment_method === 'tempo' ? 'Tempo' : 'Cash' }}</span>
                                    @if ($purchase->payment_method === 'tempo')<small class="purchase-balance">Sisa Rp {{ number_format($remaining, 0, ',', '.') }}</small>@endif
                                </td>
                                <td class="text-right">Rp {{ number_format($purchase->total, 0, ',', '.') }}</td>
                                <td><button class="btn btn-xs btn-default" type="button" data-open-modal="purchaseDetail{{ $purchase->id }}"><i class="fa fa-eye"></i> Detail</button></td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="text-center text-muted">Belum ada transaksi belanja stok.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div></div>
    </div>

    <div id="purchaseFormPanel" class="simple-modal-overlay" data-static="true" aria-hidden="true">
        <div class="simple-modal purchase-modal" role="dialog" aria-modal="true" aria-labelledby="purchaseModalTitle">
            <form method="POST" action="{{ route('purchases.store') }}" id="purchaseForm" enctype="multipart/form-data">
                @csrf
                <div class="simple-modal-head"><div><h4 id="purchaseModalTitle">Form Belanja Stok</h4><p>Barang yang diterima akan langsung menambah stok.</p></div><button type="button" class="simple-modal-close" data-close-modal="purchaseFormPanel" aria-label="Tutup">&times;</button></div>
                <div class="simple-modal-body purchase-layout">
                    <div class="purchase-form-content">
                        <div class="row">
                            <div class="col-sm-6 form-group"><label for="purchaseDate">Tanggal *</label><input id="purchaseDate" type="date" name="purchase_date" class="form-control" value="{{ now()->toDateString() }}" required></div>
                            <div class="col-sm-6 form-group"><label for="purchaseSupplier">Supplier</label><input id="purchaseSupplier" type="text" name="supplier_name" class="form-control" maxlength="255" placeholder="Nama supplier"></div>
                            <div class="col-sm-6 form-group">
                                <label for="purchasePaymentMethod">Payment Method *</label>
                                <select id="purchasePaymentMethod" name="payment_method" class="form-control" required>
                                    <option value="cash">Cash</option>
                                    <option value="tempo">Tempo</option>
                                </select>
                            </div>
                            <div id="purchaseDueDateGroup" class="col-sm-6 form-group" hidden>
                                <label for="purchaseDueDate">Tanggal jatuh tempo *</label>
                                <input id="purchaseDueDate" type="date" name="due_date" class="form-control">
                            </div>
                            <div class="col-sm-12 form-group">
                                <label for="purchaseReceipt">Bukti Nota *</label>
                                <div id="purchaseReceiptDropzone" class="purchase-receipt-dropzone" role="group" tabindex="0" aria-label="Pilih atau jatuhkan file bukti nota" aria-describedby="purchaseReceiptHelp">
                                    <input id="purchaseReceipt" class="purchase-receipt-input" type="file" name="receipt" accept=".jpg,.jpeg,.png,.pdf" required>
                                    <div id="purchaseReceiptPrompt" class="purchase-receipt-prompt">
                                        <span class="fa fa-cloud-upload purchase-receipt-upload-icon" aria-hidden="true"></span>
                                        <strong>Seret dan lepas bukti nota di sini</strong>
                                        <span>atau <span class="purchase-receipt-browse">pilih file</span> dari perangkat</span>
                                    </div>
                                    <div id="purchaseReceiptPreview" class="purchase-receipt-preview" hidden>
                                        <img id="purchaseReceiptImage" alt="Pratinjau bukti nota" hidden>
                                        <span id="purchaseReceiptFileIcon" class="fa fa-file-pdf-o purchase-receipt-file-icon" aria-hidden="true" hidden></span>
                                        <span class="purchase-receipt-file-info">
                                            <strong id="purchaseReceiptName"></strong>
                                            <small id="purchaseReceiptSize"></small>
                                        </span>
                                        <button id="purchaseReceiptChange" class="btn btn-default btn-xs" type="button">Ganti file</button>
                                    </div>
                                </div>
                                <small id="purchaseReceiptHelp" class="text-muted">Format JPG, PNG, atau PDF; maksimal 8 MB.</small>
                                <small id="purchaseReceiptError" class="purchase-receipt-error" role="alert" hidden></small>
                            </div>
                            <div class="col-sm-12 form-group"><label for="purchaseNotes">Catatan</label><textarea id="purchaseNotes" name="notes" class="form-control" rows="2" placeholder="Catatan tambahan (opsional)"></textarea></div>
                        </div>

                        <div class="purchase-items-heading"><strong>Detail Transaksi</strong><button type="button" class="btn btn-default btn-xs" id="addPurchaseRow"><i class="fa fa-plus"></i> Tambah barang</button></div>
                        <div class="purchase-table-wrap">
                            <table class="table table-bordered purchase-detail-table">
                                <thead><tr><th>Nama Barang *</th><th>Qty *</th><th>Harga / Satuan *</th><th>Total</th><th></th></tr></thead>
                                <tbody id="purchaseRows"></tbody>
                                <tfoot><tr><th colspan="3" class="text-right">Grand Total</th><th id="purchaseTotal">Rp 0</th><th></th></tr></tfoot>
                            </table>
                        </div>
                    </div>
                    <aside class="purchase-history-panel">
                        <h5><i class="fa fa-clock-o"></i> Riwayat Update</h5>
                        <p class="text-muted">Riwayat perubahan akan tampil setelah transaksi disimpan.</p>
                    </aside>
                </div>
                <div class="simple-modal-footer"><button type="submit" class="btn btn-primary"><i class="fa fa-save"></i> Simpan</button></div>
            </form>
        </div>
    </div>

    @foreach ($purchases as $purchase)
        @php($remaining = max(0, (float) $purchase->total - (float) $purchase->paid_amount))
        <div id="purchaseDetail{{ $purchase->id }}" class="simple-modal-overlay" aria-hidden="true">
            <div class="simple-modal purchase-modal" role="dialog" aria-modal="true" aria-labelledby="purchaseDetailTitle{{ $purchase->id }}">
                <div class="simple-modal-head"><div><h4 id="purchaseDetailTitle{{ $purchase->id }}">Detail Belanja · {{ $purchase->invoice_number }}</h4><p>{{ $purchase->purchase_date->format('d-m-Y') }} · {{ $purchase->supplier_name ?: 'Supplier tidak diisi' }}</p></div><button type="button" class="simple-modal-close" data-close-modal="purchaseDetail{{ $purchase->id }}" aria-label="Tutup">&times;</button></div>
                <div class="simple-modal-body purchase-layout">
                    <div class="purchase-form-content">
                        <dl class="purchase-summary">
                            <div><dt>Metode pembayaran</dt><dd>{{ $purchase->payment_method === 'tempo' ? 'Tempo' : 'Cash' }}</dd></div>
                            @if ($purchase->due_date)<div><dt>Jatuh tempo</dt><dd>{{ $purchase->due_date->format('d-m-Y') }}</dd></div>@endif
                            <div><dt>Total transaksi</dt><dd>Rp {{ number_format($purchase->total, 0, ',', '.') }}</dd></div>
                            <div><dt>Sudah dibayar</dt><dd>Rp {{ number_format($purchase->paid_amount, 0, ',', '.') }}</dd></div>
                            <div><dt>Sisa hutang</dt><dd>Rp {{ number_format($remaining, 0, ',', '.') }}</dd></div>
                        </dl>
                        <div class="table-responsive">
                            <table class="table table-bordered">
                                <thead><tr><th>Nama barang</th><th>Qty</th><th>Harga / satuan</th><th>Total</th></tr></thead>
                                <tbody>@foreach ($purchase->items as $item)<tr><td>{{ $item->ingredient_name }}</td><td>{{ format_qty($item->qty) }} {{ $item->unit }}</td><td>Rp {{ number_format($item->unit_price, 0, ',', '.') }}</td><td>Rp {{ number_format($item->subtotal, 0, ',', '.') }}</td></tr>@endforeach</tbody>
                            </table>
                        </div>
                        @if ($purchase->notes)<p><strong>Catatan:</strong> {{ $purchase->notes }}</p>@endif
                        @if ($purchase->receipt_path)<a class="btn btn-default btn-sm" href="{{ Storage::disk('public')->url($purchase->receipt_path) }}" target="_blank" rel="noopener"><i class="fa fa-paperclip"></i> Lihat bukti nota</a>@endif
                        @if ($purchase->payments->isNotEmpty())
                            <h5 class="m-t-md">Riwayat Pembayaran</h5>
                            @foreach ($purchase->payments as $payment)
                                <div class="purchase-payment-row"><span>{{ $payment->paid_at->format('d-m-Y H:i') }} · {{ $payment->user?->name ?? 'Pengguna' }}</span><strong>Rp {{ number_format($payment->amount, 0, ',', '.') }}</strong></div>
                            @endforeach
                        @endif
                    </div>
                    <aside class="purchase-history-panel">
                        <h5><i class="fa fa-clock-o"></i> Riwayat Update</h5>
                        @forelse ($purchase->audits->sortBy('created_at') as $audit)
                            <div class="purchase-history-entry">
                                <strong>{{ $audit->created_at->format('d-m-Y H:i') }}</strong>
                                <p>{{ $audit->changes['message'] ?? 'Transaksi diperbarui.' }}</p>
                                <small class="text-muted">{{ $audit->user?->name ?? 'Pengguna' }}</small>
                            </div>
                        @empty
                            <p class="text-muted">Tidak ada riwayat perubahan.</p>
                        @endforelse
                    </aside>
                </div>
                <div class="simple-modal-footer"><button type="button" class="btn btn-default" data-close-modal="purchaseDetail{{ $purchase->id }}">Tutup</button></div>
            </div>
        </div>
    @endforeach
@endsection

@section('scripts')
    @parent
    <style>
        .inventory-list-heading,.purchase-items-heading,.purchase-actions { display:flex; align-items:center; justify-content:space-between; gap:12px; }
        .inventory-list-heading > div:first-child { display:flex; flex-direction:column; align-items:flex-start; gap:4px; }
        .inventory-list-heading h5 { display:block; float:none; margin:0; }
        .inventory-list-heading > div > small { display:block; }
        .purchase-item { display:block; white-space:nowrap; }
        .purchase-balance { display:block; margin-top:4px; }
        .purchase-items-heading { padding:8px 0; border-top:1px solid #e8f0ec; }
        .purchase-modal { width:min(1180px, 100%); }
        .purchase-modal .simple-modal-head { color:#34443d; background:#fff; border-bottom:1px solid #e5e9e7; }
        .purchase-modal .simple-modal-head h4 { color:#34443d; }
        .purchase-modal .simple-modal-head p { color:#718078; }
        .purchase-modal .simple-modal-close { color:#66736c; }
        .purchase-layout { display:grid; grid-template-columns:minmax(0, 3fr) minmax(210px, 1fr); padding:0; }
        .purchase-form-content { min-width:0; padding:20px; }
        .purchase-form-content .row { margin-left:-8px; margin-right:-8px; }
        .purchase-form-content .form-group { padding-left:8px; padding-right:8px; margin-bottom:14px; }
        .purchase-history-panel { min-width:0; padding:20px 16px; border-left:1px solid #e5e9e7; }
        .purchase-history-panel h5 { margin:0 0 16px; font-weight:700; }
        .purchase-history-panel h5 .fa { margin-right:5px; }
        .purchase-history-entry { padding:0 0 12px 12px; margin:0 0 12px; border-left:2px solid #16a36a; }
        .purchase-history-entry p { margin:5px 0 2px; }
        .purchase-payment-row { display:flex; justify-content:space-between; gap:10px; padding:8px 0; border-bottom:1px solid #edf0ef; }
        .purchase-summary { display:grid; grid-template-columns:repeat(3, 1fr); gap:12px; margin:0 0 18px; }
        .purchase-summary > div { padding:10px; background:#f7faf8; border-radius:5px; }
        .purchase-summary dt { color:#78847e; font-size:12px; font-weight:500; }
        .purchase-summary dd { margin:4px 0 0; font-weight:700; }
        .purchase-detail-table { min-width:620px; margin-bottom:0; }
        .purchase-detail-table th { white-space:nowrap; }
        .purchase-detail-table td { vertical-align:middle !important; }
        .purchase-detail-table input,.purchase-detail-table select { min-width:85px; }
        .purchase-detail-table tfoot th { background:#f7faf8; }
        .purchase-remove-row { padding:4px 8px; }
        .purchase-receipt-dropzone { position:relative; min-height:150px; display:flex; align-items:center; justify-content:center; padding:20px; border:2px dashed #b7c9bf; border-radius:12px; background:linear-gradient(145deg,#fbfdfc,#f3f8f5); color:#53645b; text-align:center; cursor:pointer; transition:border-color .18s ease,background .18s ease,box-shadow .18s ease; }
        .purchase-receipt-dropzone:hover,.purchase-receipt-dropzone:focus,.purchase-receipt-dropzone:focus-within,.purchase-receipt-dropzone.is-dragging { border-color:#10a36a; background:#effaf4; box-shadow:0 0 0 3px rgba(16,163,106,.1); outline:none; }
        .purchase-receipt-input { position:absolute; width:1px; height:1px; padding:0; margin:-1px; overflow:hidden; clip:rect(0,0,0,0); white-space:nowrap; border:0; }
        .purchase-receipt-prompt,.purchase-receipt-preview { display:flex; align-items:center; justify-content:center; flex-direction:column; gap:7px; }
        .purchase-receipt-prompt strong { color:#304c3d; font-size:14px; }
        .purchase-receipt-upload-icon { margin-bottom:3px; color:#119568; font-size:30px; }
        .purchase-receipt-browse { color:#07865a; font-weight:700; text-decoration:underline; }
        .purchase-receipt-preview { width:100%; min-height:108px; flex-direction:row; justify-content:flex-start; gap:14px; text-align:left; }
        .purchase-receipt-preview img { width:104px; height:88px; flex:0 0 auto; border:1px solid #e0e9e3; border-radius:8px; background:#fff; object-fit:cover; }
        .purchase-receipt-file-icon { width:72px; flex:0 0 auto; color:#dc574f; font-size:42px; text-align:center; }
        .purchase-receipt-file-info { display:flex; min-width:0; flex:1 1 auto; flex-direction:column; gap:5px; overflow-wrap:anywhere; }
        .purchase-receipt-file-info strong { color:#304c3d; }
        .purchase-receipt-file-info small { color:#718078; }
        .purchase-receipt-error { display:block; margin-top:5px; color:#c0392b; }
        @media (max-width:767px) {
            .inventory-list-heading { align-items:flex-start; flex-direction:column; }
            .purchase-actions { width:100%; }
            .purchase-layout { grid-template-columns:1fr; }
            .purchase-history-panel { border-top:1px solid #e5e9e7; border-left:0; }
            .purchase-summary { grid-template-columns:repeat(2, 1fr); }
            .purchase-table-wrap { overflow-x:auto; }
        }
    </style>
    <script>
        (function () {
            const ingredients = {{ \Illuminate\Support\Js::from($ingredientsJson) }};
            const rows = document.getElementById('purchaseRows');
            const paymentMethod = document.getElementById('purchasePaymentMethod');
            const dueDateGroup = document.getElementById('purchaseDueDateGroup');
            const dueDate = document.getElementById('purchaseDueDate');
            const purchaseDate = document.getElementById('purchaseDate');
            const receiptInput = document.getElementById('purchaseReceipt');
            const receiptDropzone = document.getElementById('purchaseReceiptDropzone');
            const receiptPrompt = document.getElementById('purchaseReceiptPrompt');
            const receiptPreview = document.getElementById('purchaseReceiptPreview');
            const receiptImage = document.getElementById('purchaseReceiptImage');
            const receiptFileIcon = document.getElementById('purchaseReceiptFileIcon');
            const receiptName = document.getElementById('purchaseReceiptName');
            const receiptSize = document.getElementById('purchaseReceiptSize');
            const receiptError = document.getElementById('purchaseReceiptError');
            let receiptPreviewUrl = null;
            let nextIndex = 0;

            function formatFileSize(size) {
                return size >= 1024 * 1024
                    ? `${(size / (1024 * 1024)).toFixed(1)} MB`
                    : `${Math.max(1, Math.round(size / 1024))} KB`;
            }

            function clearReceiptPreview() {
                if (receiptPreviewUrl) {
                    URL.revokeObjectURL(receiptPreviewUrl);
                    receiptPreviewUrl = null;
                }
                receiptImage.removeAttribute('src');
                receiptImage.hidden = true;
                receiptFileIcon.hidden = true;
            }

            function showReceiptError(message) {
                receiptInput.setCustomValidity(message);
                receiptError.textContent = message;
                receiptError.hidden = false;
                receiptPreview.hidden = true;
                receiptPrompt.hidden = false;
                clearReceiptPreview();
            }

            function showReceipt(file) {
                if (!file) return;

                const extension = file.name.split('.').pop().toLowerCase();
                const allowed = ['jpg', 'jpeg', 'png', 'pdf'].includes(extension);
                if (!allowed) {
                    receiptInput.value = '';
                    showReceiptError('Pilih file JPG, PNG, atau PDF.');
                    return;
                }
                if (file.size > 8 * 1024 * 1024) {
                    receiptInput.value = '';
                    showReceiptError('Ukuran file maksimal 8 MB.');
                    return;
                }

                receiptInput.setCustomValidity('');
                receiptError.textContent = '';
                receiptError.hidden = true;
                receiptPrompt.hidden = true;
                receiptPreview.hidden = false;
                receiptName.textContent = file.name;
                receiptSize.textContent = formatFileSize(file.size);
                clearReceiptPreview();

                if (file.type.startsWith('image/')) {
                    receiptPreviewUrl = URL.createObjectURL(file);
                    receiptImage.src = receiptPreviewUrl;
                    receiptImage.hidden = false;
                } else {
                    receiptFileIcon.hidden = false;
                }
            }

            function acceptDroppedFile(file) {
                if (!file) return;
                const transfer = new DataTransfer();
                transfer.items.add(file);
                receiptInput.files = transfer.files;
                showReceipt(file);
            }

            function updateTotal() {
                let total = 0;
                rows.querySelectorAll('.purchase-row').forEach((row) => {
                    const quantity = Number(row.querySelector('.purchase-quantity').value || 0);
                    const price = Number(row.querySelector('.purchase-unit-price').value || 0);
                    const subtotal = quantity * price;
                    row.querySelector('.purchase-subtotal').textContent = `Rp ${new Intl.NumberFormat('id-ID').format(subtotal)}`;
                    total += subtotal;
                });
                document.getElementById('purchaseTotal').textContent = `Rp ${new Intl.NumberFormat('id-ID').format(total)}`;
            }

            function updatePaymentFields() {
                const isTempo = paymentMethod.value === 'tempo';
                dueDateGroup.hidden = !isTempo;
                dueDate.required = isTempo;
                dueDate.disabled = !isTempo;
                dueDate.min = purchaseDate.value;
            }

            function addRow() {
                const index = nextIndex++;
                const row = document.createElement('tr');
                row.className = 'purchase-row';

                const itemCell = document.createElement('td');
                const select = document.createElement('select');
                select.name = `items[${index}][ingredient_id]`;
                select.className = 'form-control';
                select.required = true;
                const placeholder = document.createElement('option');
                placeholder.value = '';
                placeholder.textContent = 'Pilih barang';
                select.appendChild(placeholder);
                ingredients.forEach((ingredient) => {
                    const option = document.createElement('option');
                    option.value = String(ingredient.id);
                    option.textContent = `${ingredient.name} (${ingredient.unit})`;
                    select.appendChild(option);
                });
                itemCell.appendChild(select);

                const quantityCell = document.createElement('td');
                const quantity = document.createElement('input');
                quantity.type = 'number';
                quantity.name = `items[${index}][qty]`;
                quantity.min = '0.001';
                quantity.step = '0.001';
                quantity.className = 'form-control purchase-quantity';
                quantity.required = true;
                quantityCell.appendChild(quantity);

                const priceCell = document.createElement('td');
                const price = document.createElement('input');
                price.type = 'number';
                price.name = `items[${index}][unit_price]`;
                price.min = '0';
                price.step = '0.01';
                price.className = 'form-control purchase-unit-price';
                price.required = true;
                priceCell.appendChild(price);

                const subtotalCell = document.createElement('td');
                subtotalCell.className = 'purchase-subtotal';
                subtotalCell.textContent = 'Rp 0';

                const actionCell = document.createElement('td');
                const remove = document.createElement('button');
                remove.type = 'button';
                remove.className = 'btn btn-danger btn-xs purchase-remove-row';
                remove.setAttribute('aria-label', 'Hapus barang');
                remove.textContent = '×';
                remove.addEventListener('click', () => {
                    row.remove();
                    updateTotal();
                });
                actionCell.appendChild(remove);

                select.addEventListener('change', () => {
                    const ingredient = ingredients.find((item) => item.id === Number(select.value));
                    if (ingredient && !price.value) price.value = ingredient.unit_cost.toFixed(2);
                    updateTotal();
                });
                quantity.addEventListener('input', updateTotal);
                price.addEventListener('input', updateTotal);
                row.append(itemCell, quantityCell, priceCell, subtotalCell, actionCell);
                rows.appendChild(row);
            }

            document.getElementById('addPurchaseRow').addEventListener('click', addRow);
            paymentMethod.addEventListener('change', updatePaymentFields);
            purchaseDate.addEventListener('change', updatePaymentFields);
            receiptInput.addEventListener('change', () => showReceipt(receiptInput.files[0]));
            receiptInput.addEventListener('invalid', (event) => {
                event.preventDefault();
                receiptDropzone.focus();
                if (!receiptInput.files.length && !receiptError.textContent) {
                    receiptError.textContent = 'Bukti nota wajib diunggah.';
                    receiptError.hidden = false;
                }
            });
            receiptDropzone.addEventListener('click', (event) => {
                if (event.target.closest('button') || event.target === receiptInput) return;
                receiptInput.click();
            });
            receiptDropzone.addEventListener('keydown', (event) => {
                if (event.target !== receiptDropzone || !['Enter', ' '].includes(event.key)) return;
                event.preventDefault();
                receiptInput.click();
            });
            ['dragenter', 'dragover'].forEach((eventName) => {
                receiptDropzone.addEventListener(eventName, (event) => {
                    event.preventDefault();
                    receiptDropzone.classList.add('is-dragging');
                });
            });
            ['dragleave', 'drop'].forEach((eventName) => {
                receiptDropzone.addEventListener(eventName, (event) => {
                    event.preventDefault();
                    receiptDropzone.classList.remove('is-dragging');
                });
            });
            receiptDropzone.addEventListener('drop', (event) => acceptDroppedFile(event.dataTransfer.files[0]));
            document.getElementById('purchaseReceiptChange').addEventListener('click', () => receiptInput.click());
            updatePaymentFields();
            addRow();
        }());
    </script>
@endsection
