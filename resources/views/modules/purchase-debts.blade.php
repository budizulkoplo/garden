@extends('layouts.app')

@section('title', $pageTitle)

@section('content')
    <div class="wrapper wrapper-content animated fadeInRight">
        <div class="row"><div class="col-lg-12"><div class="ibox">
            <div class="ibox-title debt-heading">
                <div><h5>Hutang Supplier</h5><small class="text-muted">Daftar pembelian tempo yang belum lunas.</small></div>
                <a class="btn btn-default btn-sm" href="{{ route('purchases.index') }}"><i class="fa fa-arrow-left"></i> Belanja Stok</a>
            </div>
            <div class="ibox-content">
                <div class="debt-total-card"><small>Total sisa hutang</small><strong>Rp {{ number_format($debtTotal, 0, ',', '.') }}</strong></div>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead><tr><th>Tanggal</th><th>No. transaksi</th><th>Supplier</th><th>Jatuh tempo</th><th>Barang</th><th class="text-right">Total</th><th class="text-right">Sisa hutang</th><th>Aksi</th></tr></thead>
                        <tbody>
                        @forelse ($debts as $purchase)
                            @php($remaining = max(0, (float) $purchase->total - (float) $purchase->paid_amount))
                            <tr>
                                <td>{{ $purchase->purchase_date->format('d-m-Y') }}</td>
                                <td><strong>{{ $purchase->invoice_number }}</strong></td>
                                <td>{{ $purchase->supplier_name ?: '-' }}</td>
                                <td>
                                    @if ($purchase->due_date)
                                        <span class="{{ $purchase->due_date->isPast() && ! $purchase->due_date->isToday() ? 'text-danger' : '' }}">{{ $purchase->due_date->format('d-m-Y') }}</span>
                                    @else
                                        -
                                    @endif
                                </td>
                                <td>@foreach ($purchase->items as $item)<span class="debt-item">{{ $item->ingredient_name }} · {{ format_qty($item->qty) }} {{ $item->unit }}</span>@endforeach</td>
                                <td class="text-right">Rp {{ number_format($purchase->total, 0, ',', '.') }}</td>
                                <td class="text-right"><strong>Rp {{ number_format($remaining, 0, ',', '.') }}</strong></td>
                                <td><button class="btn btn-xs btn-primary" type="button" data-open-modal="settleDebt{{ $purchase->id }}"><i class="fa fa-money"></i> Pelunasan</button></td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="text-center text-muted">Tidak ada hutang supplier yang belum lunas.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div></div></div>
    </div>

    @foreach ($debts as $purchase)
        @php($remaining = max(0, (float) $purchase->total - (float) $purchase->paid_amount))
        <div id="settleDebt{{ $purchase->id }}" class="simple-modal-overlay" aria-hidden="true">
            <div class="simple-modal" role="dialog" aria-modal="true" aria-labelledby="settleDebtTitle{{ $purchase->id }}">
                <form method="POST" action="{{ route('purchases.debts.pay', $purchase) }}">
                    @csrf
                    <div class="simple-modal-head"><div><h4 id="settleDebtTitle{{ $purchase->id }}">Pelunasan Hutang</h4><p>{{ $purchase->supplier_name ?: 'Supplier tidak diisi' }} · {{ $purchase->invoice_number }}</p></div><button type="button" class="simple-modal-close" data-close-modal="settleDebt{{ $purchase->id }}" aria-label="Tutup">&times;</button></div>
                    <div class="simple-modal-body">
                        <div class="debt-settlement-summary"><span>Sisa hutang</span><strong>Rp {{ number_format($remaining, 0, ',', '.') }}</strong></div>
                        <div class="form-group"><label for="settleAmount{{ $purchase->id }}">Jumlah pembayaran *</label><input id="settleAmount{{ $purchase->id }}" type="number" name="amount" class="form-control" min="0.01" max="{{ number_format($remaining, 2, '.', '') }}" step="0.01" value="{{ number_format($remaining, 2, '.', '') }}" required></div>
                        <div class="form-group"><label for="settleNotes{{ $purchase->id }}">Catatan</label><textarea id="settleNotes{{ $purchase->id }}" name="notes" class="form-control" rows="2" maxlength="1000" placeholder="Catatan pembayaran (opsional)"></textarea></div>
                        @if ($purchase->payments->isNotEmpty())
                            <h5>Riwayat Pembayaran</h5>
                            @foreach ($purchase->payments as $payment)
                                <div class="debt-payment-row"><span>{{ $payment->paid_at->format('d-m-Y H:i') }} · {{ $payment->user?->name ?? 'Pengguna' }}</span><strong>Rp {{ number_format($payment->amount, 0, ',', '.') }}</strong></div>
                            @endforeach
                        @endif
                    </div>
                    <div class="simple-modal-footer"><button type="button" class="btn btn-default" data-close-modal="settleDebt{{ $purchase->id }}">Batal</button><button type="submit" class="btn btn-primary">Simpan pelunasan</button></div>
                </form>
            </div>
        </div>
    @endforeach
@endsection

@section('scripts')
    @parent
    <style>
        .debt-heading { display:flex; align-items:center; justify-content:space-between; gap:12px; }
        .debt-heading h5 { margin:0 0 4px; }
        .debt-total-card { display:inline-flex; flex-direction:column; gap:4px; padding:14px 18px; margin-bottom:16px; border-left:3px solid #d97706; border-radius:4px; background:#fffaf0; }
        .debt-total-card small { color:#718078; }
        .debt-total-card strong { color:#92400e; font-size:20px; }
        .debt-item { display:block; white-space:nowrap; }
        .debt-settlement-summary { display:flex; justify-content:space-between; padding:12px; margin-bottom:18px; border-radius:5px; background:#f7faf8; }
        .debt-payment-row { display:flex; justify-content:space-between; gap:10px; padding:8px 0; border-bottom:1px solid #edf0ef; }
        @media (max-width:600px) { .debt-heading { align-items:flex-start; flex-direction:column; } }
    </style>
@endsection
