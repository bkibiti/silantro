<?php

namespace App\Http\Controllers;

use App\Models\Contract;
use App\Models\ContractTemplate;
use Barryvdh\DomPDF\Facade\Pdf as PDF;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class ContractController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->query('status', 'current');
        $today = now()->toDateString();

        $contracts = Contract::query()
            ->with(['house', 'tenant'])
            ->when($status === 'current', fn ($query) => $query->where(
                fn ($q) => $q->whereNull('end_date')->orWhereDate('end_date', '>=', $today)
            ))
            ->when($status === 'ended', fn ($query) => $query->whereDate('end_date', '<', $today))
            ->orderByDesc('start_date')
            ->orderByDesc('id')
            ->get();

        return view('contracts.index', compact('contracts', 'status'));
    }

    public function pdf(Contract $contract): Response
    {
        $contract->load(['house', 'tenant']);
        $fileName = $contract->contractNumber().'.pdf';
        $key = $contract->templateKey();

        if ($key === null) {
            return PDF::loadView('contracts.pdf', compact('contract'))->stream($fileName);
        }

        return PDF::loadView('contracts.pdf_template', [
            'contract' => $contract,
            'template' => ContractTemplate::for($key),
            'firstPayment' => $contract->payments()->first(),
        ])->stream($fileName);
    }
}
