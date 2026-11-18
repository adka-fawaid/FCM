@extends('layouts.app')

@section('title', 'Detail Anggota')

@section('content')
    <div class="page-heading">
        <div>
            <a class="back-link" href="{{ route('members.index') }}">Master Anggota</a>
            <p class="eyebrow">DATA REFERENSI</p>
            <h1>Detail Anggota</h1>
            <p class="page-description">Informasi akun anggota.</p>
        </div>
        <a class="primary-action" href="{{ route('members.edit', $member->getKey()) }}"><svg class="button-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="m14 5 5 5M4 20l4.2-.9L19.5 7.8a2.1 2.1 0 0 0-3-3L5.2 16.1 4 20Z"/></svg>Ubah Anggota</a>
    </div>

    <section class="document-detail-card member-detail-card">
        <div class="document-detail-meta">
            <div><span>NIK</span><strong>{{ $member->nik }}</strong></div>
            <div><span>Nama</span><strong>{{ $member->nama }}</strong></div>
            <div><span>Email</span><strong>{{ $member->email ?: '—' }}</strong></div>
            <div><span>Jenis Kelamin</span><strong>{{ (string) $member->jenis_kelamin === '1' ? 'Laki-laki' : ((string) $member->jenis_kelamin === '2' ? 'Perempuan' : '—') }}</strong></div>
            <div><span>Status Login</span><strong>{{ $member->status_hapus ? 'Dinonaktifkan' : ($member->freeze ? 'Dibekukan' : 'Aktif') }}</strong></div>
        </div>
    </section>
@endsection
