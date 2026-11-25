@extends('layouts.app')
@section('title', 'Daftar Dokumen')
@section('content')
    <div class="page-heading">
        <div><p class="eyebrow">ARSIP FORMULIR</p><h1>Daftar Dokumen</h1></div>
    </div>
    @if (session('status')) <div class="cmf-alert" role="status">{{ session('status') }}</div> @endif
    <section class="document-list-card">
        <form class="document-filter" method="GET" action="{{ route('documents.all') }}" data-auto-filter>
            <label class="filter-search"><span class="sr-only">Cari CR</span><input type="search" name="q" value="{{ $search }}" placeholder="Cari nomor CR atau ringkasan"></label>
            <label><span>Periode Bulan</span><input type="month" name="month" value="{{ $period }}" data-auto-filter-change></label>
        </form>
        <div class="table-scroll"><table class="document-list-table">
            <thead><tr><th>Nomor Dokumen</th><th>Jenis</th><th>Status</th><th>Referensi</th><th>Ringkasan</th><th>Dibuat</th><th>Aksi</th></tr></thead>
            <tbody>
            @forelse ($documents as $item)
                <tr>
                    <td><strong><a href="{{ route('documents.module.show', ['cr', $item->id]) }}">{{ $item->document_number }}</a></strong></td><td>CR</td>
                    <td><span class="member-status{{ $item->status === 'draft' ? ' is-inactive' : '' }}">{{ $item->status === 'draft' ? 'Draft' : 'Tersimpan' }}</span></td>
                    <td>{{ $item->related_document ?: '—' }}</td>
                    <td>{{ data_get($item->data, 'nama_aplikasi') ?: data_get($item->data, 'ringkasan') ?: data_get($item->data, 'pemohon') ?: '—' }}</td>
                    <td>{{ $item->created_at->format('d M Y') }}</td>
                    <td class="table-actions">
                        @php $relatedItems = $relatedByCr[$item->id] ?? []; @endphp
                        <details class="document-export-menu">
                            <summary class="icon-action" aria-label="Cetak dokumen {{ $item->document_number }}" title="Cetak dokumen"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 8V4h10v4M7 17H5a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2m-10-3h10v6H7z"/></svg></summary>
                            <div class="document-export-options">
                                <a href="{{ route('documents.module.print', ['type' => 'cr', 'id' => $item->id]) }}" target="_blank" rel="noopener">CR saja</a>
                                @foreach (config('cmf.workflow_order', []) as $relatedType)
                                    @foreach (($relatedItems[$relatedType] ?? collect()) as $relatedDocument)
                                        <a href="{{ route('documents.module.print', ['type' => $relatedType, 'id' => $relatedDocument->id]) }}" target="_blank" rel="noopener">{{ config('cmf.documents.' . $relatedType . '.code') }} saja</a>
                                    @endforeach
                                @endforeach
                                <a href="{{ route('documents.module.print', ['type' => 'cr', 'id' => $item->id, 'scope' => 'all']) }}" target="_blank" rel="noopener">CR dan semua turunannya</a>
                            </div>
                        </details>
                        <a class="icon-action" href="{{ route('documents.module.show', ['cr', $item->id]) }}" aria-label="Lihat rangkaian {{ $item->document_number }}" title="Lihat seluruh dokumen"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2.5 12s3.4-6 9.5-6 9.5 6 9.5 6-3.4 6-9.5 6-9.5-6-9.5-6Z"/><circle cx="12" cy="12" r="2.6"/></svg></a>
                        <a class="icon-action" href="{{ route('documents.module.edit', ['cr', $item->id]) }}" aria-label="Ubah {{ $item->document_number }}" title="Ubah CR"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m14 5 5 5M4 20l4.2-.9L19.5 7.8a2.1 2.1 0 0 0-3-3L5.2 16.1 4 20Z"/></svg></a>
                        <form method="POST" action="{{ route('documents.module.destroy', ['cr', $item->id]) }}" data-confirm-title="Hapus CR?" data-confirm-message="CR hanya bisa dihapus setelah semua dokumen turunannya dihapus." data-confirm-action="Ya, hapus">@csrf @method('DELETE')<button class="icon-action icon-action-danger" type="submit" aria-label="Hapus {{ $item->document_number }}" title="Hapus CR"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4.5 7h15M9 7V4.5h6V7m-8.5 0 .8 13h9.4l.8-13M10 10.5v6m4-6v6"/></svg></button></form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="empty-list">Tidak ada dokumen yang cocok dengan filter.</td></tr>
            @endforelse
            </tbody>
        </table></div>
        @if ($documents->hasPages()) <div class="list-pagination">{{ $documents->links() }}</div> @endif
    </section>
@endsection
