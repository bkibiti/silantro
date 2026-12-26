@extends("layouts.master")

@section('content-title')
    Houses
@endsection

@section('content-sub-title')
    <li class="breadcrumb-item"><a href="{{ route('home') }}"><i class="bi bi-house"></i></a></li>
    <li class="breadcrumb-item active">Houses</li>
@endsection

@section("content")
<div class="col-sm-12">
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Houses</h3>
            <div class="card-tools">
                @can('Manage Houses')
                    <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#house-modal"
                        data-action="{{ route('houses.store') }}" data-method="POST" data-title="New house">
                        <i class="bi bi-plus-lg"></i> Add house
                    </button>
                @endcan
            </div>
        </div>
        <div class="card-body p-0">
            @php
                $initials = fn ($name) => collect(preg_split('/\s+/', trim($name ?? '')))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');
            @endphp
            {{-- Desktop: table --}}
            <div class="table-responsive d-none d-lg-block">
                <table id="fixed-header" class="display table nowrap table-striped table-hover" style="width:100%">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th class="text-end">Monthly rent</th>
                            <th>Tenant</th>
                            <th>Contract #</th>
                            <th>Contract start</th>
                            <th>Rent paid until</th>
                            <th>Status</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($houses as $house)
                            <tr>
                                <td>{{ $house->name }}</td>
                                <td class="text-end">{{ formatAmount($house->effectiveMonthlyRent()) }}</td>
                                <td>
                                    @if ($house->tenant)
                                        <a href="{{ route('tenants.show', $house->tenant) }}">{{ $house->tenant->name }}</a>
                                    @else
                                        <span class="text-body-secondary">—</span>
                                    @endif
                                </td>
                                <td>
                                    @if ($house->currentContract)
                                        <a href="{{ route('contracts.pdf', $house->currentContract) }}" target="_blank">{{ $house->currentContract->contractNumber() }}</a>
                                    @else
                                        <span class="text-body-secondary">—</span>
                                    @endif
                                </td>
                                <td>{{ optional($house->currentContract?->start_date)->format('j M Y') ?? '—' }}</td>
                                <td>
                                    @if ($house->tenant_id && $house->monthsOverdue() > 0)
                                        <span class="text-danger fw-semibold">{{ formatAmount($house->amountOwed()) }} owed</span>
                                        <div class="small text-body-secondary">{{ $house->monthsOverdue() }} month(s) since {{ $house->rent_paid_until->format('j M Y') }}</div>
                                    @else
                                        {{ optional($house->rent_paid_until)->format('j M Y') ?? '—' }}
                                    @endif
                                </td>
                                <td>
                                    @if (! $house->tenant_id)
                                        <span class="badge text-bg-secondary">Vacant</span>
                                    @elseif ($house->monthsOverdue() > 0)
                                        <span class="badge text-bg-danger">Overdue</span>
                                    @else
                                        <span class="badge text-bg-success">Occupied</span>
                                    @endif
                                </td>
                                <td class="text-end" style="white-space: nowrap">
                                    @can('Manage Houses')
                                        <button type="button" class="btn btn-info btn-sm" data-bs-toggle="modal" data-bs-target="#house-modal"
                                            data-action="{{ route('houses.update', $house) }}" data-method="PUT" data-title="Edit house"
                                            data-name="{{ $house->name }}" data-monthly-rent="{{ $house->monthly_rent }}" data-notes="{{ $house->notes }}">
                                            Edit
                                        </button>
                                        @if ($house->tenant_id)
                                            <button type="button" class="btn btn-outline-info btn-sm" data-bs-toggle="modal" data-bs-target="#renew-contract-modal"
                                                data-action="{{ route('houses.renew-contract', $house) }}"
                                                data-monthly-rent="{{ $house->effectiveMonthlyRent() }}">
                                                Renew / change rent
                                            </button>
                                            <form method="POST" action="{{ route('houses.vacate') }}" class="d-inline"
                                                onsubmit="return confirm('Mark {{ addslashes($house->name) }} vacant? Its rent clock will be cleared.');">
                                                @csrf
                                                <input type="hidden" name="id" value="{{ $house->id }}">
                                                <button type="submit" class="btn btn-outline-warning btn-sm">Vacate</button>
                                            </form>
                                        @else
                                            <button type="button" class="btn btn-outline-success btn-sm" data-bs-toggle="modal" data-bs-target="#assign-tenant-modal"
                                                data-action="{{ route('houses.assign-tenant', $house) }}" data-monthly-rent="{{ $house->monthly_rent }}">
                                                Assign tenant
                                            </button>
                                        @endif
                                        <form method="POST" action="{{ route('houses.destroy') }}" class="d-inline"
                                            onsubmit="return confirm('Delete house {{ addslashes($house->name) }}?');">
                                            @csrf
                                            @method('DELETE')
                                            <input type="hidden" name="id" value="{{ $house->id }}">
                                            <button type="submit" class="btn btn-outline-danger btn-sm"><i class="bi bi-trash"></i></button>
                                        </form>
                                    @endcan
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="text-muted p-3">No houses yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Phone: one card per house --}}
            <div class="rg-list d-lg-none">
                @forelse ($houses as $house)
                    <div class="rg-mcard">
                        <div class="rg-mcard__top">
                            <span class="rg-avatar" aria-hidden="true">{{ $initials($house->tenant->name ?? $house->name) }}</span>
                            <span class="rg-mcard__name">
                                <strong>{{ $house->name }}</strong>
                                <small>{{ $house->tenant->name ?? 'Vacant' }}</small>
                            </span>
                            @if (! $house->tenant_id)
                                <span class="badge text-bg-secondary">Vacant</span>
                            @elseif ($house->monthsOverdue() > 0)
                                <span class="badge text-bg-danger">Overdue</span>
                            @else
                                <span class="badge text-bg-success">Occupied</span>
                            @endif
                        </div>
                        <div class="d-flex justify-content-between small">
                            <span class="text-body-secondary">Monthly rent</span>
                            <span class="fw-semibold">{{ formatAmount($house->effectiveMonthlyRent()) }}</span>
                        </div>
                        @if ($house->currentContract)
                            <div class="d-flex justify-content-between small">
                                <span class="text-body-secondary">Contract</span>
                                <a href="{{ route('contracts.pdf', $house->currentContract) }}" target="_blank">{{ $house->currentContract->contractNumber() }}</a>
                            </div>
                        @endif
                        <div class="d-flex justify-content-between small">
                            <span class="text-body-secondary">Rent paid until</span>
                            @if ($house->tenant_id && $house->monthsOverdue() > 0)
                                <span class="text-danger fw-semibold">{{ formatAmount($house->amountOwed()) }} owed</span>
                            @else
                                <span>{{ optional($house->rent_paid_until)->format('j M Y') ?? '—' }}</span>
                            @endif
                        </div>
                        @can('Manage Houses')
                            <div class="d-flex flex-wrap gap-2">
                                <button type="button" class="btn btn-info btn-sm" data-bs-toggle="modal" data-bs-target="#house-modal"
                                    data-action="{{ route('houses.update', $house) }}" data-method="PUT" data-title="Edit house"
                                    data-name="{{ $house->name }}" data-monthly-rent="{{ $house->monthly_rent }}" data-notes="{{ $house->notes }}">
                                    Edit
                                </button>
                                @if ($house->tenant_id)
                                    <button type="button" class="btn btn-outline-info btn-sm" data-bs-toggle="modal" data-bs-target="#renew-contract-modal"
                                        data-action="{{ route('houses.renew-contract', $house) }}"
                                        data-monthly-rent="{{ $house->effectiveMonthlyRent() }}">
                                        Renew / change rent
                                    </button>
                                    <form method="POST" action="{{ route('houses.vacate') }}" class="d-inline"
                                        onsubmit="return confirm('Mark {{ addslashes($house->name) }} vacant? Its rent clock will be cleared.');">
                                        @csrf
                                        <input type="hidden" name="id" value="{{ $house->id }}">
                                        <button type="submit" class="btn btn-outline-warning btn-sm">Vacate</button>
                                    </form>
                                @else
                                    <button type="button" class="btn btn-outline-success btn-sm" data-bs-toggle="modal" data-bs-target="#assign-tenant-modal"
                                        data-action="{{ route('houses.assign-tenant', $house) }}" data-monthly-rent="{{ $house->monthly_rent }}">
                                        Assign tenant
                                    </button>
                                @endif
                                <form method="POST" action="{{ route('houses.destroy') }}" class="d-inline"
                                    onsubmit="return confirm('Delete house {{ addslashes($house->name) }}?');">
                                    @csrf
                                    @method('DELETE')
                                    <input type="hidden" name="id" value="{{ $house->id }}">
                                    <button type="submit" class="btn btn-outline-danger btn-sm"><i class="bi bi-trash"></i></button>
                                </form>
                            </div>
                        @endcan
                    </div>
                @empty
                    <p class="rg-empty text-muted mb-0">No houses yet.</p>
                @endforelse
            </div>
        </div>
    </div>
