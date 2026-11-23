@php
    $printDocuments = [['meta' => $meta, 'document' => $document]];
    if ($includeRelated) {
        $catalog = config('cmf.documents');
        foreach (config('cmf.workflow_order', []) as $relatedType) {
            if ($relatedType === 'cr' || !isset($catalog[$relatedType])) continue;
            foreach (($relatedDocuments[$relatedType] ?? collect()) as $relatedDocument) {
                $printDocuments[] = ['meta' => $catalog[$relatedType], 'document' => $relatedDocument];
            }
        }
    }
@endphp
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $document->document_number }} · {{ $includeRelated ? 'Rangkaian Dokumen' : $meta['title'] }}</title>
    <style nonce="{{ $cspNonce }}">
        * { box-sizing: border-box; }
        body { margin: 0; color: #1e293b; background: #eef2f6; font: 14px/1.5 Arial, sans-serif; }
        .print-toolbar { position: sticky; z-index: 2; top: 0; display: flex; align-items: center; justify-content: center; gap: 16px; padding: 12px; background: #174f82; color: #fff; }
        .print-toolbar button { border: 0; border-radius: 4px; padding: 9px 18px; background: #fff; color: #174f82; font-weight: 700; cursor: pointer; }
        .print-toolbar span { font-size: 13px; }
        main { width: 210mm; min-height: 297mm; margin: 22px auto; padding: 16mm; background: #fff; box-shadow: 0 2px 14px #1e293b20; }
        main + main { break-before: page; }
        header { padding-bottom: 16px; border-bottom: 2px solid #1e5f96; }
        header strong { display: block; color: #174f82; font-size: 20px; }
        header span { color: #64748b; font-size: 11px; letter-spacing: .08em; }
        h1 { margin: 22px 0 4px; font-size: 20px; }
        .document-number { margin: 0 0 18px; color: #174f82; font-weight: 700; }
        section { margin-top: 19px; break-inside: avoid; }
        section h2 { margin: 0 0 10px; padding-bottom: 5px; border-bottom: 1px solid #cbd5e1; color: #174f82; font-size: 15px; }
        .document-values-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px 18px; }
        .document-value-block { min-width: 0; break-inside: avoid; }
        .document-value-wide { grid-column: 1 / -1; }
        .document-value-block h3 { margin: 0 0 3px; color: #475569; font-size: 11px; }
        .document-value-block p { margin: 0; white-space: pre-wrap; overflow-wrap: anywhere; }
        .document-empty-value { color: #94a3b8; }
        .cmf-table-scroll { overflow: visible; }
        .cmf-dynamic-table { width: 100%; border-collapse: collapse; font-size: 11px; }
        .cmf-dynamic-table th, .cmf-dynamic-table td { padding: 5px; border: 1px solid #cbd5e1; text-align: left; }
        @page { size: A4; margin: 12mm; }
        @media print {
            body { background: #fff; }
            .print-toolbar { display: none; }
            main { width: auto; min-height: 0; margin: 0; padding: 0; box-shadow: none; }
        }
        @media screen and (max-width: 700px) {
            main { width: auto; min-height: 0; margin: 0; padding: 24px; }
            .document-values-grid { grid-template-columns: 1fr; }
            .document-value-wide { grid-column: auto; }
        }
    </style>
</head>
<body>
    <div class="print-toolbar"><span>{{ $includeRelated ? 'CR dan seluruh dokumen turunannya' : 'CR saja' }}</span><button type="button" data-print-button>Cetak / Simpan PDF</button></div>
    @foreach ($printDocuments as $printItem)
        @php $printMeta = $printItem['meta']; $printDocument = $printItem['document']; @endphp
        <main>
            <header><strong>PHAPROS</strong><span>CHANGE MANAGEMENT FORM</span></header>
            <h1>{{ $printMeta['title'] }}</h1>
            <p class="document-number">Nomor Dokumen: {{ $printDocument->document_number }}</p>
            @foreach ($printMeta['sections'] as $section)
                <section>
                    <h2>{{ $section['title'] }}</h2>
                    <div class="document-values-grid">
                        @foreach ($section['fields'] as $field)
                            @include('documents.partials.value', ['field' => $field, 'document' => $printDocument])
                        @endforeach
                    </div>
                </section>
            @endforeach
        </main>
    @endforeach
    <script src="{{ mix('js/print.js') }}" defer></script>
</body>
</html>
