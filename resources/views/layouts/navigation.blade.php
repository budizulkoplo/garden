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

        $isBootstrapAdmin = in_array(strtolower((string) $userLevel), ['admin', 'administrator', 'superadmin'], true);

        if (method_exists($currentUser, 'can') && Schema::hasTable('permissions')) {
            $hasAssignedRoles = method_exists($currentUser, 'roles') && $currentUser->roles()->exists();

            if (! $hasAssignedRoles && $isBootstrapAdmin) {
                return true;
            }

            return $currentUser->can($permission) || $currentUser->hasRole('admin');
        }

        return $isBootstrapAdmin;
    };

    $menuGroups = [
        [
            'heading' => 'Penjualan',
            'items' => [
                ['label' => 'Dashboard', 'route' => 'dashboard', 'icon' => 'fa-th-large'],
                ['label' => 'Kasir POS', 'route' => 'pos.index', 'icon' => 'fa-shopping-cart'],
                ['label' => 'Pre-order', 'route' => 'preorders.index', 'icon' => 'fa-calendar-check-o'],
            ],
        ],
        [
            'heading' => 'Laporan',
            'items' => [
                [
                    'label' => 'Laporan',
                    'route' => 'reports.index',
                    'icon' => 'fa-line-chart',
                    'children' => [
                        ['label' => 'Ringkasan', 'route' => 'reports.index'],
                        ['label' => 'Penjualan', 'route' => 'reports.sales'],
                        ['label' => 'Persediaan', 'route' => 'reports.inventory'],
                        ['label' => 'Pembelian', 'route' => 'reports.purchases'],
                    ],
                ],
            ],
        ],
        [
            'heading' => 'Data Unit',
            'items' => [
                ['label' => 'Produk & Stok', 'route' => 'products.index', 'icon' => 'fa-cubes'],
                ['label' => 'Customer', 'route' => 'customers.index', 'icon' => 'fa-users'],
            ],
        ],
        [
            'heading' => 'Persediaan',
            'items' => [
                ['label' => 'Bahan Baku', 'route' => 'ingredients.index', 'icon' => 'fa-leaf'],
                ['label' => 'Belanja Stok', 'route' => 'purchases.index', 'icon' => 'fa-cart-plus'],
                ['label' => 'Mutasi Stok', 'route' => 'inventory.movements', 'icon' => 'fa-exchange'],
                ['label' => 'Stok Opname', 'route' => 'stock-opnames.index', 'icon' => 'fa-check-square-o'],
            ],
        ],
        [
            'heading' => 'Administrasi',
            'items' => [
                ['label' => 'Unit & Pengguna', 'route' => 'company-units.index', 'icon' => 'fa-building', 'system_admin' => true],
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

    .nav-section-title {
        padding: 14px 20px 6px;
        font-size: 11px;
        font-weight: 700;
        letter-spacing: .8px;
        text-transform: uppercase;
        color: #a7b1c2;
    }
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
                            <li class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="{{ route('logout') }}">Logout</a></li>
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

                            return ! isset($item['permission']) || $canAccess($item['permission']);
                        });
                    @endphp

                    @if ($groupItems->isNotEmpty())
                        <li class="nav-section-title">{{ $group['heading'] }}</li>
                        @foreach ($groupItems as $item)
                            @php $visibleMenus++; @endphp
                            @php
                                $childItems = collect($item['children'] ?? [])->filter(fn ($child) => Route::has($child['route']));
                                $isChildActive = $childItems->contains(fn ($child) => request()->routeIs($child['route']));
                                $isActive = request()->routeIs($item['route']) || $isChildActive;
                            @endphp
                            <li class="{{ $isActive ? 'active' : '' }}">
                                <a href="{{ $childItems->isNotEmpty() ? '#' : route($item['route']) }}">
                                    <i class="fa {{ $item['icon'] }}"></i>
                                    <span class="nav-label">{{ $item['label'] }}</span>
                                    @if ($childItems->isNotEmpty())
                                        <span class="fa arrow"></span>
                                    @endif
                                </a>
                                @if ($childItems->isNotEmpty())
                                    <ul class="nav nav-second-level">
                                        @foreach ($childItems as $child)
                                            <li class="{{ request()->routeIs($child['route']) ? 'active' : '' }}">
                                                <a href="{{ route($child['route']) }}">{{ $child['label'] }}</a>
                                            </li>
                                        @endforeach
                                    </ul>
                                @endif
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
