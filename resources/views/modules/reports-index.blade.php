@extends('layouts.app')

@section('title', $pageTitle)

@section('content')
    <div class="wrapper wrapper-content animated fadeInRight">
        <div class="row"><div class="col-lg-12">
            <div class="report-heading">
                <span>ANALISIS UNIT TOKO</span>
                <h2>Laporan</h2>
                <p>Pilih jenis laporan yang ingin ditinjau untuk unit aktif.</p>
            </div>
        </div></div>
        <div class="row">
            @foreach ([
                ['title' => 'Laporan Penjualan', 'description' => 'Ringkasan transaksi, omzet, dan penjualan terbaru.', 'icon' => 'fa-line-chart', 'route' => 'reports.sales'],
                ['title' => 'Laporan Persediaan', 'description' => 'Posisi stok bahan baku, stok produk, dan item menipis.', 'icon' => 'fa-cubes', 'route' => 'reports.inventory'],
                ['title' => 'Laporan Pembelian', 'description' => 'Riwayat belanja stok dan nilai pembelian bahan baku.', 'icon' => 'fa-cart-plus', 'route' => 'reports.purchases'],
            ] as $report)
                <div class="col-md-4">
                    <a class="report-card" href="{{ route($report['route']) }}">
                        <span class="report-icon"><i class="fa {{ $report['icon'] }}"></i></span>
                        <span class="report-card-copy"><strong>{{ $report['title'] }}</strong><small>{{ $report['description'] }}</small></span>
                        <i class="fa fa-arrow-right report-arrow"></i>
                    </a>
                </div>
            @endforeach
        </div>
    </div>
@endsection

@section('scripts')
    @parent
    <style>
        .report-heading { padding:8px 0 18px; }
        .report-heading > span { color:#07845f; font-size:11px; font-weight:700; letter-spacing:1px; }
        .report-heading h2 { margin:5px 0; color:#164e3b; font-weight:700; }
        .report-heading p { color:#71827a; }
        .report-card { display:flex; align-items:center; gap:14px; min-height:130px; padding:20px; margin-bottom:18px; border:1px solid #e6eee9; border-radius:12px; background:#fff; box-shadow:0 4px 18px rgba(6,78,59,.055); color:#263a33; }
        .report-card:hover,.report-card:focus { border-color:#9bd5bb; color:#064e3b; text-decoration:none; transform:translateY(-1px); }
        .report-icon { display:flex; flex:0 0 48px; align-items:center; justify-content:center; width:48px; height:48px; border-radius:12px; background:#ecfdf5; color:#07845f; font-size:20px; }
        .report-card-copy { display:flex; flex:1; flex-direction:column; gap:5px; }
        .report-card-copy strong { font-size:15px; }
        .report-card-copy small { color:#71827a; line-height:1.5; }
        .report-arrow { color:#789287; }
    </style>
@endsection
