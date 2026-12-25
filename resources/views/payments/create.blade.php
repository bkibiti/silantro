@extends("layouts.master")

@section('content-title')
    {{ __('Record payment') }}
@endsection

@section('content-sub-title')
    <li class="breadcrumb-item"><a href="{{ route('home') }}"><i class="bi bi-house"></i></a></li>
    <li class="breadcrumb-item"><a href="{{ route('payments.index') }}">{{ __('Payments') }}</a></li>
    <li class="breadcrumb-item active">{{ __('Record payment') }}</li>
@endsection

@php
    $oldHouseId = (int) old('house_id');
    $oldHouse = $oldHouseId ? $houses->firstWhere('id', $oldHouseId) : null;
    $lastDate = $lastPayment ? \Carbon\CarbonImmutable::parse($lastPayment['paid_on']) : null;
@endphp

@section("content")
<div class="col-12">
    <div class="row pos {{ $lastPayment ? 'pos-just-saved' : '' }}" id="payment_pos">

        @if ($lastPayment)
            {{-- Desktop: success bar above an empty form --}}
            <div class="col-12 mb-3 pos-success-bar-col">
                <div class="pos-success-bar" role="status">
                    <i class="bi bi-check-circle-fill" aria-hidden="true"></i>
                    <span>
                        <strong>{{ __('Payment saved.') }}</strong>
                        {{ $lastPayment['tenant'] }} · {{ $lastPayment['house'] }} · TZS {{ formatAmount($lastPayment['amount']) }}
                    </span>
                </div>
            </div>

            {{-- Phone: "Payment saved" panel shown instead of the form --}}
            <div class="col-12 mb-4 pos-saved-panel" role="status">
                <div class="text-center mb-3">
                    <span class="pos-saved-check"><i class="bi bi-check-lg" aria-hidden="true"></i></span>
                    <h4 class="pos-saved-title mt-3 mb-1">{{ __('Payment saved') }}</h4>
                </div>

                <div class="card mb-3">
                    <div class="card-body">
                        <dl class="pos-saved-details mb-0">
                            <div><dt>{{ __('Tenant') }}</dt><dd>{{ $lastPayment['tenant'] }}</dd></div>
                            <div><dt>{{ __('House') }}</dt><dd>{{ $lastPayment['house'] }}</dd></div>
                            <div><dt>{{ __('Months covered') }}</dt><dd>{{ $lastPayment['months_covered'] }}</dd></div>
                            <div><dt>{{ __('Date') }}</dt><dd>{{ $lastDate->translatedFormat('j M Y') }}</dd></div>
                            @if ($lastPayment['reference'])
                                <div><dt>{{ __('Reference') }}</dt><dd>{{ $lastPayment['reference'] }}</dd></div>
                            @endif
                            <div class="pos-saved-total"><dt>{{ __('Amount') }}</dt><dd>TZS {{ formatAmount($lastPayment['amount']) }}</dd></div>
                        </dl>
                        @if ($lastPayment['paid_until'])
                            <p class="small text-success mt-2 mb-0">{{ __('Rent is now paid up to :date.', ['date' => \Carbon\Carbon::parse($lastPayment['paid_until'])->format('j M Y')]) }}</p>
                        @endif
                    </div>
                </div>

                <div class="pos-section-label mb-2">{{ __('Recorded today by me') }}</div>
                <div class="card mb-3">
                    <div class="card-body py-2">
                        <div class="pos-today-summary">{{ trans_choice(':count payment|:count payments', $todayCount) }} · TZS {{ formatAmount($todayTotal) }}</div>
                    </div>
                </div>

                <button type="button" class="btn btn-primary w-100 pos-btn-xl mb-2" id="record_another">{{ __('Record another payment') }}</button>
                <a href="{{ route('home') }}" class="btn btn-secondary w-100 pos-btn-lg">{{ __('Back to dashboard') }}</a>
            </div>
        @endif

        <div class="col-lg-12 mb-4 pos-form-col">
            <form method="POST" action="{{ route('payments.store') }}" id="payment_form" class="card pos-form-card rp-form" novalidate>
                @csrf
                <input type="hidden" name="pos" value="1">

                <div class="card-body">
                    @if ($errors->any())
                        <div class="alert alert-danger py-2">{{ $errors->first() }}</div>
                    @endif

                    {{-- 1. House / tenant --}}
                    <div class="mb-4">
                        <label class="form-label pos-label" id="house_label">{{ __('House') }}</label>
                        <input type="hidden" name="house_id" id="house_id" value="{{ $oldHouse?->id }}">
                        <button type="button" class="pos-field" id="house_field" data-bs-toggle="modal" data-bs-target="#houseModal" aria-labelledby="house_label">
                            <span class="pos-field-text">
                                <span class="pos-field-name {{ $oldHouse ? '' : 'pos-placeholder' }}" id="house_name">{{ $oldHouse ? $oldHouse->name.' — '.$oldHouse->tenant->name : __('Choose house') }}</span>
                                <span class="pos-field-sub text-body-secondary" id="house_sub">{{ $oldHouse ? 'TZS '.formatAmount($oldHouse->effectiveMonthlyRent()).'/month · paid until '.(optional($oldHouse->rent_paid_until)->format('j M Y') ?? '—') : '' }}</span>
                            </span>
                            <i class="bi bi-search" aria-hidden="true"></i>
                        </button>
                    </div>

                    {{-- 2. Amount --}}
                    <div class="mb-4">
                        <label class="form-label pos-label" for="amount_display">{{ __('Amount (TZS)') }}</label>
                        <input type="hidden" name="amount" id="amount" value="{{ old('amount') }}">
                        <input type="text" class="form-control expense-amount-input" id="amount_display"
                            inputmode="numeric" autocomplete="off" placeholder="0" value="{{ old('amount') ? formatAmount(old('amount')) : '' }}">
                    </div>

                    {{-- 3. Months covered --}}
                    <div class="mb-4">
                        <label class="form-label pos-label" for="months_covered">{{ __('Months covered') }}</label>
                        <input type="number" name="months_covered" id="months_covered" class="form-control" min="1" max="36" step="1"
                            value="{{ old('months_covered', 1) }}">
                        <div class="form-text">{{ __('Automatically suggested from the amount and the house\'s monthly rent; change it if needed.') }}</div>
                    </div>

                    {{-- 4. Date --}}
                    <div class="mb-4">
                        <span class="form-label pos-label d-block">{{ __('Date') }}</span>
                        <div class="rp-grid rp-grid--3">
                            <button type="button" class="btn expense-cat-btn active js-date-choice" data-choice="today">{{ __('Today') }}</button>
                            <button type="button" class="btn expense-cat-btn js-date-choice" data-choice="yesterday">{{ __('Yesterday') }}</button>
                            <button type="button" class="btn expense-cat-btn js-date-choice" data-choice="pick">{{ __('Pick date') }}</button>
                        </div>
                        <input type="date" class="form-control pos-date-input mt-2 d-none" name="paid_on" id="paid_on"
                            max="{{ $todayDate }}" value="{{ old('paid_on', $todayDate) }}" aria-label="{{ __('Date') }}">
                    </div>

                    {{-- 5. Optional details --}}
                    <details class="mb-4 rp-more" @if (old('reference') || old('notes')) open @endif>
                        <summary>{{ __('Reference and notes (optional)') }}</summary>
                        <div class="mt-3">
                            <label class="form-label" for="reference">{{ __('Reference') }}</label>
                            <input type="text" name="reference" id="reference" class="form-control" maxlength="150" autocomplete="off" value="{{ old('reference') }}">
                            <label class="form-label mt-3" for="notes">{{ __('Notes') }}</label>
                            <input type="text" name="notes" id="notes" class="form-control" maxlength="1000" autocomplete="off" value="{{ old('notes') }}">
                        </div>
                    </details>

                    {{-- What happens to the rent clock --}}
                    <div class="rp-preview d-none" id="preview" aria-live="polite"></div>

                    {{-- Desktop buttons --}}
                    <div class="d-none d-lg-flex justify-content-end gap-2 pt-3">
                        <a href="{{ route('payments.index') }}" class="btn btn-secondary pos-btn-lg px-4">{{ __('Cancel') }}</a>
                        <button type="submit" class="btn btn-primary pos-btn-lg px-4 js-save" disabled>{{ __('Save payment') }}</button>
                    </div>
                </div>

                {{-- Phone button --}}
                <div class="pos-phone-footer d-lg-none">
                    <button type="submit" class="btn btn-primary w-100 pos-btn-xl js-save" disabled>{{ __('Save payment') }}</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- House search --}}
