@extends("layouts.master")

@section('content-title')
    Tenants
@endsection

@section('content-sub-title')
    <li class="breadcrumb-item"><a href="{{ route('home') }}"><i class="bi bi-house"></i></a></li>
    <li class="breadcrumb-item active">Tenants</li>
@endsection

@section("content")
<div class="col-sm-12">
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Tenants</h3>
            <div class="card-tools">
                @can('Manage Tenants')
                    <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#create-tenant">
                        <i class="bi bi-plus-lg"></i> Add Tenant
                    </button>
                @endcan
            </div>
        </div>

        <div class="card-body">
            <div class="btn-group mb-3" role="group">
                <a href="{{ route('tenants.index', ['status' => 'active']) }}" class="btn btn-sm {{ $status === 'active' ? 'btn-success' : 'btn-outline-success' }}">Active ({{ $counts['active'] }})</a>
                <a href="{{ route('tenants.index', ['status' => 'vacated']) }}" class="btn btn-sm {{ $status === 'vacated' ? 'btn-secondary' : 'btn-outline-secondary' }}">Vacated ({{ $counts['vacated'] }})</a>
                <a href="{{ route('tenants.index', ['status' => 'overdue']) }}" class="btn btn-sm {{ $status === 'overdue' ? 'btn-danger' : 'btn-outline-danger' }}">Overdue ({{ $counts['overdue'] }})</a>
                <a href="{{ route('tenants.index', ['status' => 'all']) }}" class="btn btn-sm {{ $status === 'all' ? 'btn-dark' : 'btn-outline-dark' }}">All ({{ $counts['all'] }})</a>
            </div>

            <div class="table-responsive">
                <table id="fixed-header" class="display table nowrap table-striped table-hover" style="width:100%">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Mobile</th>
                            <th>House</th>
                            <th>Rent paid until</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($tenants as $t)
                            <tr>
                                <td>{{ $t->name }}</td>
                                <td>
                                    {{ $t->phone }}
                                    @if ($t->phone2)
                                        <small class="d-block text-body-secondary">{{ $t->phone2 }}</small>
                                    @endif
                                    @if ($t->sms_to && $t->sms_to !== 'main')
                                        <small class="d-block text-body-secondary"><i class="bi bi-chat-dots"></i> SMS: {{ $t->sms_to === 'both' ? 'both numbers' : 'second number' }}</small>
                                    @endif
                                </td>
                                <td>
                                    @forelse ($t->houses as $house)
                                        <div>{{ $house->name }}</div>
                                    @empty
                                        &mdash;
                                    @endforelse
                                </td>
                                <td>
                                    @forelse ($t->houses as $house)
                                        <div>
                                            @if ($house->monthsOverdue() > 0)
                                                <span class="text-danger fw-semibold">{{ formatAmount($house->amountOwed()) }} owed</span>
                                            @else
                                                {{ optional($house->rent_paid_until)->format('j M Y') ?? '—' }}
                                            @endif
                                        </div>
                                    @empty
                                        &mdash;
                                    @endforelse
                                </td>
                                <td style="white-space: nowrap">
                                    <a href="{{ route('tenants.show', $t) }}" class="btn btn-info btn-sm">View</a>
                                    @can('Manage Tenants')
                                        <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#edit-tenant-{{ $t->id }}">
                                            <i class="bi bi-pencil"></i> Edit
                                        </button>
                                    @endcan
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-muted p-3">No tenants match this filter.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

@can('Manage Tenants')
    <div class="modal fade" id="create-tenant" tabindex="-1">
        <div class="modal-dialog modal-lg modal-fullscreen-sm-down">
            <form method="POST" action="{{ route('tenants.store') }}" class="modal-content">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title">New Tenant</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    @include('tenants._form', ['tenant' => null])
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary">Save</button>
                </div>
            </form>
        </div>
    </div>

    @foreach ($tenants as $t)
        <div class="modal fade" id="edit-tenant-{{ $t->id }}" tabindex="-1">
            <div class="modal-dialog modal-lg modal-fullscreen-sm-down">
                <form method="POST" action="{{ route('tenants.update', $t) }}" class="modal-content">
                    @csrf
                    @method('PUT')
                    <div class="modal-header">
                        <h5 class="modal-title">Edit Tenant</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        @include('tenants._form', ['tenant' => $t, 'modalId' => 'edit-tenant-' . $t->id])
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-primary">Update</button>
                    </div>
                </form>
            </div>
        </div>
    @endforeach
@endcan
@endsection

@push("page_scripts")
    @include('partials.notification')
    <script>
        document.title = document.title.concat(" | Tenants");

        @if ($errors->any() && old('_modal'))
            // Reopen the form that failed validation so the entered values are not lost
            $(function () {
                const failed = document.getElementById(@json(old('_modal')));
                if (failed) {
                    bootstrap.Modal.getOrCreateInstance(failed).show();
                }
            });
        @endif
    </script>
@endpush
