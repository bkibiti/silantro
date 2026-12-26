@include('reports_pdf.header')

<div class="row" style="padding-top: -3%">

    <h3 align="center" style="color:SteelBlue;">Tenancy Agreement</h3>
    <p align="center" style="margin-top:-10px;">Contract No. {{ $contract->contractNumber() }}</p>

    <table width="100%" style="width:100%; margin-top:20px">
        <tr>
            <td width="50%" style="vertical-align:top">
                <strong>Landlord</strong><br>
                {{ groupName() }}
                @if (filled(getSettings('registration_number')) && getSettings('registration_number') !== 'NA')
                    <br>Reg. No. {{ getSettings('registration_number') }}
                @endif
            </td>
            <td width="50%" style="vertical-align:top">
                <strong>Tenant</strong><br>
                {{ $contract->tenant->name ?? '—' }}
                @if ($contract->tenant?->phone)
                    <br>{{ $contract->tenant->phone }}
                @endif
                @if ($contract->tenant?->email)
                    <br>{{ $contract->tenant->email }}
                @endif
            </td>
        </tr>
    </table>

    <div class="row" style="margin-top:20px">
        <table width="100%" style="width:100%" border="1" Cellspacing="0">
            <thead>
                <tr>
                    <th bgcolor="#bfbfbf" style="text-align:center">Property</th>
                    <th bgcolor="#bfbfbf" style="text-align:center">Start date</th>
                    <th bgcolor="#bfbfbf" style="text-align:center">End date</th>
                    <th bgcolor="#bfbfbf" style="text-align:center">Monthly rent</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td style="text-align:center">{{ $contract->house->name ?? '—' }}</td>
                    <td style="text-align:center">{{ $contract->start_date->format('j M Y') }}</td>
                    <td style="text-align:center">{{ optional($contract->end_date)->format('j M Y') ?? 'Ongoing' }}</td>
                    <td style="text-align:center">TZS {{ formatAmount($contract->monthly_rent) }}</td>
                </tr>
            </tbody>
        </table>
    </div>

    @if (filled($contract->notes))
        <div class="row" style="margin-top:20px">
            <strong>Terms &amp; notes</strong>
            <p>{{ $contract->notes }}</p>
        </div>
    @endif

    <table width="100%" style="width:100%; margin-top:60px">
        <tr>
            <td width="50%" style="vertical-align:top">
                _____________________________<br>
                Landlord signature &amp; date
            </td>
            <td width="50%" style="vertical-align:top">
                _____________________________<br>
                Tenant signature &amp; date
            </td>
        </tr>
    </table>

</div>

@include('reports_pdf.footer')
