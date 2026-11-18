@extends('layouts.app')

@section('title', 'Master Anggota')

@section('content')
    <div class="page-heading">
        <div>
            <p class="eyebrow">DATA REFERENSI</p>
            <h1>Master Anggota</h1>
            <p class="page-description">Data anggota diambil dan dikelola pada tabel mst_anggota yang sudah ada.</p>
        </div>
        <a class="primary-action" href="{{ route('members.create') }}"><svg class="button-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>Tambah Anggota</a>
    </div>
    @if (session('status')) <div class="cmf-alert" role="status">{{ session('status') }}</div> @endif

    <section class="document-list-card">
        <form class="document-filter" method="GET" action="{{ route('members.index') }}">
            <label class="filter-search"><span class="sr-only">Cari anggota</span><input type="search" name="q" value="{{ $search }}" placeholder="Cari NIK, nama, atau email"></label>
            <button class="secondary-action" type="submit">Cari</button>
        </form>
        <div class="table-scroll">
            <table class="document-list-table">
                <thead><tr><th>NIK</th><th>Nama</th><th>Email</th><th>Status Login</th><th>Aksi</th></tr></thead>
                <tbody>
                    @forelse ($members as $member)
                        <tr>
                            <td><strong>{{ $member->nik }}</strong></td><td>{{ $member->nama }}</td><td>{{ $member->email ?: '—' }}</td>
                            <td><span class="member-status{{ $member->status_hapus || $member->freeze ? ' is-inactive' : '' }}">{{ $member->status_hapus ? 'Dinonaktifkan' : ($member->freeze ? 'Dibekukan' : 'Aktif') }}</span></td>
                            <td class="member-actions table-actions">
                                <a class="icon-action" href="{{ route('members.show', $member->getKey()) }}" aria-label="Lihat anggota {{ $member->nama }}" title="Lihat"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2.5 12s3.4-6 9.5-6 9.5 6 9.5 6-3.4 6-9.5 6-9.5-6-9.5-6Z"/><circle cx="12" cy="12" r="2.6"/></svg></a>
                                <a class="icon-action" href="{{ route('members.edit', $member->getKey()) }}" aria-label="Ubah anggota {{ $member->nama }}" title="Ubah"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m14 5 5 5M4 20l4.2-.9L19.5 7.8a2.1 2.1 0 0 0-3-3L5.2 16.1 4 20Z"/></svg></a>
                                @if (!$member->status_hapus)
                                    <form method="POST" action="{{ route('members.destroy', $member->getKey()) }}" data-confirm-title="Nonaktifkan anggota?" data-confirm-message="Akun {{ $member->nama }} tidak akan bisa digunakan untuk login." data-confirm-action="Ya, nonaktifkan">@csrf @method('DELETE')<button class="icon-action icon-action-danger" type="submit" aria-label="Nonaktifkan anggota {{ $member->nama }}" title="Nonaktifkan"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4.5 7h15M9 7V4.5h6V7m-8.5 0 .8 13h9.4l.8-13M10 10.5v6m4-6v6"/></svg></button></form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td class="empty-list" colspan="5">Belum ada anggota yang cocok dengan pencarian.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($members->hasPages()) <div class="list-pagination">{{ $members->links() }}</div> @endif
    </section>
@endsection
