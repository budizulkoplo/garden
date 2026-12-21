@extends('layouts.app')

@section('title', $pageTitle)

@section('content')
    <div class="wrapper wrapper-content animated fadeInRight">
        <div class="asset-create-heading">
            <div><h3>Tambah Transaksi Aset</h3><p class="text-muted">Isi informasi nota, detail transaksi, dan data aset seperti proses transaksi aset Solar.</p></div>
            <a href="{{ route('assets.index') }}" class="btn btn-default btn-sm"><i class="fa fa-arrow-left"></i> Kembali</a>
        </div>

        <form id="assetTransactionForm" method="POST" action="{{ route('assets.store') }}" enctype="multipart/form-data">
            @csrf
            <div class="row">
                <div class="col-lg-8">
                    <div class="ibox">
                        <div class="ibox-title"><h5><i class="fa fa-file-text-o"></i> Informasi Nota</h5></div>
                        <div class="ibox-content"><div class="row">
                            <div class="col-sm-6 form-group"><label for="assetNotaNo">No Invoice *</label><input id="assetNotaNo" name="nota_no" class="form-control" value="{{ $notaNumber }}" readonly required><small class="text-muted">Nomor invoice digenerate otomatis.</small></div>
                            <div class="col-sm-6 form-group"><label for="assetTransactionName">Nama Transaksi *</label><input id="assetTransactionName" name="namatransaksi" class="form-control" placeholder="Contoh: Pembelian Komputer" required></div>
                            <div class="col-sm-4 form-group"><label for="assetTransactionDate">Tanggal *</label><input id="assetTransactionDate" type="date" name="tanggal" class="form-control" value="{{ today()->toDateString() }}" required></div>
                            <div class="col-sm-4 form-group"><label for="assetVendor">Vendor</label><input id="assetVendor" name="vendor_id" class="form-control" placeholder="Nama vendor"></div>
                            <div class="col-sm-4 form-group"><label for="assetPaymentMethod">Payment Method *</label><select id="assetPaymentMethod" name="paymen_method" class="form-control" required><option value="cash">Cash</option><option value="tempo">Tempo</option></select></div>
                            <div class="col-sm-6 form-group"><label for="assetAccount">Rekening *</label><input id="assetAccount" name="idrek" class="form-control" placeholder="Nama rekening / kas" required></div>
                            <div class="col-sm-6 form-group"><label for="assetDueDate">Tanggal Tempo *</label><input id="assetDueDate" type="date" name="tgl_tempo" class="form-control" disabled></div>
                            <div class="col-sm-12 form-group"><label for="assetReceipt">Bukti Nota *</label><input id="assetReceipt" type="file" name="bukti_nota" class="form-control" accept=".jpg,.jpeg,.png,.pdf" required><small class="text-muted">Format JPG, PNG, atau PDF; maksimal 5 MB.</small></div>
                        </div></div>
                    </div>

                    <div class="ibox">
                        <div class="ibox-title"><h5><i class="fa fa-list"></i> Detail Transaksi</h5></div>
                        <div class="ibox-content table-responsive">
                            <table class="table table-bordered asset-transaction-table" id="assetTransactionItems">
                                <thead><tr><th>Kode Transaksi *</th><th>Deskripsi *</th><th width="90">Qty</th><th width="145">Harga Satuan</th><th width="145">Total</th><th width="45"><button type="button" class="btn btn-xs btn-success" id="addAssetTransactionItem">+</button></th></tr></thead>
                                <tbody id="assetTransactionItemsBody"></tbody>
                                <tfoot>
                                    <tr><th colspan="3" class="text-right">Subtotal</th><th colspan="2"><input id="assetSubtotalDisplay" class="form-control text-right" value="0" readonly><input type="hidden" id="assetSubtotal" name="subtotal" value="0"></th><th></th></tr>
                                    <tr><th colspan="2">PPN</th><th colspan="1"><input id="assetPpn" type="number" name="ppn" class="form-control text-right" value="0" min="0" step="0.01"></th><th>PPN</th><th><input id="assetPpnDisplay" class="form-control text-right" value="0" readonly></th><th></th></tr>
                                    <tr><th colspan="3" class="text-right">Diskon</th><th colspan="2"><input id="assetDiscount" type="number" name="diskon" class="form-control text-right" value="0" min="0" step="0.01"></th><th></th></tr>
                                    <tr><th colspan="3" class="text-right">Grand Total</th><th colspan="2"><input id="assetGrandTotal" class="form-control text-right asset-grand-total" value="0" readonly></th><th></th></tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="col-lg-4">
                    <div class="ibox">
                        <div class="ibox-title"><h5><i class="fa fa-cube"></i> Data Asset</h5></div>
                        <div class="ibox-content" id="assetDataContainer"></div>
                        <div class="ibox-footer"><button type="button" class="btn btn-primary btn-block" id="addAsset"><i class="fa fa-plus-circle"></i> Tambah Asset</button></div>
                    </div>
                    <div class="ibox">
                        <div class="ibox-title"><h5><i class="fa fa-calculator"></i> Perhitungan</h5></div>
                        <div class="ibox-content">
                            <div class="form-group"><label>Total Asset</label><input id="totalAssetValue" class="form-control" value="0" readonly></div>
                            <div class="form-group"><label>Jumlah Asset</label><input id="assetCount" class="form-control" value="0" readonly></div>
                            <div class="form-group"><label>Rata-rata per Asset</label><input id="averagePerAsset" class="form-control" value="0" readonly></div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="text-center asset-submit-wrap"><button type="submit" class="btn btn-primary btn-lg"><i class="fa fa-save"></i> Simpan Transaksi Asset</button></div>
        </form>
    </div>
