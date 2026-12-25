{{-- Tenant fields, shared by the "New tenant" and "Edit tenant" modals. $tenant is null when adding. --}}
@php
    // Only refill from old() when this form was the one submitted (the page has other forms too).
    $formId = $modalId ?? ($tenant ? 'edit-tenant' : 'create-tenant');
    $useOld = old('_modal') === $formId;
    $val = fn (string $key, $default = null) => $useOld ? old($key, $default) : $default;
@endphp
<input type="hidden" name="_modal" value="{{ $formId }}">

<div class="row g-3">
    <div class="col-12">
        <label class="form-label">Full name <span class="text-danger">*</span></label>
        <input type="text" name="name" class="form-control" maxlength="150" required
            value="{{ $val('name', $tenant?->name) }}">
    </div>
    <div class="col-md-6">
        <label class="form-label">Mobile number</label>
        <input type="text" name="phone" class="form-control" inputmode="numeric" maxlength="12"
            pattern="255[0-9]{9}" title="12 digits starting with 255, e.g. 255745777602" placeholder="255745777602"
            value="{{ $val('phone', $tenant?->phone) }}">
    </div>
    <div class="col-md-6">
        <label class="form-label">Second mobile <small class="text-body-secondary">(optional, for SMS)</small></label>
        <input type="text" name="phone2" class="form-control" inputmode="numeric" maxlength="12"
            pattern="255[0-9]{9}" title="12 digits starting with 255, e.g. 255745777602" placeholder="255745777602"
            value="{{ $val('phone2', $tenant?->phone2) }}">
    </div>
    <div class="col-md-6">
        <label class="form-label">Send SMS to</label>
        <select name="sms_to" class="form-select">
            @foreach (\App\Models\Tenant::SMS_TO as $key => $label)
                <option value="{{ $key }}" @selected($val('sms_to', $tenant?->sms_to ?? 'main') === $key)>{{ $label }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-6">
        <label class="form-label">Email</label>
        <input type="email" name="email" class="form-control" maxlength="255"
            value="{{ $val('email', $tenant?->email) }}">
    </div>
</div>
