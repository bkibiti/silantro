@extends("layouts.master")

@section('content-title')
    {{ __('Payments Register') }}
@endsection

@section('content-sub-title')
    <li class="breadcrumb-item"><a href="{{ route('home') }}"><i class="bi bi-house"></i></a></li>
    <li class="breadcrumb-item active">{{ __('Payments Register') }}</li>
@endsection

@section('body_class', 'ff-page-register')

@php
    $initials = fn ($name) => collect(preg_split('/\s+/', trim($name)))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');

    $state = function (array $row) {
        return match (true) {
            $row['house']->tenant_id === null => 'vacant',
            $row['overdue'] => 'owe',
            default => 'clear',
        };
    };
    $pill = function (array $row) {
        return match (true) {
            $row['house']->tenant_id === null => ['vacant', __('Vacant')],
            $row['overdue'] => ['owe', __(':days days overdue', ['days' => abs($row['days'])])],
            $row['days'] === null => ['clear', __('No payment yet')],
            default => ['clear', __('Paid for :days more days', ['days' => $row['days']])],
        };
    };
@endphp

@section("content")
<div class="col-12 rg">
    {{-- Header --}}
    <header class="sd-head">
        <div>
            <p class="sd-label">{{ __('Payments') }}</p>
            <h1>{{ __('Register') }}</h1>
            <p class="sd-muted">{{ __(':count houses', ['count' => $rows->count()]) }}</p>
        </div>
    </header>

    {{-- Register --}}
    <section class="rg-card">
        <div class="rg-toolbar">
            <div class="rg-toolbar__left">
                <label class="rg-search">
                    <i class="bi bi-search" aria-hidden="true"></i>
                    <input type="search" id="rg-search" placeholder="{{ __('Search house or tenant') }}" aria-label="{{ __('Search houses') }}" value="{{ $search }}">
                </label>
                <div class="rg-chips" role="group" aria-label="{{ __('Show') }}">
                    <button type="button" class="rg-chip" data-filter="all">{{ __('All') }} <span>{{ $rows->count() }}</span></button>
                    <button type="button" class="rg-chip" data-filter="owe">{{ __('Overdue') }} <span>{{ $summary['overdue'] }}</span></button>
                    <button type="button" class="rg-chip" data-filter="vacant">{{ __('Vacant') }} <span>{{ $summary['vacant'] }}</span></button>
                </div>
            </div>
        </div>

        {{-- Desktop: table --}}
        <div class="table-responsive d-none d-lg-block">
            <table id="fixed-header" class="table rg-table mb-0" style="width:100%">
                <thead>
                    <tr>
                        <th>{{ __('House') }}</th>
                        <th>{{ __('Tenant') }}</th>
                        <th class="text-end">{{ __('Monthly rent') }}</th>
                        <th>{{ __('Paid until') }}</th>
                        <th class="text-end">{{ __('Status') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($rows as $row)
                        @php [$pillClass, $pillText] = $pill($row); @endphp
                        <tr data-state="{{ $state($row) }}">
                            <td data-search="{{ $row['house']->name }} {{ $row['house']->tenant->name ?? '' }}">{{ $row['house']->name }}</td>
                            <td>
                                @if ($row['house']->tenant)
                                    <a href="{{ route('tenants.show', $row['house']->tenant_id) }}" class="rg-member">
                                        <span class="rg-avatar" aria-hidden="true">{{ $initials($row['house']->tenant->name) }}</span>
                                        <span><strong>{{ $row['house']->tenant->name }}</strong><small>{{ $row['house']->tenant->phone }}</small></span>
                                    </a>
                                @else
                                    <span class="text-body-secondary">—</span>
                                @endif
                            </td>
                            <td class="text-end">{{ formatAmount($row['house']->effectiveMonthlyRent()) }}</td>
                            <td>
                                @if ($row['overdue'])
                                    <span class="text-danger fw-semibold">{{ formatAmount($row['house']->amountOwed()) }} owed</span>
                                @else
                                    {{ optional($row['house']->rent_paid_until)->format('j M Y') ?? '—' }}
                                @endif
                            </td>
                            <td class="text-end"><span class="rg-pill rg-pill--{{ $pillClass }}">{{ $pillText }}</span></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{-- Phone: one card per house --}}
        <div class="rg-list d-lg-none">
            @foreach ($rows as $row)
                @php [$pillClass, $pillText] = $pill($row); @endphp
                <div class="rg-mcard" data-state="{{ $state($row) }}" data-search="{{ mb_strtolower($row['house']->name.' '.($row['house']->tenant->name ?? '')) }}">
                    <div class="rg-mcard__top">
                        <span class="rg-avatar" aria-hidden="true">{{ $initials($row['house']->tenant->name ?? $row['house']->name) }}</span>
                        <span class="rg-mcard__name"><strong>{{ $row['house']->name }}</strong><small>{{ $row['house']->tenant->name ?? __('Vacant') }}</small></span>
                        <span class="rg-pill rg-pill--{{ $pillClass }}">{{ $pillText }}</span>
                    </div>
                </div>
            @endforeach
            <p class="rg-empty sd-muted" hidden>{{ __('No houses match.') }}</p>
        </div>
    </section>
</div>
@endsection

@push("page_scripts")
    @include('partials.notification')
    <script>
        document.title = document.title.concat(" | {{ __('Payments Register') }}");

        (function () {
            var filter = 'all';
            var chips = document.querySelectorAll('.rg-chip');
            var search = document.getElementById('rg-search');
            var table = null;

            if ($.fn.dataTable && ! $.fn.dataTable.isDataTable('#fixed-header')) {
                $.fn.dataTable.ext.search.push(function (settings, data, index) {
                    if (settings.nTable.id !== 'fixed-header' || filter === 'all') return true;
                    return settings.aoData[index].nTr.getAttribute('data-state') === filter;
                });
                table = $('#fixed-header').DataTable({
                    pageLength: 25,
                    lengthMenu: [10, 25, 50, 100],
                    order: [[0, 'asc']],
                    dom: 'rt<"rg-foot"lip>',
                    autoWidth: false,
                });
            }

            function apply() {
                chips.forEach(function (c) { c.classList.toggle('is-on', c.dataset.filter === filter); });
                var q = (search.value || '').trim().toLowerCase();
                if (table) table.search(q).draw();

                var shown = 0;
                document.querySelectorAll('.rg-mcard').forEach(function (card) {
                    var ok = (filter === 'all' || card.dataset.state === filter) && (! q || card.dataset.search.indexOf(q) !== -1);
                    card.hidden = ! ok;
                    if (ok) shown++;
                });
                document.querySelector('.rg-empty').hidden = shown > 0;
            }

            chips.forEach(function (c) { c.addEventListener('click', function () { filter = c.dataset.filter; apply(); }); });
            search.addEventListener('input', apply);
            apply();
        })();
    </script>
@endpush
