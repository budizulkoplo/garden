@extends('layouts.app')

@section('title', $pageTitle)

@section('content')
    <div class="wrapper wrapper-content animated fadeInRight">
        @include('modules.partials.alerts')
        <div class="row"><div class="col-lg-12">
            <div class="ibox">
                <div class="ibox-title asset-list-heading">
                    <div><h5>Transaksi Aset</h5><small class="text-muted">Riwayat pembelian aset dan data penyusutan unit aktif.</small></div>
                    <a class="btn btn-primary btn-sm" href="{{ route('assets.create') }}"><i class="fa fa-plus"></i> Transaksi Aset Baru</a>
                </div>
                <div class="ibox-content table-responsive">
                    <table class="table table-hover js-datatable">
                        <thead><tr><th>No Nota</th><th>Nama Transaksi</th><th>Tanggal</th><th>Metode</th><th class="text-right">Total</th><th>Aset</th><th>Status</th><th>Dibuat oleh</th></tr></thead>
                        <tbody>
                        @forelse ($transactions as $transaction)
                            <tr>
                                <td><strong>{{ $transaction->nota_no }}</strong></td>
                                <td>{{ $transaction->namatransaksi }}<small class="asset-list-subtext">{{ $transaction->vendor_name ?: 'Vendor tidak diisi' }}</small></td>
                                <td>{{ $transaction->tanggal->format('d-m-Y') }}</td>
                                <td><span class="label {{ $transaction->paymen_method === 'tempo' ? 'label-warning' : 'label-success' }}">{{ $transaction->paymen_method === 'tempo' ? 'Tempo' : 'Cash' }}</span></td>
                                <td class="text-right">Rp {{ number_format((float) $transaction->total, 0, ',', '.') }}</td>
                                <td>{{ $transaction->assets_count }}</td>
                                <td><span class="label {{ $transaction->status === 'paid' ? 'label-success' : 'label-warning' }}">{{ $transaction->status === 'paid' ? 'Paid' : 'Open' }}</span></td>
                                <td>{{ $transaction->creator?->name ?? '-' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="text-center text-muted">Belum ada transaksi aset.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div></div>
    </div>
@endsection

@section('styles')
    <style>
        .asset-list-heading { display:flex; align-items:center; justify-content:space-between; gap:12px; }
        .asset-list-heading > div { display:flex; flex-direction:column; align-items:flex-start; gap:4px; }
        .asset-list-heading h5 { display:block; float:none; margin:0; }
        .asset-list-subtext { display:block; margin-top:4px; color:#71827a; }
        @media (max-width:600px) { .asset-list-heading { align-items:flex-start; flex-direction:column; } }
    </style>
@endsection
