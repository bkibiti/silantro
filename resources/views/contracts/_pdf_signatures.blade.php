{{-- Signature blocks shared by the original contract wordings (pdf_frame, pdf_house). --}}
@php
    $line = str_repeat('_', 38);
@endphp
{{-- Kept together so the signatures never sit on a page without the statement they confirm. --}}
<div class="signature">
    <p><strong>KATIKA KUTHIBITISHA MAKUBALIANO HAYA,</strong> Pande mbili zilizo ingia katika mkataba huu, zimeweka sahihi zao kama inavyoonekana hapa chini na kwa wahusika wote;</p>

    <p class="heading">MPANGISHAJI</p>
    <table>
        <tbody>
        <tr><td class="label">Jina:</td><td><strong><u>Beatus K. Kibiti</u></strong></td></tr>
        <tr><td class="label">Tarehe:</td><td>{start_date}</td></tr>
        <tr><td class="label">Sahihi:</td><td>{landlord_signature}</td></tr>
        </tbody>
    </table>
</div>

<div class="signature">
    <p class="heading">MPANGAJI</p>
    <table>
        <tbody>
        <tr><td class="label">Jina:</td><td><strong><u>{tenant_name}</u></strong></td></tr>
        <tr><td class="label">Tarehe:</td><td>{{ $line }}</td></tr>
        <tr><td class="label">Sahihi:</td><td>{{ $line }}</td></tr>
        </tbody>
    </table>
</div>

<div class="signature">
    <p><strong>MBELE YA</strong> {{ $line }}</p>
    <table>
        <tbody>
        <tr><td class="label">Jina:</td><td>{{ $line }}</td></tr>
        <tr><td class="label">Tarehe:</td><td>{{ $line }}</td></tr>
        <tr><td class="label">Sahihi:</td><td>{{ $line }}</td></tr>
        </tbody>
    </table>
</div>
