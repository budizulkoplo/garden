@extends('layouts.app')
@section('title', 'Edit Pre-order')

@section('content')
    @include('preorders._pos-form')

    <div class="wrapper wrapper-content preorder-audit-wrapper">
        <section class="preorder-audit-card">
            <div class="preorder-audit-heading">
                <div><span class="pos-order-kicker">Riwayat perubahan</span><h3>Log perubahan</h3></div>
                <i class="fa fa-history"></i>
            </div>
            @forelse($order->audits as $audit)
                <article class="preorder-edit-audit">
                    <strong>{{ $audit->user?->name ?? 'Pengguna' }}</strong>
                    <small>{{ $audit->created_at->format('d/m/Y H:i:s') }}</small>
                    @foreach($audit->changes as $change)
                        <div><b>{{ $change['label'] }}:</b><br><span>{{ $change['from'] }} <i class="fa fa-long-arrow-right"></i> {{ $change['to'] }}</span></div>
                    @endforeach
                </article>
            @empty
                <p class="text-muted">Belum ada perubahan yang dicatat.</p>
            @endforelse
        </section>
    </div>
@endsection
