<?php

namespace App\Http\Controllers;

use App\Models\Contract;
use App\Models\ContractTemplate;
use App\Models\House;
use App\Models\Payment;
use App\Models\Tenant;
use Barryvdh\DomPDF\Facade\Pdf as PDF;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * Masters > Contract Templates: the wording of the contract PDFs and the monthly cleaning and
 * water charges they state.
 */
class ContractTemplateController extends Controller
{
    public function index(): View
    {
        $templates = collect(array_keys(ContractTemplate::DEFAULTS))->map(fn (string $key) => ContractTemplate::for($key));

        return view('masters.contract_template.index', compact('templates'));
    }

    public function edit(string $key): View
    {
        $path = ContractTemplate::signaturePath();

        return view('masters.contract_template.edit', [
            'template' => $this->template($key),
            'signature' => is_file($path) ? 'data:image/png;base64,'.base64_encode(file_get_contents($path)) : null,
        ]);
    }

    public function update(Request $request, string $key): RedirectResponse
    {
        $template = $this->template($key);
        $data = $request->boolean('reset') ? ContractTemplate::original($key) : $this->validated($request);

        $template->update([...$data, 'updated_by' => auth()->id()]);

        session()->flash('alert-success', $request->boolean('reset')
            ? $template->name().' is back to the original wording.'
            : $template->name().' saved.');

        return back();
    }

    /** The PDF with what is in the editor now, filled with example details. Nothing is saved. */
    public function preview(Request $request, string $key): Response
    {
        $template = $this->template($key)->fill($this->validated($request));

        $contract = new Contract(['start_date' => now()->startOfMonth(), 'monthly_rent' => 200000]);
        $contract->setRelation('house', new House(['name' => ucfirst($key).' 1']));
        $contract->setRelation('tenant', new Tenant(['name' => 'Asha Mfano', 'phone' => '255700000001']));
        $firstPayment = new Payment(['amount' => 1200000, 'months_covered' => 6]);

        return PDF::loadView('contracts.pdf_template', compact('template', 'contract', 'firstPayment'))
            ->stream($template->name().' preview.pdf');
    }

    private function template(string $key): ContractTemplate
    {
        abort_unless(isset(ContractTemplate::DEFAULTS[$key]), 404);

        return ContractTemplate::for($key);
    }

    /**
     * @return array{title: string, body: string, cleaning_per_month: int, water_per_month: int}
     */
    private function validated(Request $request): array
    {
        $data = $request->validate([
            'title' => 'required|string|max:150',
            'body' => 'required|string|max:100000',
            'cleaning_per_month' => 'required|integer|min:0|max:10000000',
            'water_per_month' => 'required|integer|min:0|max:10000000',
        ]);

        $data['body'] = ContractTemplate::cleanBody($data['body']);
        $unknown = ContractTemplate::unknownPlaceholders($data['body']);

        if (blank(strip_tags($data['body'])) || $unknown !== []) {
            throw ValidationException::withMessages(['body' => $unknown === []
                ? 'The contract text is empty.'
                : 'These details cannot be filled in: '.implode(', ', $unknown).'. Delete them and add them again with the buttons.']);
        }

        return $data;
    }
}
