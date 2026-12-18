@php
    use App\Models\CompanyUnit;
    use App\Models\PosPreOrder;
    use Illuminate\Support\Facades\Session;

    $activeCompanyUnit = Session::get('company_unit_id')
        ? CompanyUnit::query()->find(Session::get('company_unit_id'))
        : null;
    $topbarUser = Session::get('user_id')
        ? \App\Models\User::query()->find(Session::get('user_id'))
        : null;
    $availableUnits = $topbarUser?->is_system_admin
        ? CompanyUnit::query()->where('is_active', true)->orderBy('name')->get()
        : collect();
    $pickupAlertQuery = PosPreOrder::query()
        ->whereNotIn('status', ['completed', 'cancelled'])
        ->where('pickup_at', '<=', now()->addDays(3)->endOfDay());
    $pickupAlertCount = (clone $pickupAlertQuery)->count();
    $pickupAlerts = $pickupAlertQuery
        ->orderBy('pickup_at')
        ->limit(8)
        ->get();
    $notificationSeenAt = Session::get('preorder_notifications_seen_at', today()->toDateTimeString());
    $orderChangesQuery = PosPreOrder::query()->where('updated_at', '>', $notificationSeenAt);
    $orderChangeCount = (clone $orderChangesQuery)->count();
    $orderChanges = $orderChangesQuery->latest('updated_at')->limit(8)->get();
    $notificationCount = $pickupAlertCount + $orderChangeCount;
@endphp

<div class="row border-bottom">
    <nav class="navbar navbar-static-top white-bg" role="navigation" style="margin-bottom: 0">
        <div class="navbar-header">
            <a class="navbar-minimalize minimalize-styl-2 btn btn-primary " href="#" aria-label="Buka atau tutup menu" aria-controls="side-menu" aria-expanded="false"><i class="fa fa-bars"></i></a>
            <a class="garden-system-brand" href="{{ route('dashboard') }}">
                @if ($activeCompanyUnit?->logo_url)
                    <img src="{{ $activeCompanyUnit->logo_url }}" alt="{{ $activeCompanyUnit->name }} logo">
                @else
                    <img src="{{ asset('logo-garden.png') }}" alt="Garden System">
                @endif
            </a>
        </div>
        <ul class="nav navbar-top-links navbar-right">
            @if ($topbarUser?->is_system_admin && $availableUnits->isNotEmpty())
                <li>
                    <form method="POST" action="{{ route('company-units.switch') }}" class="unit-switch-form">
                        @csrf
                        <label class="sr-only" for="activeCompanyUnit">Unit aktif</label>
                        <select id="activeCompanyUnit" name="company_unit_id" class="form-control" onchange="this.form.submit()">
                            <option value="" disabled @selected(! $activeCompanyUnit)>Pilih unit</option>
                            @foreach ($availableUnits as $unit)
                                <option value="{{ $unit->id }}" @selected($activeCompanyUnit?->id === $unit->id)>{{ $unit->name }}</option>
                            @endforeach
                        </select>
                    </form>
                </li>
            @elseif ($activeCompanyUnit)
                <li><span class="active-unit-label">{{ $activeCompanyUnit->name }}</span></li>
            @endif
            <li>
                <button class="btn btn-primary btn-sm garden-pwa-install" type="button" data-admin-pwa-install aria-label="Install aplikasi Garden System">
                    <i class="fa fa-download" aria-hidden="true"></i> <span>Install App</span>
                </button>
            </li>
            <li class="dropdown pickup-alert-dropdown">
                <a href="#" class="dropdown-toggle pickup-alert-trigger" data-toggle="dropdown" aria-label="Notifikasi pesanan" aria-expanded="false" data-read-order-notifications data-read-url="{{ route('preorders.notifications.read') }}" data-csrf-token="{{ csrf_token() }}">
                    <i class="fa fa-bell" aria-hidden="true"></i>
                    <span class="pickup-alert-label">Notifikasi</span>
                    @if ($notificationCount > 0)
                        <span class="pickup-alert-count">{{ $notificationCount > 8 ? '8+' : $notificationCount }}</span>
                    @endif
                </a>
                <ul class="dropdown-menu dropdown-menu-right pickup-alert-menu">
                    <li class="pickup-alert-menu-title">Pengambilan mendekat</li>
                    @forelse ($pickupAlerts as $pickupOrder)
                        @php
                            $pickupDay = $pickupOrder->pickup_at->copy()->startOfDay();
                            $isOverdue = $pickupDay->lt(today());
                            $daysUntilPickup = $isOverdue ? null : (int) today()->diffInDays($pickupDay);
                            $isUrgent = $isOverdue || $daysUntilPickup <= 1;
                        @endphp
                        <li>
                            <a class="pickup-alert-item {{ $isUrgent ? 'is-urgent' : 'is-warning' }}" href="{{ route('preorders.index', ['month' => $pickupOrder->pickup_at->month, 'year' => $pickupOrder->pickup_at->year]) }}">
                                <span class="pickup-alert-icon"><i class="fa fa-calendar"></i></span>
                                <span class="pickup-alert-copy">
                                    <strong>{{ $pickupOrder->order_type === 'custom' ? $pickupOrder->title : $pickupOrder->customer_name }}</strong>
                                    <small>{{ $pickupOrder->order_number }} · {{ $pickupOrder->pickup_at->format('d/m H:i') }}</small>
                                </span>
                                <span class="pickup-alert-badge">
                                    @if ($isOverdue)
                                        Terlambat
                                    @elseif ($daysUntilPickup === 0)
                                        Hari ini
                                    @else
                                        H-{{ $daysUntilPickup }}
                                    @endif
                                </span>
                            </a>
                        </li>
                    @empty
                        <li class="pickup-alert-empty"><i class="fa fa-check-circle"></i> Tidak ada pengambilan dalam 3 hari.</li>
                    @endforelse
                    <li class="pickup-alert-menu-title">Perubahan pre-order</li>
                    @forelse ($orderChanges as $changedOrder)
                        <li>
                            <a class="pickup-alert-item is-warning" href="{{ route('preorders.index', ['month' => $changedOrder->pickup_at->month, 'year' => $changedOrder->pickup_at->year]) }}">
                                <span class="pickup-alert-icon"><i class="fa fa-refresh"></i></span>
                                <span class="pickup-alert-copy">
                                    <strong>{{ $changedOrder->order_type === 'custom' ? $changedOrder->title : $changedOrder->customer_name }}</strong>
                                    <small>{{ $changedOrder->order_number }} Â· {{ ucfirst($changedOrder->status) }} · {{ $changedOrder->updated_at->format('d/m H:i') }}</small>
                                </span>
                                <span class="pickup-alert-badge">Update</span>
                            </a>
                        </li>
                    @empty
                        <li class="pickup-alert-empty">Tidak ada perubahan pre-order baru.</li>
                    @endforelse
                    <li class="pickup-alert-footer"><a href="{{ route('preorders.index') }}">Lihat kalender pre-order <i class="fa fa-arrow-right"></i></a></li>
                </ul>
            </li>
            <li>
                <a href="{{ route('logout') }}" onclick="return confirm('Akhiri waktu shift sekarang? Rekap transaksi harian selama shift Anda akan dikirim melalui WhatsApp.')">
                    <i class="fa fa-sign-out"></i> Log out
                </a>
            </li>
        </ul>
    </nav>
