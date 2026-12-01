@extends('layouts.app')

@section('title', $pageTitle)

@section('content')
    <div class="wrapper wrapper-content animated fadeInRight">
        <div class="row"><div class="col-lg-12">
            <div class="ibox">
                <div class="ibox-title inventory-list-heading">
                    <div><h5>Belanja Stok</h5><small class="text-muted">Penerimaan bahan baku menambah stok dan memperbarui HPP resep dengan biaya rata-rata tertimbang.</small></div>
                    <button class="btn btn-primary btn-sm" type="button" data-open-form="purchaseFormPanel"><i class="fa fa-plus"></i> Catat belanja</button>
                </div>
                <div class="ibox-content table-responsive">
                    <table class="table table-hover js-datatable">
                        <thead><tr><th>Invoice</th><th>Tanggal</th><th>Supplier</th><th>Item</th><th>Total</th></tr></thead>
                        <tbody>
                        @forelse ($purchases as $purchase)
                            <tr>
                                <td><strong>{{ $purchase->invoice_number }}</strong></td>
                                <td>{{ $purchase->purchase_date->format('d-m-Y') }}</td>
                                <td>{{ $purchase->supplier_name ?: '-' }}</td>
                                <td>
                                    @foreach ($purchase->items as $item)
                                        <span class="purchase-item">{{ $item->ingredient_name }} · {{ format_qty($item->qty) }} {{ $item->unit }}</span>
                                    @endforeach
                                </td>
                                <td>Rp {{ number_format($purchase->total, 0, ',', '.') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-muted">Belum ada transaksi belanja stok.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div></div>
    </div>

    <section id="purchaseFormPanel" class="inventory-form-panel" hidden aria-labelledby="purchaseModalTitle">
            <form method="POST" action="{{ route('purchases.store') }}" id="purchaseForm">
                @csrf
                <div class="inventory-form-heading"><div><h4 id="purchaseModalTitle">Catat belanja bahan baku</h4><p class="text-muted">Stok dan HPP bahan diperbarui setelah transaksi disimpan.</p></div><button type="button" class="btn btn-default btn-sm" data-close-form="purchaseFormPanel">Tutup</button></div>
                <div>
                    <div class="row">
                        <div class="col-sm-4 form-group"><label for="purchaseDate">Tanggal</label><input id="purchaseDate" type="date" name="purchase_date" class="form-control" value="{{ now()->toDateString() }}" required></div>
                        <div class="col-sm-8 form-group"><label for="purchaseSupplier">Supplier</label><input id="purchaseSupplier" type="text" name="supplier_name" class="form-control" maxlength="255"></div>
                        <div class="col-sm-12 form-group"><label for="purchaseNotes">Catatan</label><textarea id="purchaseNotes" name="notes" class="form-control" rows="2"></textarea></div>
                    </div>
                    <div class="purchase-items-heading"><strong>Item belanja</strong><button type="button" class="btn btn-default btn-xs" id="addPurchaseRow"><i class="fa fa-plus"></i> Tambah item</button></div>
                    <div id="purchaseRows"></div>
                    <div class="purchase-total">Perkiraan total: <strong id="purchaseTotal">Rp 0</strong></div>
                </div>
                <div class="inventory-form-footer"><button type="button" class="btn btn-default" data-close-form="purchaseFormPanel">Batal</button><button type="submit" class="btn btn-primary">Simpan belanja</button></div>
            </form>
    </section>
@endsection

@section('scripts')
    @parent
    <style>
        .inventory-list-heading,.purchase-items-heading { display:flex; align-items:center; justify-content:space-between; gap:12px; }
        .inventory-list-heading h5 { display:block; margin-bottom:4px; }
        .inventory-list-heading > div > small { display:block; }
        .inventory-form-panel { padding:18px; margin:0 0 20px; border:1px solid #dfece5; border-radius:10px; background:#fff; box-shadow:0 4px 18px rgba(6,78,59,.045); }
        .inventory-form-heading,.inventory-form-footer { display:flex; align-items:center; justify-content:space-between; gap:10px; }
        .inventory-form-heading { margin-bottom:16px; }
        .inventory-form-heading h4 { margin:0 0 5px; color:#065f46; }
        .inventory-form-heading p { margin:0; }
        .inventory-form-footer { justify-content:flex-end; padding-top:14px; border-top:1px solid #e8f0ec; }
        .purchase-item { display:block; white-space:nowrap; }
        .purchase-items-heading { padding:8px 0; border-top:1px solid #e8f0ec; }
        .purchase-row { display:grid; grid-template-columns:minmax(0,2fr) minmax(100px,1fr) minmax(115px,1fr) 38px; gap:8px; align-items:end; margin-bottom:10px; }
        .purchase-row .form-group { margin:0; }
        .purchase-total { padding:10px 0 0; text-align:right; color:#065f46; }
        @media (max-width:600px) {
            .inventory-list-heading,.inventory-form-heading { align-items:flex-start; flex-direction:column; }
            .inventory-form-panel { padding:12px; }
            .purchase-row { grid-template-columns:1fr 1fr; }
        }
    </style>
    <script>
        (function () {
            const ingredients = {{ \Illuminate\Support\Js::from($ingredientsJson) }};
            const rows = document.getElementById('purchaseRows');
            let nextIndex = 0;

            function updateTotal() {
                const total = [...rows.querySelectorAll('.purchase-row')].reduce((sum, row) => {
                    return sum + Number(row.querySelector('.purchase-quantity').value || 0) * Number(row.querySelector('.purchase-unit-price').value || 0);
                }, 0);
                document.getElementById('purchaseTotal').textContent = `Rp ${new Intl.NumberFormat('id-ID').format(total)}`;
            }

            function addRow() {
                const index = nextIndex++;
                const row = document.createElement('div');
                row.className = 'purchase-row';
                const ingredientGroup = document.createElement('div');
                ingredientGroup.className = 'form-group';
                const ingredientLabel = document.createElement('label');
                ingredientLabel.textContent = 'Bahan baku';
                const select = document.createElement('select');
                select.name = `items[${index}][ingredient_id]`;
                select.className = 'form-control';
                select.required = true;
                const placeholder = document.createElement('option');
                placeholder.value = '';
                placeholder.textContent = 'Pilih bahan';
                select.appendChild(placeholder);
                ingredients.forEach((ingredient) => {
                    const option = document.createElement('option');
                    option.value = String(ingredient.id);
                    option.textContent = `${ingredient.name} (${ingredient.unit})`;
                    select.appendChild(option);
                });
                ingredientGroup.append(ingredientLabel, select);

                const quantityGroup = document.createElement('div');
                quantityGroup.className = 'form-group';
                const quantityLabel = document.createElement('label');
                quantityLabel.textContent = 'Jumlah';
                const quantity = document.createElement('input');
                quantity.type = 'number';
                quantity.name = `items[${index}][qty]`;
                quantity.min = '0.001';
                quantity.max = '99999999999.999';
                quantity.step = '0.001';
                quantity.className = 'form-control purchase-quantity';
                quantity.placeholder = 'Jumlah';
                quantity.required = true;
                quantityGroup.append(quantityLabel, quantity);

                const priceGroup = document.createElement('div');
                priceGroup.className = 'form-group';
                const priceLabel = document.createElement('label');
                priceLabel.textContent = 'Harga / satuan';
                const price = document.createElement('input');
                price.type = 'number';
                price.name = `items[${index}][unit_price]`;
                price.min = '0';
                price.max = '999999999999.99';
                price.step = '0.01';
                price.className = 'form-control purchase-unit-price';
                price.placeholder = 'Harga per satuan';
                price.required = true;
                priceGroup.append(priceLabel, price);

                const remove = document.createElement('button');
                remove.type = 'button';
                remove.className = 'btn btn-default btn-sm';
                remove.setAttribute('aria-label', 'Hapus item belanja');
                remove.textContent = '×';
                remove.addEventListener('click', () => {
                    row.remove();
                    updateTotal();
                });
                select.addEventListener('change', () => {
                    const ingredient = ingredients.find((item) => item.id === Number(select.value));
                    if (ingredient && !price.value) price.value = ingredient.unit_cost.toFixed(2);
                });
                quantity.addEventListener('input', updateTotal);
                price.addEventListener('input', updateTotal);
                row.append(ingredientGroup, quantityGroup, priceGroup, remove);
                rows.appendChild(row);
            }

            document.getElementById('addPurchaseRow').addEventListener('click', addRow);
            addRow();
        }());
    </script>
@endsection
