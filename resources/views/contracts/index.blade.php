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
            {{-- Desktop: table --}}
            <div class="table-responsive d-none d-lg-block">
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

            {{-- Phone: one card per contract --}}
            <div class="rg-list d-lg-none">
                @forelse ($contracts as $contract)
                    <div class="rg-mcard">
                        <div class="rg-mcard__top">
                            <span class="rg-mcard__name">
                                <strong>{{ $contract->tenant->name ?? '—' }}</strong>
                                <small>{{ $contract->house->name ?? '—' }} &middot; {{ $contract->contractNumber() }}</small>
                            </span>
                            @if ($contract->isCurrent())
                                <span class="badge text-bg-success">Current</span>
                            @else
                                <span class="badge text-bg-secondary">Ended</span>
                            @endif
                        </div>
                        <div class="d-flex justify-content-between small">
                            <span class="text-body-secondary">Start &mdash; end</span>
                            <span>{{ $contract->start_date->format('j M Y') }} &mdash; {{ optional($contract->end_date)->format('j M Y') ?? '—' }}</span>
                        </div>
                        <div class="d-flex justify-content-between small">
                            <span class="text-body-secondary">Monthly rent</span>
                            <span class="fw-semibold">{{ formatAmount($contract->monthly_rent) }}</span>
                        </div>
                        <div>
                            <a href="{{ route('contracts.pdf', $contract) }}" class="btn btn-outline-secondary btn-sm" target="_blank">
                                <i class="bi bi-file-earmark-pdf"></i> PDF
                            </a>
                        </div>
                    </div>
                @empty
                    <p class="rg-empty text-muted mb-0">No contracts yet.</p>
                @endforelse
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
