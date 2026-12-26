@extends("layouts.master")

@section('content-title')
    Contracts
@endsection

@section('content-sub-title')
    <li class="breadcrumb-item"><a href="{{ route('home') }}"><i class="bi bi-house"></i></a></li>
    <li class="breadcrumb-item active">Contracts</li>
@endsection

@section("content")
<div class="col-sm-12">
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h3 class="card-title mb-0">Contracts</h3>
            <div class="btn-group">
                <a href="{{ route('contracts.index', ['status' => 'current']) }}"
                   class="btn btn-sm {{ $status === 'current' ? 'btn-primary' : 'btn-outline-secondary' }}">Current</a>
                <a href="{{ route('contracts.index', ['status' => 'ended']) }}"
                   class="btn btn-sm {{ $status === 'ended' ? 'btn-primary' : 'btn-outline-secondary' }}">Ended</a>
                <a href="{{ route('contracts.index', ['status' => 'all']) }}"
                   class="btn btn-sm {{ $status === 'all' ? 'btn-primary' : 'btn-outline-secondary' }}">All</a>
            </div>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table id="fixed-header" class="display table nowrap table-striped table-hover" style="width:100%">
                    <thead>
                        <tr>
                            <th>Contract #</th>
                            <th>Tenant</th>
                            <th>House</th>
                            <th>Start date</th>
                            <th>End date</th>
                            <th class="text-end">Monthly rent</th>
                            <th>Status</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($contracts as $contract)
                            <tr>
                                <td>{{ $contract->contractNumber() }}</td>
                                <td>
                                    @if ($contract->tenant)
                                        <a href="{{ route('tenants.show', $contract->tenant) }}">{{ $contract->tenant->name }}</a>
                                    @else
                                        <span class="text-body-secondary">—</span>
                                    @endif
                                </td>
                                <td>{{ $contract->house->name ?? '—' }}</td>
                                <td>{{ $contract->start_date->format('j M Y') }}</td>
                                <td>{{ optional($contract->end_date)->format('j M Y') ?? '—' }}</td>
                                <td class="text-end">{{ formatAmount($contract->monthly_rent) }}</td>
                                <td>
                                    @if ($contract->isCurrent())
                                        <span class="badge text-bg-success">Current</span>
                                    @else
                                        <span class="badge text-bg-secondary">Ended</span>
                                    @endif
                                </td>
                                <td class="text-end" style="white-space: nowrap">
                                    <a href="{{ route('contracts.pdf', $contract) }}" class="btn btn-outline-secondary btn-sm" target="_blank">
                                        <i class="bi bi-file-earmark-pdf"></i> PDF
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="text-muted p-3">No contracts yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

@push("page_scripts")
    @include('partials.notification')
    <script>
        document.title = document.title.concat(" | Contracts");
    </script>
@endpush
