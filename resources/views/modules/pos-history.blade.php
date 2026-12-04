@extends('layouts.app')

@section('title', 'Riwayat Transaksi')

@section('content')
    <div class="wrapper wrapper-content animated fadeInRight">
        <div class="row"><div class="col-lg-12"><div class="ibox">
            <div class="ibox-title"><h5>Riwayat Transaksi</h5><a class="btn btn-primary btn-xs" href="{{ route('pos.index') }}"><i class="fa fa-plus"></i> Transaksi baru</a></div>
            <div class="ibox-content">
                <form method="GET" action="{{ route('pos.history') }}" class="row transaction-history-filter">
                    <div class="col-sm-4 form-group"><label for="historyDateFrom">Dari tanggal</label><input type="date" id="historyDateFrom" name="date_from" class="form-control" value="{{ $dateFrom }}"></div>
                    <div class="col-sm-4 form-group"><label for="historyDateTo">Sampai tanggal</label><input type="date" id="historyDateTo" name="date_to" class="form-control" value="{{ $dateTo }}"></div>
                    <div class="col-sm-4 form-group transaction-history-filter-actions"><button class="btn btn-primary" type="submit"><i class="fa fa-filter"></i> Filter</button><a class="btn btn-default" href="{{ route('pos.history') }}">Reset</a></div>
                </form>
                <div class="table-responsive">
                    <table class="table table-striped table-hover">
                        <thead><tr><th>Tanggal</th><th>No. transaksi</th><th>Customer</th><th>Kasir</th><th class="text-right">Total</th><th class="text-right">Aksi</th></tr></thead>
                        <tbody>
                        @forelse ($sales as $sale)
                            <tr>
                                <td>{{ $sale->sale_date->format('d/m/Y H:i') }}</td>
                                <td>{{ $sale->invoice_number }}</td>
                                <td>{{ $sale->customer?->name ?? 'Umum' }}</td>
                                <td>{{ $sale->cashier?->name ?? 'Kasir' }}</td>
                                <td class="text-right">Rp {{ number_format((float) $sale->total, 0, ',', '.') }}</td>
                                <td class="text-right"><a class="btn btn-xs btn-default" href="{{ route('pos.receipt', $sale) }}">Nota</a> <a class="btn btn-xs btn-success" href="{{ route('pos.receipt.pdf', $sale) }}">PDF</a> @if ($sale->preOrder)<a class="btn btn-xs btn-info" href="{{ route('preorders.index', ['month' => $sale->preOrder->pickup_at->month, 'year' => $sale->preOrder->pickup_at->year]) }}">Reservasi</a>@else<a class="btn btn-xs btn-primary" href="{{ route('pos.history.edit', $sale) }}">Ubah</a>@endif</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-muted">Tidak ada transaksi pada rentang tanggal ini.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
                {{ $sales->links() }}
            </div>
        </div></div></div>
    </div>
@endsection

@section('scripts')
    @parent
    <style>
        .transaction-history-filter { display:flex; align-items:flex-end; }
        .transaction-history-filter-actions { display:flex; gap:7px; }
        .ibox-title { display:flex; align-items:center; justify-content:space-between; }
        @media (max-width:600px) { .transaction-history-filter { display:block; } .transaction-history-filter-actions .btn { flex:1; } }
    </style>
@endsection
