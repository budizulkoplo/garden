@extends('layouts.app')

@section('title', $pageTitle)

@section('content')
    <div class="wrapper wrapper-content animated fadeInRight">
        <div class="row"><div class="col-lg-12">
            <div class="ibox">
                <div class="ibox-title inventory-list-heading">
                    <div><h5>Mutasi Stok</h5><small class="text-muted">Riwayat pemasukan, pengeluaran, pembelian, penjualan, pre-order, dan penyesuaian stok unit ini.</small></div>
                    <button class="btn btn-primary btn-sm" type="button" data-open-modal="movementFormPanel"><i class="fa fa-plus"></i> Catat mutasi</button>
                </div>
                <div class="ibox-content table-responsive">
                    <table class="table table-hover js-datatable">
                        <thead><tr><th>Waktu</th><th>Item</th><th>Jenis</th><th>Perubahan</th><th>Catatan / Referensi</th></tr></thead>
                        <tbody>
                        @forelse ($movements as $movement)
                            @php
                                $movementLabels = [
                                    'opening' => 'Stok awal',
                                    'purchase' => 'Pembelian',
                                    'stock_in' => 'Stok masuk',
                                    'stock_out' => 'Stok keluar',
                                    'stock_opname' => 'Stok opname',
                                    'sale' => 'Penjualan',
                                    'preorder_reservation' => 'Pencadangan stok pre-order',
                                    'preorder_release' => 'Pengembalian pre-order',
                                ];
                            @endphp
                            <tr>
                                <td>{{ $movement['created_at']?->format('d-m-Y H:i') ?? '-' }}</td>
                                <td><strong>{{ $movement['item_name'] }}</strong><small class="movement-subtitle">{{ $movement['item_type'] }}</small></td>
                                <td>{{ $movementLabels[$movement['type']] ?? ucfirst(str_replace('_', ' ', $movement['type'])) }}</td>
                                <td class="{{ $movement['quantity'] >= 0 ? 'text-success' : 'text-danger' }}">
                                    <strong>{{ $movement['quantity'] > 0 ? '+' : '' }}{{ format_qty($movement['quantity']) }} {{ $movement['unit'] }}</strong>
                                </td>
                                <td>{{ $movement['notes'] ?: '-' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-muted">Belum ada riwayat mutasi stok.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div></div>
    </div>

    <div id="movementFormPanel" class="simple-modal-overlay" aria-hidden="true">
        <div class="simple-modal" role="dialog" aria-modal="true" aria-labelledby="movementModalTitle">
            <form method="POST" action="{{ route('inventory.movements.store') }}">
                @csrf
                <div class="simple-modal-head"><div><h4 id="movementModalTitle">Catat mutasi manual</h4><p>Pilih item dan arah perubahan stok.</p></div><button type="button" class="simple-modal-close" data-close-modal="movementFormPanel" aria-label="Tutup">&times;</button></div>
                <div class="simple-modal-body"><div class="row">
                    <div class="col-md-6 form-group"><label for="movementItemType">Jenis persediaan</label><select id="movementItemType" name="item_type" class="form-control" required><option value="ingredient">Bahan baku</option><option value="product">Produk stok langsung</option></select></div>
                    <div class="col-md-6 form-group"><label for="movementItemId">Item</label><select id="movementItemId" name="item_id" class="form-control" required></select></div>
                    <div class="col-md-3 form-group"><label for="movementDirection">Arah mutasi</label><select id="movementDirection" name="direction" class="form-control" required><option value="in">Stok masuk</option><option value="out">Stok keluar</option></select></div>
                    <div class="col-md-3 form-group"><label for="movementQuantity">Jumlah</label><input id="movementQuantity" type="number" name="quantity" min="0.001" max="99999999999.999" step="0.001" class="form-control" required></div>
                    <div class="col-md-12 form-group"><label for="movementNotes">Alasan / catatan</label><textarea id="movementNotes" name="notes" class="form-control" rows="2" maxlength="1000" required></textarea></div>
                </div></div>
                <div class="simple-modal-footer"><button type="button" class="btn btn-default" data-close-modal="movementFormPanel">Batal</button><button type="submit" class="btn btn-primary">Simpan mutasi</button></div>
            </form>
        </div>
    </div>
@endsection

@section('scripts')
    @parent
    <style>
        .inventory-list-heading { display:flex; align-items:center; justify-content:space-between; gap:12px; }
        .inventory-list-heading > div { display:flex; flex-direction:column; align-items:flex-start; gap:4px; }
        .inventory-list-heading h5 { float:none; margin:0; }
        .inventory-list-heading > div > small { display:block; }
        .inventory-list-heading h5 { display:block; margin-bottom:4px; }
        .inventory-list-heading > div > small { display:block; }
        .movement-subtitle { display:block; margin-top:4px; color:#71827a; }
        @media (max-width:600px) { .inventory-list-heading { align-items:flex-start; flex-direction:column; } }
    </style>
    <script>
        (function () {
            const inventory = {
                ingredient: {{ \Illuminate\Support\Js::from($ingredients->map(fn ($item) => ['id' => $item->id, 'name' => $item->name, 'unit' => $item->unit])->values()) }},
                product: {{ \Illuminate\Support\Js::from($products->map(fn ($item) => ['id' => $item->id, 'name' => $item->name, 'unit' => $item->unit])->values()) }},
            };
            const typeSelect = document.getElementById('movementItemType');
            const itemSelect = document.getElementById('movementItemId');

            function updateItems() {
                itemSelect.replaceChildren();
                const placeholder = document.createElement('option');
                placeholder.value = '';
                placeholder.textContent = inventory[typeSelect.value].length ? 'Pilih item' : 'Tidak ada item tersedia';
                itemSelect.appendChild(placeholder);
                inventory[typeSelect.value].forEach((item) => {
                    const option = document.createElement('option');
                    option.value = String(item.id);
                    option.textContent = `${item.name} (${item.unit})`;
                    itemSelect.appendChild(option);
                });
            }

            typeSelect.addEventListener('change', updateItems);
            updateItems();
        }());
    </script>
@endsection
