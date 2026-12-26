@extends("layouts.master")

@section('content-title')
    {{ $tenant->name }}
@endsection

@section('content-sub-title')
    <li class="breadcrumb-item"><a href="{{ route('home') }}"><i class="bi bi-house"></i></a></li>
    <li class="breadcrumb-item"><a href="{{ route('tenants.index') }}">Tenants</a></li>
    <li class="breadcrumb-item active">{{ $tenant->name }}</li>
@endsection

@section("content")
{{-- Tenant switcher + actions --}}
<div class="col-12 d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div class="d-flex flex-wrap align-items-center gap-2">
        <a href="{{ $previousTenant ? route('tenants.show', $previousTenant) : '#' }}"
            class="btn btn-outline-secondary btn-sm {{ $previousTenant ? '' : 'disabled' }}"
            title="{{ $previousTenant ? 'Previous: '.$previousTenant->name : 'First tenant' }}" aria-label="Previous tenant">
            <i class="bi bi-chevron-left"></i> Previous
        </a>
        <div style="min-width: 260px">
            <select id="tenant-switcher" class="form-select form-select-sm" aria-label="Switch tenant">
                @foreach ($allTenants as $t)
                    <option value="{{ route('tenants.show', $t) }}" @selected($t->id === $tenant->id)>
                        {{ $t->name }}{{ $t->phone ? ' · '.$t->phone : '' }}
                    </option>
                @endforeach
            </select>
        </div>
        <a href="{{ $nextTenant ? route('tenants.show', $nextTenant) : '#' }}"
            class="btn btn-outline-secondary btn-sm {{ $nextTenant ? '' : 'disabled' }}"
            title="{{ $nextTenant ? 'Next: '.$nextTenant->name : 'Last tenant' }}" aria-label="Next tenant">
            Next <i class="bi bi-chevron-right"></i>
        </a>
        @if ($tenantPosition)
            <span class="small text-body-secondary">{{ $tenantPosition }} of {{ $allTenants->count() }}</span>
        @endif
    </div>
    <div class="d-flex flex-wrap justify-content-end gap-2">
        @can('Record Payments')
            @if ($tenant->houses->isNotEmpty())
                <button type="button" class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#record-payment"
                    @if ($tenant->houses->count() === 1) data-house-id="{{ $tenant->houses->first()->id }}" @endif>
                    <i class="bi bi-cash-coin"></i> Record payment
                </button>
            @endif
        @endcan
    </div>
</div>

{{-- House / rent status --}}
<div class="col-12 mb-3">
    <div class="card">
        <div class="card-body">
            @forelse ($tenant->houses as $house)
                @php $days = $house->daysUntilDue(); @endphp
                <div class="row g-3 align-items-center{{ $loop->last ? '' : ' mb-3 pb-3 border-bottom' }}">
                    <div class="col-md-3">
                        <div class="small fw-semibold text-uppercase text-body-secondary">House</div>
                        <div class="fs-5 fw-bold">{{ $house->name }}</div>
                    </div>
                    <div class="col-md-3">
                        <div class="small fw-semibold text-uppercase text-body-secondary">Monthly rent</div>
                        <div class="fs-5 fw-bold">TZS {{ formatAmount($house->effectiveMonthlyRent()) }}</div>
                        <div class="small text-body-secondary">Since {{ optional($house->currentContract?->start_date)->format('j M Y') ?? '—' }}</div>
                        @if ($house->currentContract)
                            <div class="small">
                                <a href="{{ route('contracts.pdf', $house->currentContract) }}" target="_blank">
                                    {{ $house->currentContract->contractNumber() }} <i class="bi bi-file-earmark-pdf"></i>
                                </a>
                            </div>
                        @endif
                    </div>
                    <div class="col-md-3">
                        @if ($house->monthsOverdue() > 0)
                            <div class="small fw-semibold text-uppercase text-body-secondary">Owed</div>
                            <div class="fs-5 fw-bold text-danger">TZS {{ formatAmount($house->amountOwed()) }}</div>
                            <div class="small text-body-secondary">{{ $house->monthsOverdue() }} month(s) since {{ $house->rent_paid_until->format('j M Y') }}</div>
                        @else
                            <div class="small fw-semibold text-uppercase text-body-secondary">Rent paid until</div>
                            <div class="fs-5 fw-bold">{{ optional($house->rent_paid_until)->format('j M Y') ?? '—' }}</div>
                        @endif
                    </div>
                    <div class="col-md-3">
                        @if ($days === null)
                            <span class="badge text-bg-secondary">No payment yet</span>
                        @elseif ($days < 0)
                            <span class="badge text-bg-danger">{{ abs($days) }} days overdue</span>
                        @else
                            <span class="badge text-bg-success">{{ $days }} days left</span>
                        @endif
                    </div>
                </div>
            @empty
                <p class="text-body-secondary mb-0">This tenant is not currently assigned to a house.</p>
            @endforelse
        </div>
    </div>
</div>