<div class="modal fade" id="houseModal" tabindex="-1" aria-labelledby="houseModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-scrollable modal-fullscreen-sm-down">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="houseModalTitle">{{ __('Choose house') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Close') }}"></button>
            </div>
            <div class="px-3 pt-3">
                <input type="search" class="form-control pos-search-input" id="house_search" placeholder="{{ __('Search house or tenant name') }}"
                    aria-label="{{ __('Search house or tenant name') }}" autocomplete="off">
            </div>
            <div class="modal-body">
                <div class="pos-pick-list" id="house_list">
                    @foreach ($houses as $house)
                        <button type="button" class="pos-pick-row js-house"
                            data-id="{{ $house->id }}" data-name="{{ $house->name.' — '.$house->tenant->name }}"
                            data-rent="{{ $house->effectiveMonthlyRent() }}" data-paid-until="{{ optional($house->rent_paid_until)->format('j M Y') ?? '—' }}"
                            data-search="{{ \Illuminate\Support\Str::lower($house->name.' '.$house->tenant->name) }}">
                            <span class="pos-pick-name">{{ $house->name }} — {{ $house->tenant->name }}</span>
                            <span class="pos-pick-sub">TZS {{ formatAmount($house->effectiveMonthlyRent()) }}/month · {{ __('paid until') }} {{ optional($house->rent_paid_until)->format('j M Y') ?? '—' }}</span>
                        </button>
                    @endforeach
                    <p class="pos-muted text-center py-4 mb-0 d-none" id="house_no_match">{{ __('No matching houses.') }}</p>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push("page_scripts")
<script>
    document.title = document.title.concat(" | {{ __('Record payment') }}");

    (function () {
        const previewUrl = @json(route('payments.preview'));
        const todayDate = @json($todayDate);

        const form = document.getElementById('payment_form');
        const houseInput = document.getElementById('house_id');
        const houseName = document.getElementById('house_name');
        const houseSub = document.getElementById('house_sub');
        const amountHidden = document.getElementById('amount');
        const amountDisplay = document.getElementById('amount_display');
        const monthsInput = document.getElementById('months_covered');
        const dateInput = document.getElementById('paid_on');
        const dateButtons = Array.from(document.querySelectorAll('.js-date-choice'));
        const preview = document.getElementById('preview');
        const saveButtons = form.querySelectorAll('.js-save');
        let previewTimer = null;
        let previewSeq = 0;
        let houseRent = 0;
        let monthsTouched = false;

        const fmt = function (value) { return Math.round(Number(value) || 0).toLocaleString('en-US'); };

        function refresh() {
            const ok = houseInput.value !== ''
                && (parseFloat(amountHidden.value) || 0) >= 1
                && (parseInt(monthsInput.value, 10) || 0) >= 1
                && dateInput.value !== '';
            saveButtons.forEach(function (b) { b.disabled = ! ok; });
        }

        function showPreview(html) {
            preview.innerHTML = html;
            preview.classList.toggle('d-none', html === '');
        }

        function suggestMonths() {
            if (monthsTouched || ! houseRent) {
                return;
            }
            const amount = parseFloat(amountHidden.value) || 0;
            const suggested = Math.max(1, Math.round(amount / houseRent));
            if (amount > 0) {
                monthsInput.value = suggested;
            }
        }

        function updatePreview() {
            clearTimeout(previewTimer);
            refresh();

            const amount = parseFloat(amountHidden.value) || 0;
            const months = parseInt(monthsInput.value, 10) || 0;
            if (! houseInput.value || amount < 1 || months < 1 || ! dateInput.value) {
                showPreview('');
                return;
            }

            previewTimer = setTimeout(function () {
                const seq = ++previewSeq;
                const params = new URLSearchParams({ house_id: houseInput.value, amount: amount, months_covered: months, paid_on: dateInput.value });
                fetch(previewUrl + '?' + params.toString(), { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
                    .then(function (response) { return response.ok ? response.json() : Promise.reject(); })
                    .then(function (data) {
                        if (seq !== previewSeq) { return; }
                        showPreview('<span class="text-success">{{ __('Rent will be paid up to') }} <b>' + data.new_paid_until + '</b></span>');
                        refresh();
                    })
                    .catch(function () { showPreview(''); });
            }, 250);
        }

        // Amount with thousands separators
        amountDisplay.addEventListener('input', function () {
            const digits = amountDisplay.value.replace(/[^0-9]/g, '');
            amountHidden.value = digits;
            amountDisplay.value = digits === '' ? '' : fmt(digits);
            suggestMonths();
            updatePreview();
        });
        monthsInput.addEventListener('input', function () { monthsTouched = true; updatePreview(); });

        // House search
        const search = document.getElementById('house_search');
        const rows = Array.from(document.querySelectorAll('.js-house'));
        const noMatch = document.getElementById('house_no_match');
        const modalEl = document.getElementById('houseModal');

        search.addEventListener('input', function () {
            const term = search.value.trim().toLowerCase();
            let shown = 0;
            rows.forEach(function (row) {
                const match = row.dataset.search.includes(term);
                row.classList.toggle('d-none', ! match);
                if (match) { shown++; }
            });
            noMatch.classList.toggle('d-none', shown > 0);
        });
        modalEl.addEventListener('shown.bs.modal', function () { search.focus(); });
        modalEl.addEventListener('hidden.bs.modal', function () {
            search.value = '';
            search.dispatchEvent(new Event('input'));
        });

        rows.forEach(function (row) {
            row.addEventListener('click', function () {
                houseInput.value = row.dataset.id;
                houseName.textContent = row.dataset.name;
                houseName.classList.remove('pos-placeholder');
                houseRent = parseFloat(row.dataset.rent) || 0;
                houseSub.textContent = 'TZS ' + fmt(houseRent) + '/month · paid until ' + row.dataset.paidUntil;
                monthsTouched = false;
                bootstrap.Modal.getOrCreateInstance(modalEl).hide();
                suggestMonths();
                updatePreview();
                if (! amountHidden.value) {
                    setTimeout(function () { amountDisplay.focus(); }, 300);
                }
            });
        });

        // Date: Today / Yesterday / Pick date
        function chooseDate(choice) {
            dateButtons.forEach(function (b) { b.classList.toggle('active', b.dataset.choice === choice); });
            if (choice === 'today') {
                dateInput.value = todayDate;
                dateInput.classList.add('d-none');
            } else if (choice === 'yesterday') {
                const d = new Date(todayDate + 'T00:00:00');
                d.setDate(d.getDate() - 1);
                dateInput.value = d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
                dateInput.classList.add('d-none');
            } else {
                dateInput.classList.remove('d-none');
                dateInput.focus();
            }
            updatePreview();
        }
        dateButtons.forEach(function (b) { b.addEventListener('click', function () { chooseDate(b.dataset.choice); }); });
        dateInput.addEventListener('change', updatePreview);
        if (dateInput.value && dateInput.value !== todayDate) {
            dateButtons.forEach(function (b) { b.classList.toggle('active', b.dataset.choice === 'pick'); });
            dateInput.classList.remove('d-none');
        }

        // Save once
        form.addEventListener('submit', function (event) {
            if (form.dataset.submitting === '1') {
                event.preventDefault();
                return;
            }
            form.dataset.submitting = '1';
            saveButtons.forEach(function (b) { b.disabled = true; b.textContent = '{{ __('Saving…') }}'; });
        });
        window.addEventListener('pageshow', function (event) {
            if (event.persisted) {
                form.dataset.submitting = '';
                saveButtons.forEach(function (b) { b.textContent = '{{ __('Save payment') }}'; });
                refresh();
            }
        });

        // Phone: leave the "Payment saved" panel and show the empty form
        const recordAnother = document.getElementById('record_another');
        if (recordAnother) {
            recordAnother.addEventListener('click', function () {
                document.getElementById('payment_pos').classList.remove('pos-just-saved');
                window.scrollTo(0, 0);
            });
        }

        refresh();
    })();
</script>
@endpush
