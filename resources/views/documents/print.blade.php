@php
    $printDocuments = [['meta' => $meta, 'document' => $document, 'type' => $type]];
    if ($includeRelated) {
        $catalog = config('cmf.documents');
        foreach (config('cmf.workflow_order', []) as $relatedType) {
            if ($relatedType === 'cr' || !isset($catalog[$relatedType])) continue;
            foreach (($relatedDocuments[$relatedType] ?? collect()) as $relatedDocument) {
                $printDocuments[] = ['meta' => $catalog[$relatedType], 'document' => $relatedDocument, 'type' => $relatedType];
            }
        }
    }
@endphp
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $document->document_number }} - {{ $meta['title'] }}</title>
    <link rel="stylesheet" href="{{ mix('css/print.css') }}">
</head>
<body>
    <div class="print-toolbar"><span>{{ $includeRelated ? 'CR dan seluruh dokumen turunannya' : $meta['title'] }}</span><button type="button" data-print-button>Cetak / Simpan PDF</button></div>
    @foreach ($printDocuments as $printItem)
        @php
            $printMeta = $printItem['meta'];
            $printDocument = $printItem['document'];
            $printType = $printItem['type'];
            $printTitle = $printType === 'cr' ? 'FORM PERMINTAAN PERUBAHAN' : mb_strtoupper($printMeta['title'], 'UTF-8');
            $sectionCodes = [
                'cr' => ['A', 'B', 'C', 'D'],
                'cia' => ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H', 'I', 'J'],
                'vld' => ['A', 'B', 'C', 'D', 'F', 'G'],
                'uat' => ['A', 'B', 'C', 'D', 'E', 'F'],
                'dpr' => ['A', 'B', 'C', 'D', 'E', 'E', 'F', 'G'],
                'rb' => ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'G'],
                'barb' => ['A', 'B', 'C', 'D'],
            ];
            $documentDateFields = [
                'cr' => 'tanggal_pengajuan', 'cia' => 'tanggal_cia', 'vld' => 'tanggal_validasi_dokumen',
                'uat' => 'tanggal_uat', 'dpr' => 'tanggal_deployment', 'rb' => 'tanggal_rollback_dokumen',
                'barb' => 'tanggal_berita_acara',
            ];
            $documentDateLabels = [
                'cr' => 'Tgl. Pengajuan RFC', 'cia' => 'Tanggal CIA', 'vld' => 'Tanggal Dokumen Validasi',
                'uat' => 'Tanggal Dokumen UAT', 'dpr' => 'Tgl. Dokumen Deployment',
                'rb' => 'Tgl. Dok. Rollback Plan', 'barb' => 'Tgl. Berita Acara Rollback',
            ];
            $documentNumberLabels = [
                'cr' => 'Nomor RFC', 'cia' => 'Nomor CIA', 'vld' => 'Nomor Validasi',
                'uat' => 'Nomor UAT / Penerimaan Opr.', 'dpr' => 'Nomor Deployment',
                'rb' => 'Nomor Rollback Plan', 'barb' => 'Nomor Dok.Berita Acara Rollback',
            ];
        @endphp
        <main class="print-document">
            <table class="print-page-frame">
                <thead><tr class="print-page-top-margin"><td></td></tr></thead>
                <tfoot><tr class="print-page-bottom-margin"><td></td></tr></tfoot>
                <tbody>
                <tr class="print-title-row"><td>
                    <h1>{{ $printTitle }}</h1>
                    @if ($printType === 'cr')
                        <p class="print-subtitle">CHANGE REQUEST FORM (RFC)</p>
                    @endif
                </td></tr>
            @foreach ($printMeta['sections'] as $section)
                <tr class="print-section-row"><td><section class="print-section">
                    <h2>{{ ($sectionCodes[$printType][$loop->index] ?? null) ? $sectionCodes[$printType][$loop->index] . '. ' : '' }}{{ $section['title'] }}</h2>
                    @if (!empty($section['print_note'])) <p class="print-note">{{ $section['print_note'] }}</p> @endif
                    @php $printColumns = $loop->first ? 4 : 2; @endphp
                    <table class="print-form-table print-columns-{{ $printColumns }}">
                        @if ($printColumns === 4)
                            <colgroup><col class="print-col-label"><col class="print-col-value"><col class="print-col-label"><col class="print-col-value"></colgroup>
                        @else
                            <colgroup><col class="print-col-label"><col class="print-col-value"></colgroup>
                        @endif
                        <tbody>
                        @if ($loop->first)
                            @php
                                $documentDateField = $documentDateFields[$printType] ?? null;
                                $documentDate = $documentDateField ? data_get($printDocument->data, $documentDateField) : null;
                            @endphp
                            <tr class="print-value-row print-document-number-row">
                                <th>{{ $documentNumberLabels[$printType] ?? 'Nomor Dokumen' }}</th>
                                <td>{{ $printDocument->document_number }}</td>
                                <th>{{ $documentDateLabels[$printType] ?? 'Tanggal Dokumen' }}</th>
                                <td>@if ($documentDate) {{ \Carbon\Carbon::parse($documentDate)->format('d/m/Y') }} @endif</td>
                            </tr>
                        @endif
                        @foreach ($section['fields'] as $field)
                            @if (!empty($field['print_hidden'])) @continue @endif
                            @if ($loop->parent->first && $field['name'] === ($documentDateFields[$printType] ?? null)) @continue @endif
                            @include('documents.partials.print-field', ['field' => $field, 'printDocument' => $printDocument])
                        @endforeach
                        </tbody>
                    </table>
                    @if (!empty($section['print_footer_note'])) <p class="print-footer-note">{{ $section['print_footer_note'] }}</p> @endif
                </section></td></tr>
            @endforeach
                </tbody>
            </table>
        </main>
    @endforeach
    <script src="{{ mix('js/print.js') }}" defer></script>
</body>
</html>
