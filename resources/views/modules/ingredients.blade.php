@extends('layouts.app')

@section('title', $pageTitle)

@section('content')
    <div class="wrapper wrapper-content animated fadeInRight">
        <div class="row"><div class="col-lg-12">
            <div class="ibox">
                <div class="ibox-title inventory-list-heading">
                    <div><h5>Bahan Baku</h5><small class="text-muted">Kelola persediaan bahan dan biaya per satuan dasar untuk perhitungan HPP.</small></div>
                    <div class="inventory-actions">
                        <a href="{{ route('inventory.movements') }}" class="btn btn-default btn-sm"><i class="fa fa-exchange"></i> Mutasi stok</a>
                        <button class="btn btn-primary btn-sm" type="button" data-open-modal="ingredientFormPanel" data-mode="create"><i class="fa fa-plus"></i> Bahan baru</button>
                    </div>
                </div>
                <div class="ibox-content table-responsive">
                    <table class="table table-hover js-datatable">
                        <thead><tr><th>Kode</th><th>Bahan baku</th><th>Stok</th><th>Minimum</th><th>HPP / satuan</th><th>Harga jual / satuan</th><th>Status</th><th>Aksi</th></tr></thead>
                        <tbody>
                        @forelse ($ingredients as $ingredient)
                            <tr>
                                <td>{{ $ingredient->code }}</td>
                                <td><strong>{{ $ingredient->name }}</strong><small class="ingredient-subtitle">Rp {{ number_format($ingredient->latest_purchase_price, 0, ',', '.') }} / {{ format_qty($ingredient->price_unit_quantity) }} {{ $ingredient->unit }}</small></td>
                                <td><span class="label label-{{ $ingredient->stock <= $ingredient->minimum_stock ? 'warning' : 'primary' }}">{{ format_qty($ingredient->stock) }} {{ $ingredient->unit }}</span></td>
                                <td>{{ format_qty($ingredient->minimum_stock) }} {{ $ingredient->unit }}</td>
                                <td>Rp {{ number_format($ingredient->unit_cost, 2, ',', '.') }} / {{ $ingredient->unit }}</td>
                                <td>Rp {{ number_format((float) $ingredient->selling_price, 2, ',', '.') }} / {{ $ingredient->unit }}</td>
                                <td><span class="label label-{{ $ingredient->is_active ? 'success' : 'default' }}">{{ $ingredient->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                                <td class="ingredient-actions">
                                    <button class="btn btn-xs btn-default" type="button" data-open-modal="ingredientFormPanel" data-mode="edit" data-ingredient-id="{{ $ingredient->id }}">Ubah</button>
                                    <form method="POST" action="{{ route('ingredients.destroy', $ingredient) }}" class="js-confirm-delete">
                                        @csrf
                                        @method('DELETE')
                                        <button class="btn btn-xs btn-danger" type="submit">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="text-center text-muted">Belum ada bahan baku.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div></div>
    </div>

    <div id="ingredientFormPanel" class="simple-modal-overlay" aria-hidden="true">
        <div class="simple-modal" role="dialog" aria-modal="true" aria-labelledby="ingredientModalTitle">
            <form id="ingredientForm" method="POST" action="{{ route('ingredients.store') }}" data-create-action="{{ route('ingredients.store') }}" data-update-base="{{ url('/bahan-baku') }}">
                @csrf
                <div class="simple-modal-head"><div><h4 id="ingredientModalTitle">Bahan baku baru</h4><p>Atur satuan, stok, dan biaya untuk perhitungan HPP.</p></div><button type="button" class="simple-modal-close" data-close-modal="ingredientFormPanel" aria-label="Tutup">&times;</button></div>
                <div class="simple-modal-body">
                    <div class="form-group"><label for="ingredientName">Nama bahan</label><input id="ingredientName" name="name" class="form-control" maxlength="255" required></div>
                    <div class="form-group"><label for="ingredientUnit">Satuan dasar</label><input id="ingredientUnit" name="unit" class="form-control" placeholder="gram, pcs, ml" maxlength="20" required></div>
                    <div class="row">
                        <div class="col-sm-6 form-group" id="ingredientOpeningStockGroup"><label for="ingredientOpeningStock">Stok awal</label><input id="ingredientOpeningStock" name="opening_stock" type="number" min="0" max="99999999999.999" step="0.001" class="form-control" value="0"></div>
                        <div class="col-sm-6 form-group"><label for="ingredientMinimumStock">Minimum stok</label><input id="ingredientMinimumStock" name="minimum_stock" type="number" min="0" step="0.001" class="form-control" value="0"></div>
                    </div>
                    <div class="row">
                        <div class="col-sm-6 form-group"><label for="ingredientPrice">Harga pembelian</label><input id="ingredientPrice" name="latest_purchase_price" type="number" min="0" step="0.01" class="form-control" value="0"></div>
                        <div class="col-sm-6 form-group"><label for="ingredientPriceQuantity">Untuk jumlah satuan</label><input id="ingredientPriceQuantity" name="price_unit_quantity" type="number" min="0.001" step="0.001" class="form-control" value="1" required></div>
                    </div>
                    <div class="form-group"><label for="ingredientSellingPrice">Harga jual per satuan dasar</label><input id="ingredientSellingPrice" name="selling_price" type="number" min="0" step="0.01" class="form-control" value="0" required></div>
                    <div class="form-group"><label for="ingredientStatus">Status</label><select id="ingredientStatus" name="is_active" class="form-control"><option value="1">Aktif</option><option value="0">Nonaktif</option></select></div>
                    <small class="text-muted">Misal harga Rp 8.000 untuk 1.000 gram menghasilkan biaya Rp 8 per gram. Stok sesudah dibuat dikelola melalui belanja, mutasi, dan stok opname.</small>
                </div>
                <div class="simple-modal-footer"><button type="button" class="btn btn-default" data-close-modal="ingredientFormPanel">Batal</button><button type="submit" class="btn btn-primary">Simpan bahan</button></div>
            </form>
        </div>
    </div>
@endsection

@section('scripts')
    @parent
    <style>
        .inventory-list-heading,.inventory-actions,.ingredient-actions { display:flex; align-items:center; justify-content:space-between; gap:8px; }
        .inventory-list-heading > div { display:flex; flex-direction:column; align-items:flex-start; gap:4px; }
        .inventory-list-heading h5 { display:block; float:none; margin:0; }
        .inventory-actions { flex-wrap:wrap; }
        .inventory-list-heading > div > small { display:block; }
        .ingredient-subtitle { display:block; margin-top:4px; color:#71827a; }
        .ingredient-actions { justify-content:flex-start; }
        .ingredient-actions form { margin:0; }
        @media (max-width:600px) { .inventory-list-heading { align-items:flex-start; flex-direction:column; } }
    </style>
    <script>
        (function () {
            const ingredients = {{ \Illuminate\Support\Js::from($ingredients->map(fn ($ingredient) => [
                'id' => $ingredient->id,
                'name' => $ingredient->name,
                'unit' => $ingredient->unit,
                'minimum_stock' => (float) $ingredient->minimum_stock,
                'latest_purchase_price' => (float) $ingredient->latest_purchase_price,
                'selling_price' => (float) $ingredient->selling_price,
                'price_unit_quantity' => (float) $ingredient->price_unit_quantity,
                'is_active' => $ingredient->is_active,
            ])->values()) }};
            const form = document.getElementById('ingredientForm');
            const createAction = form.dataset.createAction;
            const updateBase = form.dataset.updateBase;

            function resetForm() {
                form.reset();
                form.action = createAction;
                document.getElementById('ingredientModalTitle').textContent = 'Bahan baku baru';
                document.getElementById('ingredientOpeningStockGroup').hidden = false;
                document.getElementById('ingredientOpeningStock').disabled = false;
                document.getElementById('ingredientMinimumStock').value = '0';
                document.getElementById('ingredientPrice').value = '0';
                document.getElementById('ingredientSellingPrice').value = '0';
                document.getElementById('ingredientPriceQuantity').value = '1';
                document.getElementById('ingredientStatus').value = '1';
            }

            document.querySelectorAll('[data-open-modal="ingredientFormPanel"]').forEach((button) => {
                button.addEventListener('click', function () {
                    resetForm();
                    if (button.dataset.mode !== 'edit') return;
                    const ingredient = ingredients.find((item) => item.id === Number(button.dataset.ingredientId));
                    if (!ingredient) return;
                    form.action = `${updateBase}/${ingredient.id}/update`;
                    document.getElementById('ingredientModalTitle').textContent = 'Ubah bahan baku';
                    document.getElementById('ingredientName').value = ingredient.name;
                    document.getElementById('ingredientUnit').value = ingredient.unit;
                    document.getElementById('ingredientOpeningStockGroup').hidden = true;
                    document.getElementById('ingredientOpeningStock').disabled = true;
                    document.getElementById('ingredientMinimumStock').value = ingredient.minimum_stock;
                    document.getElementById('ingredientPrice').value = ingredient.latest_purchase_price;
                    document.getElementById('ingredientSellingPrice').value = ingredient.selling_price;
                    document.getElementById('ingredientPriceQuantity').value = ingredient.price_unit_quantity;
                    document.getElementById('ingredientStatus').value = ingredient.is_active ? '1' : '0';
                });
            });
        }());
    </script>
@endsection
