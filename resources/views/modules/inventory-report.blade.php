@extends('layouts.app')

@section('title', $pageTitle)

@section('content')
    <div class="wrapper wrapper-content animated fadeInRight">
        <div class="report-heading">
            <span>LAPORAN</span>
            <h2>Persediaan</h2>
            <p>Ringkasan stok berdasarkan bahan baku dan produk pada unit aktif.</p>
        </div>
        <div class="row">
            <div class="col-md-4"><div class="report-metric"><small>Bahan baku</small><strong>{{ number_format($ingredients->count()) }}</strong></div></div>
            <div class="col-md-4"><div class="report-metric"><small>Item stok menipis</small><strong>{{ number_format($lowStockIngredients->count() + $lowStockProducts->count()) }}</strong></div></div>
            <div class="col-md-4"><div class="report-metric"><small>Nilai stok bahan baku</small><strong>Rp {{ number_format($ingredientStockValue, 0, ',', '.') }}</strong></div></div>
        </div>
        <div class="ibox">
            <div class="ibox-title"><h5>Stok Bahan Baku</h5></div>
            <div class="ibox-content table-responsive">
                <table class="table table-hover">
                    <thead><tr><th>Bahan</th><th>Stok</th><th>Minimum</th><th>Biaya / satuan</th><th>Nilai stok</th><th>Status</th></tr></thead>
                    <tbody>
                    @forelse ($ingredients as $ingredient)
                        <tr>
                            <td>{{ $ingredient->name }} <small class="report-unit">{{ $ingredient->code }}</small></td>
                            <td>{{ format_qty($ingredient->stock) }} {{ $ingredient->unit }}</td>
                            <td>{{ format_qty($ingredient->minimum_stock) }} {{ $ingredient->unit }}</td>
                            <td>Rp {{ number_format($ingredient->unit_cost, 2, ',', '.') }}</td>
                            <td>Rp {{ number_format((float) $ingredient->stock * (float) $ingredient->unit_cost, 0, ',', '.') }}</td>
                            <td><span class="label label-{{ $ingredient->stock <= $ingredient->minimum_stock ? 'warning' : 'success' }}">{{ $ingredient->stock <= $ingredient->minimum_stock ? 'Menipis' : 'Aman' }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted">Belum ada data bahan baku.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        <div class="ibox">
            <div class="ibox-title"><h5>Stok Produk</h5></div>
            <div class="ibox-content table-responsive">
                <table class="table table-hover">
                    <thead><tr><th>Produk</th><th>Stok tersedia</th><th>Minimum</th><th>Jenis stok</th><th>Status</th></tr></thead>
                    <tbody>
                    @forelse ($products as $product)
                        <tr>
                            <td>{{ $product->name }} <small class="report-unit">{{ $product->sku }}</small></td>
                            <td>{{ format_qty($product->available_quantity) }} {{ $product->unit }}</td>
                            <td>{{ format_qty($product->minimum_stock) }} {{ $product->unit }}</td>
                            <td>{{ $product->has_recipe ? 'Dari resep bahan baku' : 'Stok produk langsung' }}</td>
                            <td><span class="label label-{{ $product->available_quantity <= $product->minimum_stock ? 'warning' : 'success' }}">{{ $product->available_quantity <= $product->minimum_stock ? 'Menipis' : 'Aman' }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-muted">Belum ada produk dengan stok yang dilacak.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection

@section('scripts')
    @parent
    <style>
        .report-heading { padding:8px 0 16px; }
        .report-heading > span { color:#07845f; font-size:11px; font-weight:700; letter-spacing:1px; }
        .report-heading h2 { margin:5px 0; color:#164e3b; font-weight:700; }
        .report-heading p,.report-unit { color:#71827a; }
        .report-unit { display:block; margin-top:3px; }
        .report-metric { display:flex; flex-direction:column; gap:7px; padding:16px 18px; margin-bottom:18px; border:1px solid #e6eee9; border-radius:10px; background:#fff; }
        .report-metric small { color:#71827a; }
        .report-metric strong { color:#065f46; font-size:22px; }
    </style>
@endsection
