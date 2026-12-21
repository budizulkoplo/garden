@extends('layouts.app')

@section('title', $pageTitle)

@section('content')
    <div class="wrapper wrapper-content animated fadeInRight">
        <div class="row">
            <div class="col-md-6 col-lg-5">
                <div class="ibox">
                    <div class="ibox-title"><h5>Ubah password</h5></div>
                    <div class="ibox-content">
                        @include('modules.partials.alerts')
                        <form method="POST" action="{{ route('password.update') }}">
                            @csrf
                            <div class="form-group">
                                <label for="currentPassword">Password saat ini</label>
                                <input id="currentPassword" name="current_password" type="password" class="form-control" autocomplete="current-password" required>
                            </div>
                            <div class="form-group">
                                <label for="newPassword">Password baru (minimal 5 karakter)</label>
                                <input id="newPassword" name="password" type="password" class="form-control" minlength="5" autocomplete="new-password" required>
                            </div>
                            <div class="form-group">
                                <label for="newPasswordConfirmation">Ulangi password baru</label>
                                <input id="newPasswordConfirmation" name="password_confirmation" type="password" class="form-control" minlength="5" autocomplete="new-password" required>
                            </div>
                            <button type="submit" class="btn btn-primary"><i class="fa fa-key"></i> Simpan password</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
