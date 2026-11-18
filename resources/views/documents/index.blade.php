@extends('layouts.app')

@section('title', $meta['short_title'])

@section('content')
    <div class="page-heading">
        <div>
            <p class="eyebrow">{{ $meta['code'] }} · DOKUMEN</p>
            <h1>{{ $meta['title'] }}</h1>
            <p class="page-description">{{ $meta['description'] }}</p>
        </div>
        <a class="primary-action" href="{{ route('documents.module.create', $type) }}">+ Buat Dokumen</a>
    </div>

    @if (session('status'))
        <div class="cmf-alert" role="status">{{ session('status') }}</div>
    @endif

    <section class="document-list-card">
        <form class="document-filter" method="GET" action="{{ route('documents.module.index', $type) }}">
            <label class="filter-search">
                <span class="sr-only">Cari dokumen</span>
                <input type="search" name="q" value="{{ $search }}" placeholder="Cari nomor, aplikasi, atau penanggung jawab">
            </label>
            <label><span>Dari</span><input type="date" name="from" value="{{ request('from') }}"></label>
            <label><span>Sampai</span><input type="date" name="to" value="{{ request('to') }}"></label>
            <button class="secondary-action" type="submit">Terapkan</button>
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
                        <td><a class="table-link" href="{{ route('documents.module.show', [$type, $item->id]) }}">Buka</a></td>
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
