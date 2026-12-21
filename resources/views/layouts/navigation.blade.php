@php
    use App\Models\CompanyUnit;
    use App\Models\User;
    use Illuminate\Support\Facades\Route;
    use Illuminate\Support\Facades\Schema;
    use Illuminate\Support\Facades\Session;

    $isLoggedIn = Session::has('name');
    $userName = Session::get('name', 'Guest');
    $userLevel = Session::get('level', 'User');
    $userFoto = Session::get('foto');
    $currentUser = $isLoggedIn ? User::query()->find(Session::get('user_id')) : null;
    $sidebarPreferenceKey = 'garden.sidebar.minimized.' . ($currentUser?->id ?? 'guest');
    $activeCompanyUnit = $isLoggedIn && Session::get('company_unit_id')
        ? CompanyUnit::query()->find(Session::get('company_unit_id'))
        : null;
    $appName = $activeCompanyUnit?->name ?? 'Garden System';
    $displayName = collect(explode(' ', trim($userName)))->filter()->values();
    $shortName = $displayName->count() > 1
        ? $displayName->first() . ' ' . $displayName->slice(1)->map(fn ($item) => strtoupper(substr($item, 0, 1)) . '.')->implode('')
        : $userName;
    $companyShort = collect(explode(' ', trim($appName)))->filter()->map(fn ($item) => strtoupper(substr($item, 0, 1)))->implode('');
    $companyShort = $companyShort ?: 'RC';
    $fotoPath = $userFoto ? public_path('uploads/foto/' . $userFoto) : null;
    $hasFoto = $fotoPath && file_exists($fotoPath);
    $canAccess = function (string $permission) use ($currentUser, $userLevel) {
        if (! $currentUser) {
            return false;
        }
        if ($currentUser->is_system_admin) {
            return true;
        }

        $isBootstrapAdmin = in_array(strtolower((string) $userLevel), ['admin', 'administrator', 'superadmin'], true);

        if (method_exists($currentUser, 'can') && Schema::hasTable('permissions')) {
            $hasAssignedRoles = method_exists($currentUser, 'roles') && $currentUser->roles()->exists();

            if (! $hasAssignedRoles && $isBootstrapAdmin) {
                return true;
            }

            return $currentUser->can($permission);
        }

        return $isBootstrapAdmin;
    };

    $menuGroups = [
        [
            'heading' => 'Kasir',
            'items' => [
                ['label' => 'Dashboard', 'route' => 'dashboard', 'icon' => 'fa-th-large'],
                ['label' => 'Penjualan', 'route' => 'pos.index', 'icon' => 'fa-shopping-cart'],
                ['label' => 'Riwayat Transaksi', 'route' => 'pos.history', 'icon' => 'fa-history'],
                ['label' => 'Pre-order', 'route' => 'preorders.index', 'icon' => 'fa-calendar-check-o'],
                ['label' => 'Belanja Stok', 'route' => 'purchases.index', 'icon' => 'fa-cart-plus'],
                ['label' => 'Hutang Supplier', 'route' => 'purchases.debts', 'icon' => 'fa-credit-card'],
                ['label' => 'Pengeluaran', 'route' => 'expenses.index', 'icon' => 'fa-money'],
            ],
        ],
        [
            'heading' => 'Data Master',
            'items' => [
                ['label' => 'Produk & Stok', 'route' => 'products.index', 'icon' => 'fa-cubes'],
                ['label' => 'Customer', 'route' => 'customers.index', 'icon' => 'fa-users'],
                ['label' => 'Kategori Transaksi', 'route' => 'transaction-categories.index', 'icon' => 'fa-tags'],
            ],
        ],
        [
            'heading' => 'Persediaan',
            'items' => [
                ['label' => 'Bahan Baku', 'route' => 'ingredients.index', 'icon' => 'fa-leaf'],
                ['label' => 'Mutasi Stok', 'route' => 'inventory.movements', 'icon' => 'fa-exchange'],
                ['label' => 'Stok Opname', 'route' => 'stock-opnames.index', 'icon' => 'fa-check-square-o'],
                ['label' => 'Aset', 'route' => 'assets.index', 'icon' => 'fa-briefcase'],
            ],
        ],
        [
            'heading' => 'HRIS',
            'items' => [
                ['label' => 'Pegawai', 'route' => 'hris.employees.index', 'icon' => 'fa-id-card-o'],
                ['label' => 'Jam Kerja', 'route' => 'hris.work-hours.index', 'icon' => 'fa-clock-o'],
                ['label' => 'Data Absensi', 'route' => 'hris.attendance.index', 'icon' => 'fa-check-square-o'],
                ['label' => 'Jadwal Kerja', 'route' => 'hris.schedules.index', 'icon' => 'fa-calendar'],
                ['label' => 'Pengajuan Izin', 'route' => 'hris.leave-requests.index', 'icon' => 'fa-calendar-check-o'],
                ['label' => 'Master Gaji', 'route' => 'hris.salary-masters.index', 'icon' => 'fa-money'],
                ['label' => 'Payroll', 'route' => 'hris.payroll.index', 'icon' => 'fa-briefcase'],
                ['label' => 'Bonus', 'route' => 'hris.bonuses.index', 'icon' => 'fa-gift'],
            ],
        ],
        [
            'heading' => 'Administrasi',
            'items' => [
                ['label' => 'Unit & Pengguna', 'route' => 'company-units.index', 'icon' => 'fa-building', 'system_admin' => true],
                ['label' => 'Master Role', 'route' => 'roles.index', 'icon' => 'fa-id-badge', 'system_admin' => true],
                ['label' => 'Role & Menu', 'route' => 'role-menus.index', 'icon' => 'fa-list-alt', 'system_admin' => true],
            ],
        ],
        [
            'heading' => 'Laporan',
            'items' => [
                ['label' => 'Ringkasan', 'route' => 'reports.index', 'icon' => 'fa-line-chart'],
                ['label' => 'Laporan Harian', 'route' => 'reports.daily', 'icon' => 'fa-calendar'],
                ['label' => 'Laporan Bulanan', 'route' => 'reports.monthly', 'icon' => 'fa-calendar'],
                ['label' => 'Penjualan', 'route' => 'reports.sales', 'icon' => 'fa-bar-chart'],
                ['label' => 'Transaksi & Kasir', 'route' => 'reports.transactions', 'icon' => 'fa-list-alt'],
                ['label' => 'Persediaan', 'route' => 'reports.inventory', 'icon' => 'fa-archive'],
                ['label' => 'Keuangan & Laba Rugi', 'route' => 'reports.financial', 'icon' => 'fa-money'],
                ['label' => 'Karyawan & Kasir', 'route' => 'reports.cashiers', 'icon' => 'fa-users'],
                ['label' => 'Pelanggan & Piutang', 'route' => 'reports.customers', 'icon' => 'fa-address-book'],
                ['label' => 'Pembelian', 'route' => 'reports.purchases', 'icon' => 'fa-file-text-o'],
            ],
        ],
    ];
