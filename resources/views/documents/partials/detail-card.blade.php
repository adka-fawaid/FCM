<article class="document-detail-card">
    <div class="document-detail-meta">
        <div><span>Nomor Dokumen</span><strong>{{ $document->document_number }}</strong></div>
        <div><span>Status</span><strong>{{ $document->status === 'draft' ? 'Draft' : 'Tersimpan' }}</strong></div>
        <div><span>Referensi</span><strong>{{ $document->related_document ?: data_get($document->data, 'nomor_rfc') ?: '—' }}</strong></div>
        <div><span>Dibuat</span><strong>{{ $document->created_at->format('d/m/Y H:i') }}</strong></div>
        @if ($type !== 'cr')
            <div class="document-detail-meta-action"><a class="table-link" href="{{ route('documents.module.show', [$type, $document->id]) }}">Buka detail</a></div>
        @endif
    </div>
    @foreach ($meta['sections'] as $section)
        <section class="document-detail-section">
            <h2>{{ $section['title'] }}</h2>
            <div class="document-values-grid">
                @foreach ($section['fields'] as $field)
                    @include('documents.partials.value', ['field' => $field, 'document' => $document])
                @endforeach
            </div>
        </section>
    @endforeach
</article>
