@extends("layouts.master")

@section('page_css')
<style>
    .db-switch { display: inline-flex; padding: 3px; border-radius: 12px; background: #E3E8F1; }
    .db-switch a { display: inline-flex; align-items: center; min-height: 40px; padding: 0 14px; border-radius: 10px; color: var(--ff-ink) !important; font-size: .9rem; font-weight: 600; text-decoration: none; }
    .db-switch a[aria-current] { background: #fff; }
    .sd-card--navy .sd-muted { color: #C9D3EA; }
    .db-row { display: grid; grid-template-columns: minmax(0, 1fr); gap: 16px; }
    .sd-card__head { flex-wrap: wrap; gap: 8px 12px; }
    .sd-card__head .sd-btn, .db-key { white-space: nowrap; }
    .db-key { display: flex; gap: 16px; font-size: .85rem; color: var(--ff-muted); }
    .db-key i { display: inline-block; width: 12px; height: 12px; margin-right: 6px; border-radius: 3px; vertical-align: -1px; }
    .db-in { background: #2F6FB5; }
    .db-out { background: var(--ff-orange); }
    .db-chart { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); margin-top: 16px; text-align: center; }
    .db-chart__bars { display: flex; justify-content: center; align-items: flex-end; gap: 2px; height: 190px; border-bottom: 1px solid #AAB2C3; }
    .db-chart__bar { width: 34px; font-size: .8rem; font-weight: 600; }
    .db-chart__bar div { margin: 2px 3px 0; border-radius: 4px 4px 0 0; }
    .db-chart__label { margin: 8px 0; font-size: .85rem; color: var(--ff-muted); }
    .db-cat { margin-top: 20px; }
    .db-cat .sd-bar__track { height: 12px; border-radius: 4px; }
    .db-cat .sd-bar__track > div { border-radius: 0 4px 4px 0; }
    .db-note { margin: 20px 0 0; padding-top: 14px; border-top: 1px solid var(--ff-line); }
    .db-debt { width: 100%; font-size: .95rem; }
    .db-debt th, .db-debt td { padding: 11px 0; border-bottom: 1px solid var(--ff-line); font-weight: 400; vertical-align: middle; }
    .db-debt thead th { padding-top: 0; font-size: .85rem; color: var(--ff-muted); }
    .db-debt tfoot th, .db-debt tfoot td { padding-bottom: 0; border-bottom: 0; font-weight: 700; }
    .db-debt a { font-weight: 600; }
    .db-debt th:nth-child(2), .db-debt td:nth-child(2) { padding-left: 8px; }
    .db-debt td.db-num { font-weight: 700; }
    .db-num { text-align: right; font-variant-numeric: tabular-nums; }
    .sd-card__head + .sd-line { border-top: 0; }
    @media (min-width: 576px) and (max-width: 1199.98px) {
        .sd-kpis { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }
    @media (min-width: 992px) {
        .db-row { grid-template-columns: minmax(0, 1.2fr) minmax(0, 1fr); }
    }
</style>
@endsection

@section('body_class', 'ff-page-home')

@section('content-title')
    Dashboard
@endsection

@section('content-sub-title')
    <li class="breadcrumb-item"><a href="{{ route('home') }}"><i class="bi bi-house"></i></a></li>
    <li class="breadcrumb-item active">Dashboard</li>
@endsection

@section("content")
    @php
        $user = auth()->user();
        $houses = $status['houses'];
        $money = $status['year_money'];
        $isLoss = $money['net'] < 0;
        $signed = fn (float $amount, callable $format) => ($amount < 0 ? '−' : ($amount > 0 ? '+' : '')).$format(abs($amount));
        $millions = fn (float $amount) => number_format($amount / 1000000, 1);
        $chartTop = max(1, ...array_column($status['quarters'], 'rent'), ...array_column($status['quarters'], 'expenses'));
        $largestCategory = $status['categories']->first()['total'] ?? 0;
        $totalOwed = $overdueHouses->sum(fn ($house) => $house->amountOwed());
        $tenantsInDebt = $overdueHouses->pluck('tenant_id')->unique()->count();
        $shownDebts = $overdueHouses->take(6);
    @endphp

    <div class="col-12 sd">
        {{-- Header --}}
        <header class="sd-head">
            <div>
                <p class="sd-muted">{{ now('Africa/Dar_es_Salaam')->translatedFormat('l, j M Y') }}</p>
                <h1>{{ __('Dashboard') }}</h1>
            </div>
            <div class="sd-head__actions">
                <nav class="db-switch" aria-label="{{ __('Which expenses to count') }}">
                    <a href="{{ route('home', ['year' => $year]) }}" @if ($propertyOnly) aria-current="true" @endif>{{ __('Property only') }}</a>
                    <a href="{{ route('home', ['year' => $year, 'scope' => 'all']) }}" @if (! $propertyOnly) aria-current="true" @endif>{{ __('All expenses') }}</a>
                </nav>
                <form method="GET">
                    @unless ($propertyOnly)<input type="hidden" name="scope" value="all">@endunless
                    <label for="dashboard-year" class="visually-hidden">{{ __('Year') }}</label>
                    <select id="dashboard-year" name="year" class="form-select sd-year" onchange="this.form.submit()">
                        @foreach ($years as $y)
                            <option value="{{ $y }}" @selected($y === $year)>{{ $y }}</option>
                        @endforeach
                    </select>
                </form>
            </div>
        </header>

        {{-- Key figures --}}
        <div class="sd-kpis">
            <section class="sd-card sd-card--navy">
                <p class="sd-label">{{ $isLoss ? __('Net loss') : __('Net profit') }} · {{ $year }} (TZS)</p>
                <p class="sd-big">{{ $signed($money['net'], 'formatAmount') }}</p>
                <p class="sd-muted">{{ $propertyOnly ? __('Payments less property costs') : __('Payments less all expenses') }}</p>
            </section>
            <section class="sd-card">
                <p class="sd-label">{{ __('Payments received') }}</p>
                <p class="sd-big">{{ formatAmount($money['rent']) }}</p>
                <p class="sd-muted">{{ __('Rent paid in :year', ['year' => $year]) }}</p>
            </section>
            <section class="sd-card">
                <p class="sd-label">{{ __('Expenses') }}</p>
                <p class="sd-big">{{ formatAmount($money['expenses']) }}</p>
                <p class="sd-muted">{{ $propertyOnly ? __('Property costs, :year', ['year' => $year]) : __('All categories, :year', ['year' => $year]) }}</p>
            </section>
            <section class="sd-card">
                <p class="sd-label">{{ __('Owed by tenants today') }}</p>
                <p class="sd-big {{ $totalOwed > 0 ? 'ff-text-late' : '' }}">{{ formatAmount($totalOwed) }}</p>
                <p class="sd-muted">{{ $tenantsInDebt > 0 ? trans_choice(':count tenant behind on rent|:count tenants behind on rent', $tenantsInDebt) : __('Everyone is up to date') }}</p>
            </section>
        </div>

        <div class="db-row">
            {{-- Payments and expenses by quarter --}}
            <section class="sd-card">
                <div class="sd-card__head">
                    <h2>{{ __('Payments and expenses') }}</h2>
                    <div class="db-key"><span><i class="db-in"></i>{{ __('Payments') }}</span><span><i class="db-out"></i>{{ __('Expenses') }}</span></div>
                </div>
                <p class="sd-muted">{{ __('TZS millions, by quarter') }}</p>
                <div class="db-chart">
                    @foreach ($status['quarters'] as $quarter)
                        <div>
                            <div class="db-chart__bars">
                                @if ($quarter['net'] !== null)
                                    <div class="db-chart__bar" title="{{ __('Payments') }}: {{ formatAmount($quarter['rent']) }}">{{ $millions($quarter['rent']) }}<div class="db-in" style="height: {{ round($quarter['rent'] / $chartTop * 160) }}px"></div></div>
                                    <div class="db-chart__bar" title="{{ __('Expenses') }}: {{ formatAmount($quarter['expenses']) }}">{{ $millions($quarter['expenses']) }}<div class="db-out" style="height: {{ round($quarter['expenses'] / $chartTop * 160) }}px"></div></div>
                                @endif
                            </div>
                            <p class="db-chart__label">{{ $quarter['label'] }}</p>
                            @if ($quarter['net'] !== null)
                                <p class="sd-muted">{{ $quarter['net'] < 0 ? __('Loss') : __('Profit') }}</p>
                                <b class="{{ $quarter['net'] < 0 ? 'ff-text-late' : 'ff-text-ok' }}" title="{{ $signed($quarter['net'], 'formatAmount') }}">{{ $signed($quarter['net'], $millions) }}</b>
                            @endif
                        </div>
                    @endforeach
                </div>
            </section>

            {{-- Expenses by category --}}
            <section class="sd-card">
                <div class="sd-card__head">
                    <h2>{{ __('Expenses by category') }}</h2>
                    @can('View Expenses')<a href="{{ route('expense.index') }}">{{ __('See all') }}</a>@endcan
                </div>
                @forelse ($status['categories'] as $category)
                    <div class="db-cat">
                        <div class="sd-bar__top"><span class="fw-semibold">{{ $category['name'] }}</span><b>{{ formatAmount($category['total']) }}</b></div>
                        <div class="sd-bar__track"><div style="width: {{ $largestCategory > 0 ? round($category['total'] / $largestCategory * 100, 1) : 0 }}%"></div></div>
                        <p class="sd-muted mt-1">{{ __(':percent% of expenses', ['percent' => $category['percent']]) }}</p>
                    </div>
                @empty
                    <p class="ff-empty">{{ __('No expenses recorded in :year.', ['year' => $year]) }}</p>
                @endforelse
                @if ($status['left_out']->isNotEmpty())
                    <p class="sd-muted db-note">{{ __('Not counted') }}: {{ $status['left_out']->map(fn ($c) => $c['name'].' '.formatAmount($c['total']))->implode(', ') }}</p>
                @endif
            </section>
        </div>

        <div class="db-row">
            {{-- Tenants in debt --}}
            <section class="sd-card">
                <div class="sd-card__head">
                    <h2>{{ __('Tenants in debt') }}</h2>
                    @if ($overdueHouses->isNotEmpty())
                        @can('Send SMS')<a class="sd-btn" href="{{ route('sms.send', ['audience' => 'overdue', 'template' => 'rent_overdue']) }}"><i class="bi bi-chat-dots" aria-hidden="true"></i> {{ __('Send SMS reminder') }}</a>@endcan
                    @endif
                </div>
                @if ($overdueHouses->isEmpty())
                    <p class="ff-empty"><i class="bi bi-check-circle" aria-hidden="true"></i> {{ __('Everyone is up to date.') }}</p>
                @else
                    <table class="db-debt">
                        <thead>
                            <tr><th scope="col">{{ __('Tenant') }}</th><th scope="col">{{ __('Overdue') }}</th><th scope="col" class="db-num">{{ __('Owes (TZS)') }}</th></tr>
                        </thead>
                        <tbody>
                            @foreach ($shownDebts as $house)
                                @php $daysOverdue = abs((int) $house->daysUntilDue()); @endphp
                                <tr>
                                    <th scope="row">
                                        @can('View Houses')
                                            <a href="{{ route('houses.index', ['house' => $house->id]) }}">{{ $house->tenant->name ?? $house->name }}</a>
                                        @else
                                            <span class="fw-semibold">{{ $house->tenant->name ?? $house->name }}</span>
                                        @endcan
                                        <div class="sd-muted">{{ $house->name }}</div>
                                    </th>
                                    <td>
                                        <span class="fw-semibold {{ $daysOverdue > 90 ? 'ff-text-late' : '' }}">{{ trans_choice(':count day|:count days', $daysOverdue) }}</span>
                                        <div class="sd-muted">{{ trans_choice(':count month|:count months', $house->monthsOverdue()) }}</div>
                                    </td>
                                    <td class="db-num">{{ formatAmount($house->amountOwed()) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr><th scope="row">{{ __('Total') }}</th><td></td><td class="db-num">{{ formatAmount($totalOwed) }}</td></tr>
                        </tfoot>
                    </table>
                    @if ($overdueHouses->count() > $shownDebts->count())
                        <p class="sd-muted mt-2">{{ __('Showing the :shown largest debts of :all.', ['shown' => $shownDebts->count(), 'all' => $overdueHouses->count()]) }}</p>
                    @endif
                @endif
            </section>

            <div class="sd-col">
                {{-- Occupancy --}}
                <section class="sd-card">
                    <div class="sd-card__head">
                        <h2>{{ __(':occupied of :total occupied', ['occupied' => $houses['occupied'], 'total' => $houses['total']]) }}</h2>
                        @can('View Houses')<a href="{{ route('houses.index') }}">{{ __('Houses') }}</a>@endcan
                    </div>
                    @if ($houses['vacant']->isNotEmpty())
                        <p class="sd-muted">{{ __('Vacant') }}: {{ $houses['vacant']->map(fn ($h) => $h->name.' ('.formatAmount($h->monthly_rent).' '.__('a month').')')->implode(', ') }}</p>
                    @endif
                </section>

                {{-- Rent due next --}}
                <section class="sd-card">
                    <div class="sd-card__head">
                        <h2>{{ __('Rent due next') }}</h2>
                        @can('View Tenants')<a href="{{ route('tenants.index') }}">{{ __('Tenants') }}</a>@endcan
                    </div>
                    @forelse ($rentDueNext as $house)
                        <div class="sd-line">
                            <div><b class="fw-semibold">{{ $house->tenant->name ?? $house->name }}</b> <span>{{ $house->name }}</span></div>
                            <div class="text-nowrap">{{ $house->rent_paid_until->translatedFormat('j M Y') }}</div>
                        </div>
                    @empty
                        <p class="ff-empty">{{ __('Nothing coming up.') }}</p>
                    @endforelse
                </section>
            </div>
        </div>
    </div>
@endsection

@push("page_scripts")
    @include('partials.notification')
@endpush