@endphp

<style>
    .profile-img {
        width: 48px;
        height: 48px;
        object-fit: cover;
    }

    .nav-section-title { display:block; padding:14px 20px 6px; font-size:11px; font-weight:700; letter-spacing:.8px; text-transform:uppercase; color:#a7b1c2; }
    #side-menu > .nav-section-group { border:0; background:transparent; }
    #side-menu > .nav-section-group.active { border-left:0; background:transparent; }
    #side-menu > .nav-section-group > a.nav-section-heading { position:relative; display:block; padding:0; color:#a7b1c2; background:transparent; }
    #side-menu > .nav-section-group.active > a.nav-section-heading { color:#a7b1c2; }
    .navbar-default #side-menu > .nav-section-group.active > a.nav-section-heading { margin:0!important; padding:0!important; border-radius:0; background:transparent; }
    #side-menu > .nav-section-group > a.nav-section-heading:focus { outline:none; box-shadow:none; }
    #side-menu > .nav-section-group > a.nav-section-heading:hover,#side-menu > .nav-section-group > a.nav-section-heading:focus { color:#fff; background:transparent; }
    #side-menu > .nav-section-group > a.nav-section-heading .fa.arrow { position:absolute; top:17px; right:20px; margin:0; font-size:12px; }
    #side-menu > .nav-section-group > .nav-second-level { padding:0; background:transparent; }
    #side-menu > .nav-section-group > .nav-second-level > li > a { padding:12px 20px 12px 34px; }
    #side-menu > .nav-section-group > .nav-second-level > li > a .fa { width:18px; margin-right:5px; }
    #side-menu > .nav-section-group > .nav-second-level > li.active > a { margin:3px 0; padding-left:34px; border-radius:8px; }
</style>

<nav class="navbar-default navbar-static-side" role="navigation">
    <div class="sidebar-collapse">
        <ul class="nav metismenu" id="side-menu">
            @if ($isLoggedIn)
                <li class="nav-header">
                    <div class="dropdown profile-element">
                        <img alt="image" class="rounded-circle profile-img" src="{{ $hasFoto ? asset('uploads/foto/'.$userFoto) . '?t=' . time() : asset('user.png') }}">
                        <a data-toggle="dropdown" class="dropdown-toggle" href="#">
                            <span class="block m-t-xs font-bold">{{ $shortName }}</span>
                            <span class="text-muted text-xs block">{{ strtoupper($userLevel) }} <b class="caret"></b></span>
                        </a>
                        <ul class="dropdown-menu animated fadeInRight m-t-xs">
                            <li><a class="dropdown-item" href="{{ route('dashboard') }}">Dashboard</a></li>
                            <li><a class="dropdown-item" href="{{ route('password.edit') }}">Ubah password</a></li>
                            <li class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="{{ route('logout') }}" onclick="return confirm('Akhiri waktu shift sekarang? Rekap transaksi harian selama shift Anda akan dikirim melalui WhatsApp.')">Logout</a></li>
                        </ul>
                    </div>
                    <div class="logo-element">{{ $companyShort }}</div>
                </li>

                <li class="search-bar" style="padding: 10px 15px;">
                    <div class="input-group">
                        <input type="text" id="menuSearch" class="form-control" placeholder="Cari menu...">
                        <span class="input-group-btn">
                            <button class="btn btn-default" type="button">
                                <i class="fa fa-search"></i>
                            </button>
                        </span>
                    </div>
                    <small id="searchResultCount" class="text-muted" style="font-size: 0.7rem; display: block; margin-top: 5px;"></small>
                </li>

                @php $visibleMenus = 0; @endphp

                @foreach ($menuGroups as $group)
                    @php
                        $groupItems = collect($group['items'])->filter(function ($item) use ($canAccess, $currentUser) {
                            if (! Route::has($item['route'])) {
                                return false;
                            }

                            if (! empty($item['system_admin']) && ! $currentUser?->is_system_admin) {
                                return false;
                            }

                            $menu = collect(config('garden_menus'))->firstWhere('route', $item['route']);
                            $permission = $menu['permission'] ?? ($item['permission'] ?? null);
                            if (! $permission || $canAccess($permission)) return true;
                            foreach (($item['children'] ?? []) as $child) {
                                $childPermission = collect(config('garden_menus'))->firstWhere('route', $child['route'])['permission'] ?? null;
                                if ($childPermission && $canAccess($childPermission)) return true;
                            }
                            return false;
                        });
                    @endphp

                    @if ($groupItems->isNotEmpty())
                        @php $groupIsActive = $groupItems->contains(fn ($item) => request()->routeIs($item['route'])); @endphp
                        @php $visibleMenus += $groupItems->count(); @endphp
                        <li class="nav-section-group {{ $groupIsActive ? 'active' : '' }}" data-start-open="{{ $groupIsActive ? 'true' : 'false' }}">
                            <a href="#" class="nav-section-heading" aria-expanded="{{ $groupIsActive ? 'true' : 'false' }}">
                                <span class="nav-section-title">{{ $group['heading'] }}</span><span class="fa arrow"></span>
                            </a>
                            <ul class="nav nav-second-level {{ $groupIsActive ? 'in' : 'collapse' }}">
                                @foreach ($groupItems as $item)
                                    <li class="{{ request()->routeIs($item['route']) ? 'active' : '' }}">
                                        <a href="{{ route($item['route']) }}" title="{{ $item['label'] }}" aria-label="{{ $item['label'] }}">
                                            <i class="fa {{ $item['icon'] ?? 'fa-circle-o' }}"></i>
                                            <span class="nav-label">{{ $item['label'] }}</span>
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        </li>
                        @foreach ($groupItems as $item)
                            <li class="mini-sidebar-menu-item {{ request()->routeIs($item['route']) ? 'active' : '' }}">
                                <a href="{{ route($item['route']) }}" title="{{ $item['label'] }}" aria-label="{{ $item['label'] }}">
                                    <i class="fa {{ $item['icon'] ?? 'fa-circle-o' }}"></i>
                                    <span class="nav-label">{{ $item['label'] }}</span>
                                </a>
                            </li>
                        @endforeach
                    @endif
                @endforeach

                @if ($visibleMenus === 0)
                    <li class="text-center text-muted p-3">
                        <small>Tidak ada menu untuk role saat ini.</small>
                    </li>
                @endif
            @else
                <li class="text-center text-white p-4">
                    <p>Silakan login terlebih dahulu</p>
                </li>
            @endif
        </ul>
    </div>
</nav>

<script>
    (function () {
        const preferenceKey = @json($sidebarPreferenceKey);
        const desktopBreakpoint = 769;

        function readPreference() {
            try {
                return window.localStorage.getItem(preferenceKey);
            } catch (error) {
                console.error('Tidak dapat membaca preferensi sidebar.', error);
                return null;
            }
        }

        function savePreference(isMinimized) {
            try {
                window.localStorage.setItem(preferenceKey, isMinimized ? 'true' : 'false');
            } catch (error) {
                console.error('Tidak dapat menyimpan preferensi sidebar.', error);
            }
        }

        function applyPreference() {
            if (document.body.classList.contains('garden-counter-workspace')) {
                document.body.classList.remove('mini-navbar', 'garden-counter-sidebar-open');
                const toggleButton = document.querySelector('.navbar-minimalize');
                if (toggleButton) {
                    toggleButton.setAttribute('aria-expanded', 'false');
                }
                return;
            }

            if (window.innerWidth < desktopBreakpoint) {
                return;
            }

            const savedPreference = readPreference();
            if (savedPreference !== null) {
                document.body.classList.toggle('mini-navbar', savedPreference === 'true');
            }

            const toggleButton = document.querySelector('.navbar-minimalize');
            if (toggleButton) {
                toggleButton.setAttribute(
                    'aria-expanded',
                    document.body.classList.contains('mini-navbar') ? 'false' : 'true'
                );
            }
        }

        let isDesktop = window.innerWidth >= desktopBreakpoint;
        applyPreference();
        document.addEventListener('DOMContentLoaded', applyPreference, { once: true });

        document.addEventListener('click', function (event) {
            const target = event.target instanceof Element
                ? event.target.closest('.navbar-minimalize')
                : null;
            if (!target) {
                return;
            }

            if (document.body.classList.contains('garden-counter-workspace')) {
                event.preventDefault();
                event.stopImmediatePropagation();
                const isOpen = document.body.classList.toggle('garden-counter-sidebar-open');
                document.body.classList.remove('mini-navbar');
                target.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
                return;
            }

            if (window.innerWidth < desktopBreakpoint) {
                return;
            }

            savePreference(! document.body.classList.contains('mini-navbar'));
        }, true);

        window.addEventListener('resize', function () {
            const nextIsDesktop = window.innerWidth >= desktopBreakpoint;
            if (nextIsDesktop && ! isDesktop) {
                applyPreference();
            }
            isDesktop = nextIsDesktop;
        });
    }());
</script>
