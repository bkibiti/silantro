{{--
    Record/edit payment modal. $mode is 'create' or 'edit'. $houses is the list offered in the
    house dropdown; when it holds exactly one house (a tenant's own page), the house is fixed
    and shown as plain text instead of a dropdown.
--}}
@php
    $modalId = $mode === 'create' ? 'record-payment' : 'edit-payment';
    $fixedHouse = count($houses) === 1 ? ($houses[0] ?? $houses->first()) : null;
@endphp
<div class="modal fade" id="{{ $modalId }}" tabindex="-1">
    <div class="modal-dialog modal-lg modal-fullscreen-sm-down">
        <form method="POST" class="modal-content payment-form"
            action="{{ $mode === 'create' ? route('payments.store') : '#' }}">
            @csrf
            @if ($mode === 'edit')
                @method('PUT')
            @endif
            <div class="modal-header">
                <h5 class="modal-title">{{ $mode === 'create' ? 'Record payment' : 'Edit payment' }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-12">
                        <label class="form-label">House <span class="text-danger">*</span></label>
                        @if ($fixedHouse)
                            <input type="hidden" name="house_id" class="payment-house-id" value="{{ $fixedHouse->id }}" data-rent="{{ $fixedHouse->effectiveMonthlyRent() }}">
                            <input type="text" class="form-control" value="{{ $fixedHouse->name }} — {{ $fixedHouse->tenant->name }}" disabled>
                        @else
                            <select name="house_id" class="form-select payment-house-id" required>
                                <option value="">Select house</option>
                                @foreach ($houses as $house)
                                    <option value="{{ $house->id }}" data-rent="{{ $house->effectiveMonthlyRent() }}">{{ $house->name }} — {{ $house->tenant->name }}</option>
                                @endforeach
                            </select>
                        @endif
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Amount <span class="text-danger">*</span></label>
                        <input type="number" name="amount" class="form-control payment-amount" min="1" step="1" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Months covered <span class="text-danger">*</span></label>
                        <input type="number" name="months_covered" class="form-control payment-months" min="1" max="36" step="1" value="1" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Paid on <span class="text-danger">*</span></label>
                        <input type="date" name="paid_on" class="form-control payment-paid-on" max="{{ now()->toDateString() }}" required value="{{ now()->toDateString() }}">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Reference</label>
                        <input type="text" name="reference" class="form-control" maxlength="150">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Notes</label>
                        <input type="text" name="notes" class="form-control" maxlength="1000">
                    </div>
                    <div class="col-12">
                        <div class="payment-preview small text-muted">Choose a house, amount and months covered to preview the new rent-paid-until date.</div>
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

@once
    @push('page_scripts')
        <script>
            $(function () {
                function updatePreview($form) {
                    var houseId = $form.find('.payment-house-id').val();
                    var amount = $form.find('.payment-amount').val();
                    var months = $form.find('.payment-months').val();
                    var paidOn = $form.find('.payment-paid-on').val();
                    var $preview = $form.find('.payment-preview');

                    if (! houseId || ! amount || Number(amount) <= 0 || ! months || Number(months) <= 0 || ! paidOn) {
                        $preview.text('Choose a house, amount and months covered to preview the new rent-paid-until date.');
                        return;
                    }

                    $.getJSON(@json(route('payments.preview')), { house_id: houseId, amount: amount, months_covered: months, paid_on: paidOn })
                        .done(function (data) {
                            $preview.html('<span class="text-success">Rent will be paid up to <b>' + data.new_paid_until + '</b></span>');
                        })
                        .fail(function () {
                            $preview.text('Could not load the preview.');
                        });
                }

                $(document).on('change input', '.payment-house-id, .payment-amount, .payment-months, .payment-paid-on', function () {
                    updatePreview($(this).closest('form'));
                });

                $('#edit-payment').on('show.bs.modal', function (event) {
                    var b = event.relatedTarget ? $(event.relatedTarget) : null;
                    if (! b) {
                        return;
                    }
                    var $form = $(this).find('form');
                    $form.attr('action', b.data('action'));
                    $form.find('.payment-house-id').val(b.data('houseId'));
                    $form.find('.payment-amount').val(b.data('amount'));
                    $form.find('.payment-months').val(b.data('monthsCovered'));
                    $form.find('.payment-paid-on').val(b.data('paidOn'));
                    $form.find('[name=reference]').val(b.data('reference'));
                    $form.find('[name=notes]').val(b.data('notes'));
                    updatePreview($form);
                });

                $('#record-payment').on('show.bs.modal', function (event) {
                    var b = event.relatedTarget ? $(event.relatedTarget) : null;
                    var $form = $(this).find('form');
                    if (b && b.data('houseId')) {
                        $form.find('.payment-house-id').val(b.data('houseId'));
                    }
                    $form.find('.payment-preview').text('Choose a house, amount and months covered to preview the new rent-paid-until date.');
                });
            });
        </script>
    @endpush
@endonce
