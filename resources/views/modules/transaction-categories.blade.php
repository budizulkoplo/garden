@extends('layouts.app')

@section('title', $pageTitle)

@section('content')
    <div class="wrapper wrapper-content animated fadeInRight">
        @include('modules.partials.alerts')
        <div class="row">
            <div class="col-lg-4">
                <div class="ibox">
                    <div class="ibox-title"><h5>Tambah Kategori Transaksi</h5></div>
                    <div class="ibox-content">
                        <p class="text-muted">Kategori ini digunakan pada form Pengeluaran.</p>
                        <form method="POST" action="{{ route('transaction-categories.store') }}">
                            @csrf
                            <div class="form-group">
                                <label for="transactionCategoryName">Nama kategori *</label>
                                <input id="transactionCategoryName" name="name" class="form-control" maxlength="100" value="{{ old('name') }}" placeholder="Contoh: Listrik" required>
                                @error('name')<small class="text-danger">{{ $message }}</small>@enderror
                            </div>
                            <button type="submit" class="btn btn-primary"><i class="fa fa-save"></i> Simpan kategori</button>
                        </form>
                    </div>
                </div>
            </div>
            <div class="col-lg-8">
                <div class="ibox">
                    <div class="ibox-title"><h5>Daftar Kategori Transaksi</h5></div>
                    <div class="ibox-content table-responsive">
                        <table class="table table-hover">
                            <thead><tr><th>Nama kategori</th><th>Status</th><th class="text-right">Aksi</th></tr></thead>
                            <tbody>
                            @forelse ($categories as $category)
                                <tr>
                                    <td>{{ $category->name }}</td>
                                    <td><span class="label label-{{ $category->is_active ? 'success' : 'default' }}">{{ $category->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                                    <td class="transaction-category-actions text-right">
                                        <button type="button" class="btn btn-xs btn-default" data-open-modal="editTransactionCategory{{ $category->id }}"><i class="fa fa-pencil"></i> Ubah</button>
                                        <form method="POST" action="{{ route('transaction-categories.destroy', $category) }}" class="js-confirm-delete">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-xs btn-danger"><i class="fa fa-trash"></i> Hapus</button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="text-center text-muted">Belum ada kategori transaksi. Tambahkan kategori terlebih dahulu.</td></tr>
                            @endforelse
                            </tbody>
                        </table>
                        @foreach ($categories as $category)
                            <div id="editTransactionCategory{{ $category->id }}" class="simple-modal-overlay" aria-hidden="true">
                                <div class="simple-modal" role="dialog" aria-modal="true" aria-labelledby="editTransactionCategoryTitle{{ $category->id }}">
                                    <form method="POST" action="{{ route('transaction-categories.update', $category) }}">
                                        @csrf
                                        <div class="simple-modal-head">
                                            <div><h4 id="editTransactionCategoryTitle{{ $category->id }}">Ubah Kategori Transaksi</h4><p>Atur nama dan status kategori.</p></div>
                                            <button type="button" class="simple-modal-close" data-close-modal="editTransactionCategory{{ $category->id }}" aria-label="Tutup">&times;</button>
                                        </div>
                                        <div class="simple-modal-body">
                                            <div class="form-group"><label for="editTransactionCategoryName{{ $category->id }}">Nama kategori *</label><input id="editTransactionCategoryName{{ $category->id }}" name="name" class="form-control" maxlength="100" value="{{ $category->name }}" required></div>
                                            <div class="form-group"><label for="editTransactionCategoryStatus{{ $category->id }}">Status *</label><select id="editTransactionCategoryStatus{{ $category->id }}" name="is_active" class="form-control"><option value="1" @selected($category->is_active)>Aktif</option><option value="0" @selected(! $category->is_active)>Nonaktif</option></select></div>
                                        </div>
                                        <div class="simple-modal-footer"><button type="button" class="btn btn-default" data-close-modal="editTransactionCategory{{ $category->id }}">Batal</button><button type="submit" class="btn btn-primary">Simpan perubahan</button></div>
                                    </form>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('styles')
    <style>
        .transaction-category-actions { white-space:nowrap; }
        .transaction-category-actions form { display:inline-block; margin:0; }
    </style>
@endsection
