@extends('layouts.app')
@section('title', 'Dashboard')
@section('content')
    <div class="page-heading">
        <div>
            <p class="eyebrow">RUANG KERJA</p>
            <h1>Dashboard</h1>
        </div>
    </div>
    <section class="welcome-panel" aria-labelledby="welcome-title">
        <div class="welcome-panel-copy">
            <p class="welcome-panel-kicker">CHANGE MANAGEMENT FORM</p>
            <h2 id="welcome-title">Selamat datang, {{ auth()->user()->nama }}</h2>
            <p>Kelola dokumentasi perubahan sistem dan aplikasi dalam satu tempat.</p>
        </div>
        <div class="welcome-panel-art" aria-hidden="true">
            <span class="art-ring art-ring-one"></span>
            <span class="art-ring art-ring-two"></span>
            <span class="art-sheet"><i></i><i></i><i></i></span>
        </div>
    </section>
    <section class="summary-grid dashboard-card-grid" aria-label="Jumlah dokumen per jenis">
        <article class="summary-card"><span class="summary-icon summary-icon-doc" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><path d="M6 3.75h8l4 4v12.5H6a2 2 0 0 1-2-2v-12.5a2 2 0 0 1 2-2Z"/><path d="M14 3.75v4h4M8 12h8M8 15.5h8"/></svg></span><div><span>Total Dokumen</span><strong>{{ number_format($totalDocuments, 0, ',', '.') }}</strong></div></article>
    @foreach (config('cmf.documents') as $moduleType => $module)
        <article class="summary-card module-summary-card">
            <span class="module-code">{{ $module['code'] }}</span>
            <div><span>{{ $module['short_title'] }}</span><strong>{{ number_format($documentCounts[$moduleType] ?? 0, 0, ',', '.') }}</strong></div>
            <a class="module-summary-link" href="{{ route('documents.module.index', $moduleType) }}" aria-label="Buka {{ $module['short_title'] }}"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14m-6-6 6 6-6 6"/></svg></a>
        </article>
    @endforeach
    </section>
    <section class="recent-section" aria-labelledby="recent-title">
        <div class="section-heading"><div><p class="eyebrow">AKTIVITAS</p><h2 id="recent-title">Dokumen Terbaru</h2></div><a href="{{ route('documents.all') }}" class="table-link">Semua dokumen →</a></div>
        <div class="document-list-card table-scroll">
            <table class="document-list-table">
                <thead><tr><th>Nomor Dokumen</th><th>Jenis</th><th>Ringkasan</th><th>Tanggal dibuat</th><th></th></tr></thead>
                <tbody>
                    @forelse ($recentDocuments as $document)
                        <tr><td><strong>{{ $document->document_number }}</strong></td><td>{{ $document->module_title }}</td><td>{{ data_get($document->data, 'nama_aplikasi') ?: data_get($document->data, 'ringkasan') ?: '—' }}</td><td>{{ $document->created_at->format('d M Y') }}</td><td><a class="table-link" href="{{ route('documents.module.show', [$document->module_type, $document->id]) }}">Buka</a></td></tr>
                    @empty
                        <tr><td colspan="5" class="empty-list">Belum ada dokumen yang dibuat.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
    <footer class="dashboard-footer">PHAPROS · Sistem Informasi Change Management Form</footer>
@endsection
