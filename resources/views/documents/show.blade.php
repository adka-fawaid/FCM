@extends('layouts.app')
@section('title', $document->document_number)
@section('content')
    @php
        $catalog = config('cmf.documents');
        $relatedTabs = [];
        if ($type === 'cr') {
            foreach (config('cmf.workflow_order', []) as $relatedType) {
                if ($relatedType === 'cr' || !isset($catalog[$relatedType])) continue;
                $items = $relatedDocuments[$relatedType] ?? collect();
                if ($items->isNotEmpty()) {
                    $relatedTabs[] = ['type' => $relatedType, 'meta' => $catalog[$relatedType], 'items' => $items];
                }
            }
        }
    @endphp
    @if (session('status')) <div class="cmf-alert" role="status">{{ session('status') }}</div> @endif
    <div class="page-heading document-form-heading">
        <div>
            <a class="back-link" href="{{ route('documents.module.index', $type) }}" data-history-back><svg class="button-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="m14.5 18-6-6 6-6M9 12h11"/></svg></a>
            <p class="eyebrow">{{ $meta['code'] }}· DETAIL DOKUMEN</p>
            <h1>{{ $meta['title'] }}</h1>
            <p class="page-description">{{ $document->document_number }}</p>
        </div>
        <div class="document-actions">
            @if ($type === 'cr')
                <details class="document-export-menu">
                    <summary class="secondary-action"><svg class="button-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3v12m0 0 4-4m-4 4-4-4M5 17v3h14v-3"/></svg>Ekspor PDF</summary>
                    <div class="document-export-options">
                        <a href="{{ route('documents.module.print', ['type' => $type, 'id' => $document->id, 'scope' => 'cr']) }}" target="_blank" rel="noopener">CR saja</a>
                        @foreach (config('cmf.workflow_order', []) as $relatedType)
                            @foreach (($relatedDocuments[$relatedType] ?? collect()) as $relatedDocument)
                                <a href="{{ route('documents.module.print', ['type' => $relatedType, 'id' => $relatedDocument->id]) }}" target="_blank" rel="noopener">{{ config('cmf.documents.' . $relatedType . '.code') }} saja · {{ $relatedDocument->document_number }}</a>
                            @endforeach
                        @endforeach
                        <a href="{{ route('documents.module.print', ['type' => $type, 'id' => $document->id, 'scope' => 'all']) }}" target="_blank" rel="noopener">CR dan semua turunannya</a>
                    </div>
                </details>
                <a class="secondary-action" href="{{ route('documents.module.export', [$type, $document->id]) }}"><svg class="button-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3v12m0 0 4-4m-4 4-4-4M5 17v3h14v-3"/></svg>Ekspor Excel</a>
            @else
                <a class="secondary-action" href="{{ route('documents.module.print', [$type, $document->id]) }}" target="_blank" rel="noopener"><svg class="button-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M7 8V4h10v4M7 17H5a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2m-10-3h10v6H7z"/></svg>Cetak / Simpan PDF</a>
            @endif
            <a class="primary-action" href="{{ route('documents.module.edit', [$type, $document->id]) }}"><svg class="button-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="m14 5 5 5M4 20l4.2-.9L19.5 7.8a2.1 2.1 0 0 0-3-3L5.2 16.1 4 20Z"/></svg>Ubah Dokumen</a>
            <form method="POST" action="{{ route('documents.module.destroy', [$type, $document->id]) }}" data-confirm-title="Hapus dokumen?" data-confirm-message="Dokumen {{ $document->document_number }} akan dihapus. Tindakan ini tidak bisa dibatalkan." data-confirm-action="Ya, hapus">@csrf @method('DELETE')<button class="danger-action" type="submit"><svg class="button-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M4.5 7h15M9 7V4.5h6V7m-8.5 0 .8 13h9.4l.8-13M10 10.5v6m4-6v6"/></svg>Hapus</button></form>
        </div>
    </div>
    @if ($errors->any()) <div class="cmf-alert cmf-alert-error" role="alert">{{ $errors->first() }}</div> @endif
    @if ($type === 'cr')
        <nav class="document-detail-tabs" role="tablist" aria-label="Dokumen CR dan turunannya" data-document-tabs>
            <button type="button" class="document-detail-tab is-active" role="tab" id="document-tab-cr" aria-controls="document-panel-cr" aria-selected="true" data-document-tab="cr">CR</button>
            @foreach ($relatedTabs as $relatedTab)
                <button type="button" class="document-detail-tab" role="tab" id="document-tab-{{ $relatedTab['type'] }}" aria-controls="document-panel-{{ $relatedTab['type'] }}" aria-selected="false" tabindex="-1" data-document-tab="{{ $relatedTab['type'] }}">
                    {{ $relatedTab['meta']['short_title'] }} <span>{{ $relatedTab['items']->count() }}</span>
                </button>
            @endforeach
        </nav>
        <section class="document-detail-panel is-active" role="tabpanel" id="document-panel-cr" aria-labelledby="document-tab-cr" data-document-panel="cr">
            @include('documents.partials.detail-card', ['meta' => $meta, 'document' => $document, 'type' => $type])
        </section>
        @foreach ($relatedTabs as $relatedTab)
            <section class="document-detail-panel" role="tabpanel" id="document-panel-{{ $relatedTab['type'] }}" aria-labelledby="document-tab-{{ $relatedTab['type'] }}" data-document-panel="{{ $relatedTab['type'] }}" hidden>
                @foreach ($relatedTab['items'] as $relatedDocument)
                    @include('documents.partials.detail-card', ['meta' => $relatedTab['meta'], 'document' => $relatedDocument, 'type' => $relatedTab['type']])
                @endforeach
            </section>
        @endforeach
    @else
        @include('documents.partials.detail-card', ['meta' => $meta, 'document' => $document, 'type' => $type])
    @endif
@endsection