@endsection

@section('styles')
    <style>
        .asset-create-heading { display:flex; align-items:center; justify-content:space-between; gap:12px; margin-bottom:18px; }
        .asset-create-heading h3 { margin:0 0 5px; color:#164e3b; }
        .asset-create-heading p { margin:0; }
        .asset-transaction-table { min-width:700px; }
        .asset-transaction-table th { white-space:nowrap; }
        .asset-transaction-table td { vertical-align:middle !important; }
        .asset-grand-total { font-weight:700; }
        .asset-form { padding:12px; margin-bottom:12px; border:1px solid #e3ece7; border-radius:9px; background:#fbfdfc; }
        .asset-form-heading { display:flex; align-items:center; justify-content:space-between; gap:8px; margin-bottom:10px; color:#164e3b; }
        .asset-form .form-group { margin-bottom:10px; }
        .asset-submit-wrap { margin-top:8px; }
        @media (max-width:600px) { .asset-create-heading { align-items:flex-start; flex-direction:column; } }
    </style>
@endsection

@section('scripts')
    @parent
    <script>
        (function () {
            const codes = @json($transactionCodes);
            const form = document.getElementById('assetTransactionForm');
            const itemsBody = document.getElementById('assetTransactionItemsBody');
            const assetContainer = document.getElementById('assetDataContainer');
            const money = (value) => new Intl.NumberFormat('id-ID').format(Number(value) || 0);
            const numberValue = (value) => Number.parseFloat(String(value).replace(/[^\d.-]/g, '')) || 0;
            let transactionCounter = 0;
            let assetCounter = 0;

            function codeOptions() {
                return Object.entries(codes).map(([value, label]) => `<option value="${value}">${label}</option>`).join('');
            }

            function addTransactionItem() {
                const index = transactionCounter++;
                itemsBody.insertAdjacentHTML('beforeend', `
                    <tr>
                        <td><select class="form-control input-sm" name="transactions[${index}][idkodetransaksi]" required><option value="">-- Pilih Kode --</option>${codeOptions()}</select></td>
                        <td><input class="form-control input-sm" name="transactions[${index}][description]" required></td>
                        <td><input class="form-control input-sm text-right item-qty" type="number" name="transactions[${index}][jml]" value="1" min="1" step="0.001" required></td>
                        <td><input class="form-control input-sm text-right item-price" type="number" name="transactions[${index}][nominal]" value="0" min="0" step="0.01" required></td>
                        <td><input class="form-control input-sm text-right item-total" value="0" readonly></td>
                        <td><button type="button" class="btn btn-xs btn-danger remove-transaction">×</button></td>
                    </tr>`);
                recalculate();
            }

            function addAsset() {
                const index = assetCounter++;
                const today = new Date().toISOString().slice(0, 10);
                assetContainer.insertAdjacentHTML('beforeend', `
                    <div class="asset-form">
                        <div class="asset-form-heading"><strong>Asset #${assetCounter}</strong><button type="button" class="btn btn-xs btn-danger remove-asset"><i class="fa fa-trash"></i></button></div>
                        <div class="form-group"><label>Nama Asset *</label><input class="form-control input-sm" name="assets[${index}][nama_aset]" required></div>
                        <div class="row">
                            <div class="col-xs-6"><div class="form-group"><label>Tanggal Mulai Susut *</label><input class="form-control input-sm" type="date" name="assets[${index}][tanggal_mulai_susut]" value="${today}" required></div></div>
                            <div class="col-xs-6"><div class="form-group"><label>Umur Ekonomis (bulan) *</label><input class="form-control input-sm" type="number" name="assets[${index}][umur_ekonomis]" value="60" min="1" required></div></div>
                            <div class="col-xs-6"><div class="form-group"><label>Nilai Residu</label><input class="form-control input-sm" type="number" name="assets[${index}][nilai_residu]" value="0" min="0" step="0.01"></div></div>
                            <div class="col-xs-6"><div class="form-group"><label>Metode Penyusutan *</label><select class="form-control input-sm" name="assets[${index}][metode_penyusutan]" required><option value="garis_lurus">Garis Lurus</option><option value="saldo_menurun">Saldo Menurun</option></select></div></div>
                            <div class="col-xs-6"><div class="form-group"><label>Persentase Susut (%)</label><input class="form-control input-sm" type="number" name="assets[${index}][persentase_susut]" value="20" min="0" max="100" step="0.1"></div></div>
                            <div class="col-xs-6"><div class="form-group"><label>Harga Perolehan</label><input class="form-control input-sm text-right asset-price" value="0" readonly></div></div>
                        </div>
                        <div class="form-group"><label>Lokasi</label><input class="form-control input-sm" name="assets[${index}][lokasi]" placeholder="Contoh: Kantor Pusat"></div>
                        <div class="form-group"><label>PIC</label><input class="form-control input-sm" name="assets[${index}][pic]" placeholder="Penanggung Jawab"></div>
                        <div class="form-group"><label>Keterangan</label><textarea class="form-control input-sm" name="assets[${index}][keterangan]" rows="2"></textarea></div>
                    </div>`);
                recalculate();
            }

            function recalculate() {
                let subtotal = 0;
                itemsBody.querySelectorAll('tr').forEach((row) => {
                    const total = numberValue(row.querySelector('.item-qty')?.value) * numberValue(row.querySelector('.item-price')?.value);
                    row.querySelector('.item-total').value = money(total);
                    subtotal += total;
                });
                const ppn = numberValue(document.getElementById('assetPpn').value);
                const discount = numberValue(document.getElementById('assetDiscount').value);
                const grandTotal = subtotal + ppn - discount;
                document.getElementById('assetSubtotalDisplay').value = money(subtotal);
                document.getElementById('assetSubtotal').value = subtotal.toFixed(2);
                document.getElementById('assetPpnDisplay').value = money(ppn);
                document.getElementById('assetGrandTotal').value = money(grandTotal);
                const count = assetContainer.querySelectorAll('.asset-form').length;
                const average = count ? grandTotal / count : 0;
                document.getElementById('totalAssetValue').value = money(grandTotal);
                document.getElementById('assetCount').value = count;
                document.getElementById('averagePerAsset').value = money(average);
                assetContainer.querySelectorAll('.asset-price').forEach((input) => { input.value = money(average); });
            }

            document.getElementById('addAssetTransactionItem').addEventListener('click', addTransactionItem);
            document.getElementById('addAsset').addEventListener('click', addAsset);
            document.addEventListener('click', (event) => {
                const removeItem = event.target.closest('.remove-transaction');
                if (removeItem) {
                    if (itemsBody.querySelectorAll('tr').length > 1) removeItem.closest('tr').remove();
                    recalculate();
                }
                const removeAsset = event.target.closest('.remove-asset');
                if (removeAsset) {
                    if (assetContainer.querySelectorAll('.asset-form').length > 1) removeAsset.closest('.asset-form').remove();
                    else window.alert('Minimal harus ada 1 asset.');
                    recalculate();
                }
            });
            form.addEventListener('input', recalculate);
            document.getElementById('assetPaymentMethod').addEventListener('change', (event) => {
                const dueDate = document.getElementById('assetDueDate');
                const tempo = event.target.value === 'tempo';
                dueDate.disabled = !tempo;
                dueDate.required = tempo;
                if (!tempo) dueDate.value = '';
            });
            form.addEventListener('submit', async (event) => {
                event.preventDefault();
                if (numberValue(document.getElementById('assetGrandTotal').value) <= 0) {
                    window.alert('Total transaksi harus lebih dari 0.');
                    return;
                }
                if (!window.confirm('Simpan transaksi aset?')) return;
                const response = await fetch(form.action, { method: 'POST', body: new FormData(form), headers: { Accept: 'application/json' } });
                const result = await response.json().catch(() => ({}));
                if (!response.ok || !result.success) {
                    window.alert(result.message || 'Transaksi aset gagal disimpan.');
                    return;
                }
                window.location.href = @json(route('assets.index'));
            });

            addTransactionItem();
            addAsset();
            recalculate();
        }());
    </script>
@endsection
