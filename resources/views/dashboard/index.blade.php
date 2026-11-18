@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
    <div class="page-heading">
        <div>
            <p class="eyebrow">RUANG KERJA</p>
            <h1>Dashboard</h1>
            <p class="page-description">Pusat pengelolaan dokumen manajemen perubahan TI.</p>
        </div>
        <span class="environment-badge"><span></span>Internal TI</span>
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

    <section class="summary-grid" aria-label="Ringkasan aplikasi">
        <article class="summary-card"><span class="summary-icon summary-icon-doc">▤</span><div><span>Total Dokumen</span><strong>{{ number_format($totalDocuments, 0, ',', '.') }}</strong></div></article>
        <article class="summary-card"><span class="summary-icon summary-icon-members">♙</span><div><span>Anggota Aktif</span><strong>{{ number_format($activeMembers, 0, ',', '.') }}</strong></div></article>
        <article class="summary-card"><span class="summary-icon summary-icon-forms">▦</span><div><span>Jenis Formulir</span><strong>{{ count(config('cmf.documents')) }}</strong></div></article>
    </section>

    <section class="module-section" aria-labelledby="modules-title">
        <div class="section-heading">
            <div>
                <p class="eyebrow">ALUR DOKUMENTASI</p>
                <h2 id="modules-title">Modul Change Management</h2>
            </div>
            <span class="section-note">Dokumen dapat dibuat secara independen</span>
        </div>

        <div class="module-grid">
            <a class="module-card module-card-link" href="{{ route('documents.module.index', 'cr') }}">
                <span class="module-code code-blue">CR</span>
                <div><h3>Change Request</h3><p>Permintaan perubahan sistem atau aplikasi.</p></div>
                <span class="module-state">Buka dokumen →</span>
            </a>
            <a class="module-card module-card-link" href="{{ route('documents.module.index', 'cia') }}">
                <span class="module-code code-violet">CIA</span>
                <div><h3>Change Impact Analysis</h3><p>Analisis dampak dan risiko perubahan.</p></div>
                <span class="module-state">Buka dokumen →</span>
            </a>
            <a class="module-card module-card-link" href="{{ route('documents.module.index', 'vld') }}">
                <span class="module-code code-teal">VLD</span>
                <div><h3>Form Validation</h3><p>Validasi kesiapan sebelum implementasi.</p></div>
                <span class="module-state">Buka dokumen →</span>
            </a>
            <a class="module-card module-card-link" href="{{ route('documents.module.index', 'uat') }}">
                <span class="module-code code-amber">UAT</span>
                <div><h3>User Acceptance Test</h3><p>Penerimaan perubahan oleh pengguna.</p></div>
                <span class="module-state">Buka dokumen →</span>
            </a>
            <a class="module-card module-card-link" href="{{ route('documents.module.index', 'dpr') }}">
                <span class="module-code code-green">DPR</span>
                <div><h3>Deployment Plan &amp; Result</h3><p>Rencana dan hasil deployment.</p></div>
                <span class="module-state">Buka dokumen →</span>
            </a>
            <a class="module-card module-card-link" href="{{ route('documents.module.index', 'rb') }}">
                <span class="module-code code-red">RB</span>
                <div><h3>Rollback Plan</h3><p>Rencana pemulihan jika deployment gagal.</p></div>
                <span class="module-state">Buka dokumen →</span>
            </a>
            <a class="module-card module-card-link" href="{{ route('documents.module.index', 'barb') }}">
                <span class="module-code code-slate">BARB</span>
                <div><h3>Rollback Acceptance</h3><p>Berita acara penyelesaian rollback.</p></div>
                <span class="module-state">Buka dokumen →</span>
            </a>
        </div>
    </section>

    <section class="recent-section" aria-labelledby="recent-title">
        <div class="section-heading"><div><p class="eyebrow">AKTIVITAS</p><h2 id="recent-title">Dokumen Terbaru</h2></div><a href="{{ route('documents.home') }}" class="table-link">Semua dokumen →</a></div>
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
