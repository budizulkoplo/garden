@extends('layouts.app')

@section('title', $pageTitle)

@section('content')
    <div class="wrapper wrapper-content animated fadeInRight">
        <div class="row"><div class="col-lg-12">
            <div class="ibox">
                <div class="ibox-title inventory-list-heading">
                    <div><h5>Stok Opname</h5><small class="text-muted">Mulai periode opname, hitung seluruh item, lalu simpan selisih untuk memperbarui stok.</small></div>
                    <button class="btn btn-primary btn-sm" type="button" data-open-form="opnameFormPanel"><i class="fa fa-play"></i> Mulai periode baru</button>
                </div>
                <div class="ibox-content">
                    <section id="opnameFormPanel" class="inventory-form-panel" hidden>
                        <form method="POST" action="{{ route('stock-opnames.store') }}">
                            @csrf
                            <div class="inventory-form-heading">
                                <div><h4>Periode opname baru</h4><p class="text-muted">Masukkan jumlah fisik setiap barang. Stok sistem ditampilkan sebagai pembanding.</p></div>
                                <button type="button" class="btn btn-default btn-sm" data-close-form="opnameFormPanel">Tutup</button>
                            </div>
                            <div class="row">
                                <div class="col-sm-4 form-group"><label for="opnameDate">Tanggal periode</label><input id="opnameDate" type="date" name="opname_date" class="form-control" value="{{ now()->toDateString() }}" required></div>
                                <div class="col-sm-8 form-group"><label for="opnameNotes">Catatan periode</label><input id="opnameNotes" name="notes" class="form-control" maxlength="1000" placeholder="Opsional"></div>
                            </div>
                            <div class="table-responsive">
                                <table class="table table-bordered table-hover opname-count-table">
                                    <thead><tr><th>Jenis</th><th>Barang</th><th>Stok sistem</th><th>Stok fisik</th></tr></thead>
                                    <tbody>
                                    @php
                                        $itemIndex = 0;
                                    @endphp
                                    @foreach ($ingredients as $ingredient)
                                        <tr>
                                            <td><span class="label label-success">Bahan baku</span></td>
                                            <td><strong>{{ $ingredient->name }}</strong><small class="opname-unit">{{ $ingredient->unit }}</small></td>
                                            <td>{{ format_qty($ingredient->stock) }} {{ $ingredient->unit }}</td>
                                            <td>
                                                <input type="hidden" name="items[{{ $itemIndex }}][item_type]" value="ingredient">
                                                <input type="hidden" name="items[{{ $itemIndex }}][item_id]" value="{{ $ingredient->id }}">
                                                <input type="number" name="items[{{ $itemIndex }}][actual_stock]" min="0" max="99999999999.999" step="0.001" class="form-control" required>
                                            </td>
                                        </tr>
                                        @php
                                            $itemIndex++;
                                        @endphp
                                    @endforeach
                                    @foreach ($products as $product)
                                        <tr>
                                            <td><span class="label label-primary">Produk</span></td>
                                            <td><strong>{{ $product->name }}</strong><small class="opname-unit">{{ $product->unit }}</small></td>
                                            <td>{{ format_qty($product->stock) }} {{ $product->unit }}</td>
                                            <td>
                                                <input type="hidden" name="items[{{ $itemIndex }}][item_type]" value="product">
                                                <input type="hidden" name="items[{{ $itemIndex }}][item_id]" value="{{ $product->id }}">
                                                <input type="number" name="items[{{ $itemIndex }}][actual_stock]" min="0" max="99999999999.999" step="0.001" class="form-control" required>
                                            </td>
                                        </tr>
                                        @php
                                            $itemIndex++;
                                        @endphp
                                    @endforeach
                                    @if ($itemIndex === 0)
                                        <tr><td colspan="4" class="text-center text-muted">Belum ada stok aktif yang dapat dihitung.</td></tr>
                                    @endif
                                    </tbody>
                                </table>
                            </div>
                            @if ($itemIndex > 0)
                                <button type="submit" class="btn btn-primary"><i class="fa fa-check"></i> Simpan &amp; tutup periode</button>
                            @endif
                        </form>
                    </section>

                    <h5 class="opname-history-title">Periode opname sebelumnya</h5>
                    <div class="table-responsive">
                        <table class="table table-hover js-datatable">
                            <thead><tr><th>Nomor periode</th><th>Tanggal</th><th>Jumlah item</th><th>Ringkasan selisih</th><th>Catatan</th></tr></thead>
                            <tbody>
                            @forelse ($stockOpnames as $opname)
                                <tr>
                                    <td><strong>{{ $opname->opname_number }}</strong></td>
                                    <td>{{ $opname->opname_date->format('d-m-Y') }}</td>
                                    <td>{{ $opname->items->count() }}</td>
                                    <td>
                                        @php
                                            $increased = $opname->items->where('difference', '>', 0)->count();
                                            $decreased = $opname->items->where('difference', '<', 0)->count();
                                        @endphp
                                        <span class="text-success">{{ $increased }} bertambah</span>,
                                        <span class="text-danger">{{ $decreased }} berkurang</span>
                                    </td>
                                    <td>{{ $opname->notes ?: '-' }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="text-center text-muted">Belum ada periode stok opname.</td></tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div></div>
    </div>
@endsection

@section('scripts')
    @parent
    <style>
        .inventory-list-heading,.inventory-form-heading { display:flex; align-items:center; justify-content:space-between; gap:12px; }
        .inventory-list-heading > div { display:flex; flex-direction:column; align-items:flex-start; gap:4px; }
        .inventory-list-heading h5 { float:none; margin:0; }
        .inventory-list-heading > div > small { display:block; }
        .inventory-form-panel { padding:18px; margin:0 0 24px; border:1px solid #dfece5; border-radius:10px; background:#fbfefc; }
        .inventory-form-heading { margin-bottom:16px; }
        .inventory-form-heading h4 { margin:0 0 5px; color:#065f46; }
        .inventory-form-heading p { margin:0; }
        .opname-count-table th,.opname-count-table td { vertical-align:middle !important; }
        .opname-count-table input { min-width:130px; }
        .opname-unit { display:block; color:#71827a; }
        .opname-history-title { margin:18px 0 12px; font-weight:700; color:#164e3b; }
        @media (max-width:600px) {
            .inventory-list-heading,.inventory-form-heading { align-items:flex-start; flex-direction:column; }
            .inventory-form-panel { padding:12px; }
            .opname-count-table { min-width:620px; }
        }
    </style>
@endsection
