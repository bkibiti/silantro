{{-- Page setup of the contract PDFs made from a template (pdf_template). --}}
<style>
    @page { margin: 60px 70px 65px 70px; }
    body { font-family: "Times New Roman", Times, serif; font-size: 12pt; line-height: 1.35; }
    h1 { color: #1f497d; font-size: 20pt; font-weight: normal; text-align: center; line-height: 1.1; margin: 0 0 4px 0; }
    .contract-number { text-align: center; margin: 0 0 16px 0; }
    p { margin: 0 0 10px 0; }
    .heading { font-weight: bold; margin: 12px 0 4px 0; }
    ol, ul { margin: 0 0 8px 0; padding-left: 30px; }
    li { margin-bottom: 4px; padding-left: 4px; }
    .signature { page-break-inside: avoid; margin-top: 16px; }
    .signature p { margin-bottom: 4px; }
    .signature td, table td { padding: 2px 0; }
    td.label { width: 70px; }
    .landlord-signature { height: 34px; }
    .page-number { position: fixed; bottom: -35px; right: 0; font-size: 10pt; }
    .page-number:before { content: counter(page); }
</style>
