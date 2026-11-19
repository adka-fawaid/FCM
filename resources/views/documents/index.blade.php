@extends('layouts.app')

@section('title', $meta['short_title'])

@section('content')
    <a class="back-link document-list-back" href="{{ route('documents.all') }}" data-history-back><svg class="button-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="m14.5 18-6-6 6-6M9 12h11"/></svg>Kembali</a>
    <div class="page-heading">
        <div>
            <p class="eyebrow">{{ $meta['code'] }} · DOKUMEN</p>
            <h1>{{ $meta['title'] }}</h1>
            <p class="page-description">{{ $meta['description'] }}</p>
        </div>
        <a class="primary-action" href="{{ route('documents.module.create', $type) }}"><svg class="button-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>Buat Dokumen</a>
    </div>

    @if (session('status'))
        <div class="cmf-alert" role="status">{{ session('status') }}</div>
    @endif

    <section class="document-list-card">
        <form class="document-filter" method="GET" action="{{ route('documents.module.index', $type) }}" data-auto-filter>
            <label class="filter-search">
                <span class="sr-only">Cari dokumen</span>
                <input type="search" name="q" value="{{ $search }}" placeholder="Cari nomor, aplikasi, atau penanggung jawab">
            </label>
            <label><span>Periode Bulan</span><input type="month" name="month" value="{{ $period }}"></label>
        </form>

        <div class="table-scroll">
            <table class="document-list-table">
                <thead><tr><th>Nomor Dokumen</th><th>Status</th><th>Referensi</th><th>Ringkasan</th><th>Dibuat</th><th>Aksi</th></tr></thead>
                <tbody>
                @forelse ($documents as $item)
                    <tr>
                        <td><strong>{{ $item->document_number }}</strong></td>
                        <td><span class="member-status{{ $item->status === 'draft' ? ' is-inactive' : '' }}">{{ $item->status === 'draft' ? 'Draft' : 'Tersimpan' }}</span></td>
                        <td>{{ $item->related_document ?: '—' }}</td>
                        <td>{{ data_get($item->data, 'nama_aplikasi') ?: data_get($item->data, 'ringkasan') ?: data_get($item->data, 'pemohon') ?: '—' }}</td>
                        <td>{{ $item->created_at->format('d M Y') }}</td>
                        <td class="table-actions">
                            <a class="icon-action" href="{{ route('documents.module.show', [$type, $item->id]) }}" aria-label="Lihat dokumen {{ $item->document_number }}" title="Lihat">
                                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2.5 12s3.4-6 9.5-6 9.5 6 9.5 6-3.4 6-9.5 6-9.5-6-9.5-6Z"/><circle cx="12" cy="12" r="2.6"/></svg>
                            </a>
                            <a class="icon-action" href="{{ route('documents.module.edit', [$type, $item->id]) }}" aria-label="Ubah dokumen {{ $item->document_number }}" title="Ubah">
                                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m14 5 5 5M4 20l4.2-.9L19.5 7.8a2.1 2.1 0 0 0-3-3L5.2 16.1 4 20Z"/></svg>
                            </a>
                            <form method="POST" action="{{ route('documents.module.destroy', [$type, $item->id]) }}" data-confirm-title="Hapus dokumen?" data-confirm-message="Dokumen {{ $item->document_number }} akan dihapus. Tindakan ini tidak bisa dibatalkan." data-confirm-action="Ya, hapus">
                                @csrf @method('DELETE')
                                <button class="icon-action icon-action-danger" type="submit" aria-label="Hapus dokumen {{ $item->document_number }}" title="Hapus">
                                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4.5 7h15M9 7V4.5h6V7m-8.5 0 .8 13h9.4l.8-13M10 10.5v6m4-6v6"/></svg>
                                </button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="empty-list">Belum ada dokumen {{ $meta['short_title'] }}.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>

        @if ($documents->hasPages())
            <div class="list-pagination">{{ $documents->links() }}</div>
        @endif
    </section>
@endsection
