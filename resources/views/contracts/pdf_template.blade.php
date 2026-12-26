{{-- A contract made from an editable template. $template->render() fills in and escapes the details. --}}
<!DOCTYPE html>
<html lang="sw">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>{{ $contract->contractNumber() }}</title>
    @include('contracts._pdf_styles')
</head>
<body>
<div class="page-number"></div>

<h1>{{ $template->title }}</h1>

{!! $template->render($contract, $firstPayment) !!}
</body>
</html>
