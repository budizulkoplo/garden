@extends('layouts.app')

@section('title', $pageTitle)

@section('content')
    <div class="wrapper wrapper-content animated fadeInRight">
        <div class="row">
            <div class="col-lg-4">
                <div class="ibox">
                    <div class="ibox-title"><h5>Catat Pengeluaran Operasional</h5></div>
                    <div class="ibox-content">
                        <p class="text-muted">Catat biaya operasional di luar pembelian stok.</p>
                        <form method="POST" action="{{ route('expenses.store') }}">
                            @csrf
                            <div class="form-group">
                                <label for="expenseDate">Tanggal *</label>
                                <input id="expenseDate" type="date" name="expense_date" class="form-control" value="{{ old('expense_date', today()->toDateString()) }}" required>
                                @error('expense_date')<small class="text-danger">{{ $message }}</small>@enderror
                            </div>
                            <div class="form-group">
                                <label for="expenseCategory">Kategori *</label>
                                <select id="expenseCategory" name="category" class="form-control" required>
                                    <option value="">Pilih kategori transaksi</option>
                                    @foreach ($transactionCategories as $category)
                                        <option value="{{ $category->name }}" @selected(old('category') === $category->name)>{{ $category->name }}</option>
                                    @endforeach
                                </select>
                                @if ($transactionCategories->isEmpty())
                                    <small class="text-muted">Belum ada kategori aktif. Tambahkan dari menu Data Master &gt; Kategori Transaksi.</small>
                                @endif
                                @error('category')<small class="text-danger">{{ $message }}</small>@enderror
                            </div>
                            <div class="form-group">
                                <label for="expenseDescription">Keperluan *</label>
                                <input id="expenseDescription" type="text" name="description" class="form-control" value="{{ old('description') }}" maxlength="255" required>
                                @error('description')<small class="text-danger">{{ $message }}</small>@enderror
                            </div>
                            <div class="form-group">
                                <label for="expenseAmount">Jumlah *</label>
                                <input id="expenseAmount" type="number" name="amount" class="form-control" value="{{ old('amount') }}" min="0.01" step="0.01" required>
                                @error('amount')<small class="text-danger">{{ $message }}</small>@enderror
                            </div>
                            <div class="form-group">
                                <label for="expensePaymentMethod">Metode pembayaran *</label>
                                <select id="expensePaymentMethod" name="payment_method" class="form-control" required>
                                    <option value="cash" @selected(old('payment_method', 'cash') === 'cash')>Tunai</option>
                                    <option value="transfer" @selected(old('payment_method') === 'transfer')>Transfer</option>
                                    <option value="card" @selected(old('payment_method') === 'card')>Kartu</option>
                                    <option value="qris" @selected(old('payment_method') === 'qris')>QRIS</option>
                                    <option value="ewallet" @selected(old('payment_method') === 'ewallet')>E-wallet</option>
                                </select>
                                @error('payment_method')<small class="text-danger">{{ $message }}</small>@enderror
                            </div>
                            <div class="form-group">
                                <label for="expenseNotes">Catatan</label>
                                <textarea id="expenseNotes" name="notes" class="form-control" rows="3" maxlength="1000">{{ old('notes') }}</textarea>
                                @error('notes')<small class="text-danger">{{ $message }}</small>@enderror
                            </div>
                            <button type="submit" class="btn btn-primary"><i class="fa fa-save"></i> Simpan Pengeluaran</button>
                        </form>
                    </div>
                </div>
            </div>
            <div class="col-lg-8">
                <div class="ibox">
                    <div class="ibox-title"><h5>Riwayat Pengeluaran</h5><small class="text-muted">Pengeluaran bulan ini: Rp {{ number_format($monthExpenseTotal, 0, ',', '.') }}</small></div>
                    <div class="ibox-content table-responsive">
                        <table class="table table-hover js-datatable">
                            <thead><tr><th>Tanggal</th><th>Kategori / Keperluan</th><th>Metode</th><th>Catatan</th><th class="text-right">Jumlah</th><th>Dicatat oleh</th></tr></thead>
                            <tbody>
                            @forelse ($expenses as $expense)
                                <tr>
                                    <td>{{ $expense->expense_date->format('d-m-Y') }}</td>
                                    <td><strong>{{ $expense->category }}</strong><br><span class="text-muted">{{ $expense->description }}</span></td>
                                    <td>{{ ['cash' => 'Tunai', 'transfer' => 'Transfer', 'card' => 'Kartu', 'qris' => 'QRIS', 'ewallet' => 'E-wallet'][$expense->payment_method] ?? $expense->payment_method }}</td>
                                    <td>{{ $expense->notes ?: '-' }}</td>
                                    <td class="text-right">Rp {{ number_format((float) $expense->amount, 0, ',', '.') }}</td>
                                    <td>{{ $expense->creator?->name ?? '-' }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="text-center text-muted">Belum ada transaksi pengeluaran operasional.</td></tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