{{-- Payment history --}}
<div class="col-lg-12">
    <div class="card mb-3">
        <div class="card-header">
            <h3 class="card-title">Payment history</h3>
        </div>
        <div class="card-body p-0">
            @php
                $initials = fn ($name) => collect(preg_split('/\s+/', trim($name ?? '')))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');
            @endphp
            {{-- Desktop: table --}}
            <div class="table-responsive d-none d-lg-block">
                <table class="table table-sm table-hover mb-0">
                    <thead>
                        <tr>
                            <th>Paid on</th>
                            <th class="text-end">Amount</th>
                            <th class="text-end">Months</th>
                            <th>House</th>
                            <th>Reference</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($payments as $payment)
                            <tr>
                                <td>{{ $payment->paid_on->format('j M Y') }}</td>
                                <td class="text-end">{{ formatAmount($payment->amount) }}</td>
                                <td class="text-end">{{ $payment->months_covered }}</td>
                                <td>{{ $payment->house?->name ?? '—' }}</td>
                                <td>{{ $payment->reference ?: '—' }}</td>
                                <td class="text-end" style="white-space: nowrap">
                                    @can('Manage Payments')
                                        <button type="button" class="btn btn-info btn-sm" data-bs-toggle="modal" data-bs-target="#edit-payment"
                                            data-action="{{ route('payments.update', $payment) }}"
                                            data-house-id="{{ $payment->house_id }}"
                                            data-amount="{{ $payment->amount }}" data-months-covered="{{ $payment->months_covered }}"
                                            data-paid-on="{{ $payment->paid_on->toDateString() }}"
                                            data-reference="{{ $payment->reference }}" data-notes="{{ $payment->notes }}">Edit</button>
                                        <form method="POST" action="{{ route('payments.destroy', $payment) }}" class="d-inline"
                                            onsubmit="return confirm('Delete this payment of TZS {{ formatAmount($payment->amount) }}? The house\'s rent-paid-until date will be recalculated.');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-outline-danger btn-sm"><i class="bi bi-trash"></i></button>
                                        </form>
                                    @endcan
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="text-muted p-3">No payments recorded yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Phone: one card per payment --}}
            <div class="rg-list d-lg-none">
                @forelse ($payments as $payment)
                    <div class="rg-mcard">
                        <div class="rg-mcard__top">
                            <span class="rg-avatar" aria-hidden="true">{{ $initials($tenant->name) }}</span>
                            <span class="rg-mcard__name">
                                <strong>{{ $payment->house?->name ?? '—' }}</strong>
                                <small>{{ $payment->paid_on->format('j M Y') }}{{ $payment->reference ? ' · '.$payment->reference : '' }}</small>
                            </span>
                            <span class="fw-semibold">{{ formatAmount($payment->amount) }}</span>
                        </div>
                        @can('Manage Payments')
                            <div class="d-flex gap-2">
                                <button type="button" class="btn btn-info btn-sm" data-bs-toggle="modal" data-bs-target="#edit-payment"
                                    data-action="{{ route('payments.update', $payment) }}"
                                    data-house-id="{{ $payment->house_id }}"
                                    data-amount="{{ $payment->amount }}" data-months-covered="{{ $payment->months_covered }}"
                                    data-paid-on="{{ $payment->paid_on->toDateString() }}"
                                    data-reference="{{ $payment->reference }}" data-notes="{{ $payment->notes }}">Edit</button>
                                <form method="POST" action="{{ route('payments.destroy', $payment) }}"
                                    onsubmit="return confirm('Delete this payment of TZS {{ formatAmount($payment->amount) }}? The house\'s rent-paid-until date will be recalculated.');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-outline-danger btn-sm"><i class="bi bi-trash"></i></button>
                                </form>
                            </div>
                        @endcan
                    </div>
                @empty
                    <p class="rg-empty text-muted mb-0">No payments recorded yet.</p>
                @endforelse
            </div>
        </div>
    </div>
</div>

{{-- ===================== Modals ===================== --}}

@if ($tenant->houses->isNotEmpty())
    @can('Record Payments')
        @include('payments._form', ['mode' => 'create', 'houses' => $tenant->houses])
    @endcan
@endif
@can('Manage Payments')
    @include('payments._form', ['mode' => 'edit', 'houses' => $tenant->houses])
@endcan
@endsection

@push("page_scripts")
    @include('partials.notification')
    <script>
        document.title = document.title.concat(" | " + @json($tenant->name));

        // Tenant switcher: type a name or phone, pick, and go straight to that tenant.
        $(function () {
            const $switcher = $('#tenant-switcher');
            $switcher.select2({ width: '100%', placeholder: 'Switch tenant…' });
            $switcher.on('change', function () {
                if (this.value && this.value !== window.location.href) {
                    window.location.href = this.value;
                }
            });
        });

        @if ($errors->any() && old('_modal'))
            // Reopen the form that failed validation
            const failed = document.getElementById(@json(old('_modal')));
            if (failed) {
                bootstrap.Modal.getOrCreateInstance(failed).show();
            }
        @endif
    </script>
@endpush
