@extends("layouts.master")

@section('content-title')
    {{ $template->name() }}
@endsection

@section('content-sub-title')
    <li class="breadcrumb-item"><a href="{{ route('home') }}"><i class="bi bi-house"></i></a></li>
    <li class="breadcrumb-item"><a href="{{ route('contract-templates.index') }}">Contract Templates</a></li>
    <li class="breadcrumb-item active">{{ $template->name() }}</li>
@endsection

@section("content")
<div class="col-12">
    <form action="{{ route('contract-templates.update', $template->key) }}" method="POST">
        @csrf
        @method('PUT')
        <div class="row">
            <div class="col-lg-8">
                <div class="card">
                    <div class="card-body">
                        <div class="mb-3">
                            <label for="template-title" class="form-label">Title <span class="text-danger">*</span></label>
                            <input type="text" id="template-title" name="title" class="form-control" maxlength="150" required
                                value="{{ old('title', $template->title) }}">
                            <div class="form-text">The contract number and house name are printed under the title.</div>
                        </div>
                        <label for="template-body" class="form-label">Contract text <span class="text-danger">*</span></label>
                        <textarea id="template-body" name="body" class="form-control" rows="25">{{ old('body', $template->body) }}</textarea>
                        @error('body') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                    </div>
                    <div class="card-footer d-flex flex-wrap gap-2 justify-content-end">
                        <button type="submit" name="reset" value="1" class="btn btn-outline-danger me-auto" formnovalidate
                            onclick="return confirm('Put back the original wording? Your changes to this template will be lost.')">Reset to original</button>
                        <button type="submit" class="btn btn-outline-secondary" formtarget="_blank"
                            formaction="{{ route('contract-templates.preview', $template->key) }}"><i class="bi bi-file-earmark-pdf"></i> Preview PDF</button>
                        <button type="submit" class="btn btn-primary">Save</button>
                    </div>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="card mb-3">
                    <div class="card-header"><h3 class="card-title">Details filled in for you</h3></div>
                    <div class="card-body">
                        <p class="small text-body-secondary">Click in the text, then on a detail to add it. If a detail is not known yet, the contract prints a line to write on.</p>
                        <div class="d-flex flex-wrap gap-2">
                            @foreach (\App\Models\ContractTemplate::PLACEHOLDERS as $name => [$label])
                                <button type="button" class="btn btn-sm btn-outline-secondary js-placeholder" data-name="{{ $name }}" title="{{ '{'.$name.'}' }}">{{ $label }}</button>
                            @endforeach
                        </div>
                    </div>
                </div>
                <div class="card">
                    <div class="card-header"><h3 class="card-title">Monthly charges (TZS)</h3></div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label for="cleaning-per-month" class="form-label">Cleaning (Usafi)</label>
                            <input type="number" id="cleaning-per-month" name="cleaning_per_month" class="form-control" min="0" step="1" required
                                value="{{ old('cleaning_per_month', $template->cleaning_per_month) }}">
                        </div>
                        <div>
                            <label for="water-per-month" class="form-label">Water (Maji)</label>
                            <input type="number" id="water-per-month" name="water_per_month" class="form-control" min="0" step="1" required
                                value="{{ old('water_per_month', $template->water_per_month) }}">
                        </div>
                        <div class="form-text">Used for the cleaning, water and "Rent + cleaning + water" details.</div>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>
@endsection

@push("page_scripts")
    @include('partials.notification')
    <script src="{{ asset('assets/plugins/tinymce/tinymce.min.js') }}"></script>
    <script>
        document.title = document.title.concat(" | Contract Templates");

        // The signature is saved as {landlord_signature} but shown in the editor as the picture itself.
        var signature = @json($signature);

        tinymce.init({
            selector: '#template-body',
            height: 600,
            menubar: false,
            branding: false,
            entity_encoding: 'raw',
            plugins: 'lists advlist paste table',
            toolbar: 'undo redo | bold italic underline | alignleft aligncenter alignright alignjustify | numlist bullist outdent indent | table | removeformat',
            formats: { underline: { inline: 'u', exact: true } },
            // Same look as contracts._pdf_styles
            content_style: 'body { font-family: "Times New Roman", Times, serif; font-size: 12pt; line-height: 1.35; margin: 20px; }'
                + ' p { margin: 0 0 10px 0; } .heading { font-weight: bold; margin: 12px 0 4px 0; } li { margin-bottom: 4px; }'
                + ' .signature { margin-top: 16px; } td.label { width: 70px; }'
                + ' .landlord-signature { height: 34px; vertical-align: middle; }',
            object_resizing: 'table',
            setup: function (editor) {
                if (! signature) {
                    return;
                }
                editor.on('BeforeSetContent', function (event) {
                    event.content = event.content.replace(/\{landlord_signature\}/g,
                        '<img class="landlord-signature" src="' + signature + '" alt="Landlord signature">');
                });
                editor.on('PostProcess', function (event) {
                    if (event.get) {
                        event.content = event.content.replace(/<img[^>]*landlord-signature[^>]*>/g, '{landlord_signature}');
                    }
                });
            },
        });

        document.querySelectorAll('.js-placeholder').forEach(function (button) {
            button.addEventListener('click', function () {
                tinymce.get('template-body').focus();
                tinymce.get('template-body').insertContent('{' + button.dataset.name + '}');
            });
        });
    </script>
@endpush
