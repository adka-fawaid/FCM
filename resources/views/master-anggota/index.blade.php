@extends('layouts.app')

@section('title', 'Master Anggota')

@section('content')
    <div class="page-heading">
        <div>
            <p class="eyebrow">DATA REFERENSI</p>
            <h1>Master Anggota</h1>
            <p class="page-description">Data anggota diambil dan dikelola pada tabel mst_anggota yang sudah ada.</p>
        </div>
        <a class="primary-action" href="{{ route('members.create') }}">+ Tambah Anggota</a>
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
                            <td class="member-actions"><a class="table-link" href="{{ route('members.edit', $member->getKey()) }}">Ubah</a>
                                @if (!$member->status_hapus)
                                    <form method="POST" action="{{ route('members.destroy', $member->getKey()) }}" onsubmit="return confirm('Nonaktifkan anggota ini?')">@csrf @method('DELETE')<button class="table-danger-link" type="submit">Nonaktifkan</button></form>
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
