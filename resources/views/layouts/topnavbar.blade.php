@php
    use App\Models\CompanyUnit;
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
@endphp

<div class="row border-bottom">
    <nav class="navbar navbar-static-top white-bg" role="navigation" style="margin-bottom: 0">
        <div class="navbar-header">
            <a class="navbar-minimalize minimalize-styl-2 btn btn-primary " href="#"><i class="fa fa-bars"></i> </a>
            <a class="garden-system-brand" href="{{ route('dashboard') }}">
                @if ($activeCompanyUnit?->logo_url)
                    <img src="{{ $activeCompanyUnit->logo_url }}" alt="{{ $activeCompanyUnit->name }} logo">
                @endif
                <span class="garden-system-brand-copy">
                    @if ($activeCompanyUnit)
                        <strong>{{ $activeCompanyUnit->name }}</strong>
                        <small>Garden System</small>
                    @else
                        <strong>Garden System</strong>
                    @endif
                </span>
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
                <a href="{{ route('logout') }}">
                    <i class="fa fa-sign-out"></i> Log out
                </a>
            </li>
        </ul>
    </nav>
</div>

<style>
    .garden-system-brand {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        height: 60px;
        padding: 5px 12px;
        color: #ecfdf5;
        font-size: 14px;
        font-weight: 700;
        line-height: 1.2;
        vertical-align: middle;
    }

    .garden-system-brand:hover,
    .garden-system-brand:focus {
        color: #d1fae5;
    }

    .garden-system-brand-copy {
        display: flex;
        flex-direction: column;
        gap: 2px;
        min-width: 0;
    }

    .garden-system-brand-copy strong {
        overflow: hidden;
        font-size: 16px;
        font-weight: 700;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .garden-system-brand-copy small {
        color: #b7d8ca;
        font-size: 10px;
        font-weight: 500;
        line-height: 1.1;
    }

    .garden-system-brand img {
        width: 42px;
        height: 42px;
        object-fit: contain;
    }

    @media (max-width: 480px) {
        .garden-system-brand {
            gap: 5px;
            padding: 5px 6px;
        }

        .garden-system-brand img {
            width: 36px;
            height: 36px;
        }

        .garden-system-brand-copy small {
            display: none;
        }

        .garden-system-brand-copy strong {
            max-width: 145px;
            font-size: 14px;
        }
    }
</style>
