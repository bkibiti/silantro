<?php

namespace App\Http\Controllers;

use App\Models\Contract;
use App\Models\ContractTemplate;
use Barryvdh\DomPDF\Facade\Pdf as PDF;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class ContractController extends Controller
{
    public function index(): View
    {
        $contracts = Contract::query()->with(['house', 'tenant'])->orderByDesc('start_date')->orderByDesc('id')->get();

        return view('contracts.index', compact('contracts'));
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
