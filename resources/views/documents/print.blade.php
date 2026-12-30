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
            $documentNumberLabels = [
                'cr' => 'Nomor RFC', 'cia' => 'Nomor CIA', 'vld' => 'Nomor Validasi',
                'uat' => 'Nomor UAT / Penerimaan Operasional', 'dpr' => 'Nomor Deployment',
                'rb' => 'Nomor Rollback Plan', 'barb' => 'Nomor Dokumen Berita Acara Rollback',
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
                    <h2>{{ ($sectionCodes[$printType][$loop->index] ?? null) ? $sectionCodes[$printType][$loop->index] . '. ' : '' }}{{ mb_strtoupper($section['title'], 'UTF-8') }}</h2>
                    @php $printColumns = in_array($printType, ['cr', 'uat'], true) && $loop->first ? 4 : 2; @endphp
                    <table class="print-form-table print-columns-{{ $printColumns }}">
                        @if ($printColumns === 4)
                            <colgroup><col class="print-col-label"><col class="print-col-value"><col class="print-col-label"><col class="print-col-value"></colgroup>
                        @else
                            <colgroup><col class="print-col-label"><col class="print-col-value"></colgroup>
                        @endif
                        <tbody>
                        @if ($loop->first)
                            @if ($printColumns === 4)
                                @php
                                    $dateField = $printType === 'cr' ? 'tanggal_pengajuan' : 'tanggal_uat';
                                    $applicationDate = data_get($printDocument->data, $dateField);
                                    $applicationDateLabel = $printType === 'cr' ? 'Tgl. Pengajuan RFC' : 'Tanggal Dokumen UAT';
                                @endphp
                                <tr class="print-value-row print-cr-number-row">
                                    <th>{{ $documentNumberLabels[$printType] ?? 'Nomor Dokumen' }}</th>
                                    <td>{{ $printDocument->document_number }}</td>
                                    <th>{{ $applicationDateLabel }}</th>
                                    <td>@if ($applicationDate) {{ \Carbon\Carbon::parse($applicationDate)->format('d/m/Y') }} @endif</td>
                                </tr>
                            @else
                                <tr class="print-value-row"><th>{{ $documentNumberLabels[$printType] ?? 'Nomor Dokumen' }}</th><td colspan="{{ $printColumns - 1 }}">{{ $printDocument->document_number }}</td></tr>
                            @endif
                        @endif
                        @foreach ($section['fields'] as $field)
                            @if (($printType === 'cr' && $field['name'] === 'tanggal_pengajuan') || ($printType === 'uat' && $field['name'] === 'tanggal_uat')) @continue @endif
                            @include('documents.partials.print-field', ['field' => $field, 'printDocument' => $printDocument])
                        @endforeach
                        </tbody>
                    </table>
                </section></td></tr>
            @endforeach
                </tbody>
            </table>
        </main>
    @endforeach
    <script src="{{ mix('js/print.js') }}" defer></script>
</body>
</html>