</div>

@can('Manage Houses')
    {{-- Add / edit house --}}
    <div class="modal fade" id="house-modal" tabindex="-1">
        <div class="modal-dialog modal-fullscreen-sm-down">
            <form method="POST" class="modal-content">
                @csrf
                <input type="hidden" name="_method" class="house-method" value="POST">
                <div class="modal-header">
                    <h5 class="modal-title house-modal-title">New house</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label">Name <span class="text-danger">*</span></label>
                            <input type="text" name="name" class="form-control house-name" maxlength="150" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Monthly rent (TZS) <span class="text-danger">*</span></label>
                            <input type="number" name="monthly_rent" class="form-control house-monthly-rent" min="0.01" step="0.01" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Notes</label>
                            <textarea name="notes" class="form-control house-notes" rows="2" maxlength="1000"></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary">Save</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Assign tenant --}}
    <div class="modal fade" id="assign-tenant-modal" tabindex="-1">
        <div class="modal-dialog modal-fullscreen-sm-down">
            <form method="POST" class="modal-content">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title">Move tenant in</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label">Tenant <span class="text-danger">*</span></label>
                            <select name="tenant_id" class="form-select" required>
                                <option value="">Select tenant</option>
                                @foreach ($tenants as $t)
                                    <option value="{{ $t->id }}">{{ $t->name }} ({{ $t->phone }})</option>
                                @endforeach
                            </select>
                            <div class="form-text text-body-secondary">A tenant already renting elsewhere can still move into this house too.</div>
                            @if ($tenants->isEmpty())
                                <div class="form-text text-body-secondary">No tenants yet. Add a tenant first.</div>
                            @endif
                        </div>
                        <div class="col-12">
                            <label class="form-label">Contract start date <span class="text-danger">*</span></label>
                            <input type="date" name="start_date" class="form-control" max="{{ now()->toDateString() }}" value="{{ now()->toDateString() }}" required>
                            <div class="form-text">Rent is counted and paid-until is calculated from this date.</div>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Monthly rent (TZS) <span class="text-danger">*</span></label>
                            <input type="number" name="monthly_rent" class="form-control assign-tenant-monthly-rent" min="0.01" step="0.01" required>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary">Move in</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Renew contract / change rent --}}
    <div class="modal fade" id="renew-contract-modal" tabindex="-1">
        <div class="modal-dialog modal-fullscreen-sm-down">
            <form method="POST" class="modal-content">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title">Renew contract</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label">New contract start date <span class="text-danger">*</span></label>
                            <input type="date" name="start_date" class="form-control" max="{{ now()->toDateString() }}" value="{{ now()->toDateString() }}" required>
                            <div class="form-text">The current contract ends on this date and rent starts counting fresh from here.</div>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Monthly rent (TZS) <span class="text-danger">*</span></label>
                            <input type="number" name="monthly_rent" class="form-control renew-contract-monthly-rent" min="0.01" step="0.01" required>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary">Save new contract</button>
                </div>
            </form>
        </div>
    </div>
@endcan
@endsection

@push("page_scripts")
    @include('partials.notification')
    <script>
        document.title = document.title.concat(" | Houses");

        $(function () {
            $('#house-modal').on('show.bs.modal', function (event) {
                var b = $(event.relatedTarget);
                var $form = $(this).find('form');
                $form.attr('action', b.data('action'));
                $form.find('.house-method').val(b.data('method'));
                $(this).find('.house-modal-title').text(b.data('title'));
                $form.find('.house-name').val(b.data('name') || '');
                $form.find('.house-monthly-rent').val(b.data('monthlyRent') || '');
                $form.find('.house-notes').val(b.data('notes') || '');
            });

            $('#assign-tenant-modal').on('show.bs.modal', function (event) {
                var b = $(event.relatedTarget);
                $(this).find('form').attr('action', b.data('action'));
                $(this).find('.assign-tenant-monthly-rent').val(b.data('monthlyRent') || '');
            });

            $('#renew-contract-modal').on('show.bs.modal', function (event) {
                var b = $(event.relatedTarget);
                $(this).find('form').attr('action', b.data('action'));
                $(this).find('.renew-contract-monthly-rent').val(b.data('monthlyRent') || '');
            });
        });
    </script>
@endpush
