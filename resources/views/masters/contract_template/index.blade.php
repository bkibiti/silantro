@extends("layouts.master")

@section('content-title')
    Contract Templates
@endsection

@section('content-sub-title')
    <li class="breadcrumb-item"><a href="{{ route('home') }}"><i class="bi bi-house"></i></a></li>
    <li class="breadcrumb-item active">Masters / Contract Templates</li>
@endsection

@section("content")
<div class="col-sm-12">
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Contract Templates</h3>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-striped table-hover mb-0">
                    <thead>
                        <tr>
                            <th>Template</th>
                            <th>Last changed</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($templates as $template)
                            <tr>
                                <td>{{ $template->name() }}</td>
                                <td>{{ $template->updated_by ? $template->updated_at->timezone('Africa/Dar_es_Salaam')->format('j M Y H:i') : 'Original wording' }}</td>
                                <td class="text-end">
                                    <a href="{{ route('contract-templates.edit', $template->key) }}" class="btn btn-sm btn-info">Edit</a>
                                </td>
                            </tr>
                        @endforeach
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
        document.title = document.title.concat(" | Contract Templates");
    </script>
@endpush
