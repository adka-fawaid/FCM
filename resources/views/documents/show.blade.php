@extends('layouts.app')

@section('title', $document->document_number)

@section('content')
    @if (session('status')) <div class="cmf-alert" role="status">{{ session('status') }}</div> @endif
    <div class="page-heading document-form-heading">
        <div>
            <a class="back-link" href="{{ route('documents.module.index', $type) }}">Daftar {{ $meta['short_title'] }}</a>
            <p class="eyebrow">{{ $meta['code'] }} · DETAIL DOKUMEN</p>
            <h1>{{ $meta['title'] }}</h1>
            <p class="page-description">{{ $document->document_number }}</p>
        </div>
        <div class="document-actions">
            <button class="secondary-action" type="button" onclick="window.print()">Cetak / Simpan PDF</button>
            <a class="primary-action" href="{{ route('documents.module.edit', [$type, $document->id]) }}">Ubah Dokumen</a>
            <form method="POST" action="{{ route('documents.module.destroy', [$type, $document->id]) }}" data-confirm-title="Hapus dokumen?" data-confirm-message="Dokumen {{ $document->document_number }} akan dihapus. Tindakan ini tidak bisa dibatalkan." data-confirm-action="Ya, hapus">@csrf @method('DELETE')<button class="danger-action" type="submit">Hapus</button></form>
        </div>
    </div>

    <article class="document-detail-card">
        <div class="document-detail-meta"><div><span>Nomor Dokumen</span><strong>{{ $document->document_number }}</strong></div><div><span>Status</span><strong>{{ $document->status === 'draft' ? 'Draft' : 'Tersimpan' }}</strong></div><div><span>Referensi</span><strong>{{ $document->related_document ?: '—' }}</strong></div><div><span>Dibuat</span><strong>{{ $document->created_at->format('d/m/Y H:i') }}</strong></div></div>
        @foreach ($meta['sections'] as $section)
            <section class="document-detail-section">
                <h2>{{ $section['title'] }}</h2>
                <div class="document-values-grid">
                    @foreach ($section['fields'] as $field)
                        @include('documents.partials.value', ['field' => $field])
                    @endforeach
                </div>
            </section>
        @endforeach
    </article>
@endsection