</div>
<div class="garden-pwa-install-help" data-admin-pwa-install-help role="status" hidden></div>

<script>
    document.addEventListener('click', function (event) {
        const trigger = event.target instanceof Element ? event.target.closest('[data-read-order-notifications]') : null;
        if (!trigger) return;

        fetch(trigger.dataset.readUrl, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'X-CSRF-TOKEN': trigger.dataset.csrfToken,
                'Accept': 'application/json',
            },
        }).then(() => trigger.querySelector('.pickup-alert-count')?.remove()).catch(() => {});
    });
</script>

<style>
    .garden-pwa-install {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        height: 34px;
        margin: 0 10px;
    }

    .garden-pwa-install[hidden],
    .garden-pwa-install-help[hidden] {
        display: none !important;
    }

    .garden-pwa-install-help {
        padding: 10px 15px;
        border-bottom: 1px solid #dce9e2;
        background: #f0fdf4;
        color: #315b4a;
        font-size: 13px;
    }

    .garden-system-brand {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        height: 60px;
        padding: 5px 12px;
        color: #164e3b;
        font-size: 14px;
        font-weight: 700;
        line-height: 1.2;
        vertical-align: middle;
    }

    .garden-system-brand:hover,
    .garden-system-brand:focus {
        color: #087f5b;
    }

    .garden-system-brand img {
        width: 56px;
        height: 50px;
        object-fit: contain;
        filter: drop-shadow(0 2px 4px rgba(16, 74, 57, .18));
    }

    .pickup-alert-trigger { display:flex !important; align-items:center; gap:7px; }
    .pickup-alert-count { display:inline-flex; min-width:19px; height:19px; align-items:center; justify-content:center; padding:0 5px; border-radius:99px; background:#dc2626; color:#fff; font-size:11px; font-weight:700; }
    .pickup-alert-menu { width:min(380px,calc(100vw - 24px)); max-height:calc(100vh - 90px); overflow-y:auto; padding:0; border:1px solid #e2ebe6; border-radius:10px; box-shadow:0 12px 30px rgba(0,0,0,.16); }
    .pickup-alert-menu-title { padding:13px 15px; border-bottom:1px solid #e8f0ec; color:#263a33; font-weight:700; }
    .pickup-alert-menu > li > .pickup-alert-item { display:flex; align-items:center; gap:10px; padding:11px 13px; border-bottom:1px solid #f0f4f2; color:#34443d; white-space:normal; }
    .pickup-alert-menu > li > .pickup-alert-item:hover { background:#f8fbf9; }
    .pickup-alert-item.is-warning .pickup-alert-icon,.pickup-alert-item.is-warning .pickup-alert-badge { color:#a16207; background:#fef3c7; }
    .pickup-alert-item.is-urgent .pickup-alert-icon,.pickup-alert-item.is-urgent .pickup-alert-badge { color:#b91c1c; background:#fee2e2; }
    .pickup-alert-icon { display:grid; flex:0 0 34px; width:34px; height:34px; place-items:center; border-radius:9px; }
    .pickup-alert-copy { display:flex; min-width:0; flex:1; flex-direction:column; gap:3px; }
    .pickup-alert-copy strong,.pickup-alert-copy small { overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
    .pickup-alert-copy small { color:#71827a; font-size:11px; }
    .pickup-alert-badge { flex:0 0 auto; padding:5px 7px; border-radius:99px; font-size:10px; font-weight:700; }
    .pickup-alert-empty { padding:18px 14px; color:#71827a; text-align:center; }
    .pickup-alert-empty i { margin-right:5px; color:#059669; }
    .pickup-alert-footer { padding:10px 14px; border-top:1px solid #e8f0ec; text-align:center; }
    .pickup-alert-footer a { color:#087f5b; font-weight:600; }

    @media (max-width: 480px) {
        .garden-system-brand {
            gap: 5px;
            padding: 5px 6px;
        }

        .garden-system-brand img {
            width: 36px;
            height: 36px;
        }

        .pickup-alert-label { display:none; }
        .pickup-alert-menu { right:0; left:auto; }
    }
</style>
