@extends('layouts.app')

@section('title', 'Master Anggota')

@section('content')
    <div class="page-heading">
        <div>
            <p class="eyebrow">DATA REFERENSI</p>
            <h1>Master Anggota</h1>
        </div>
        <button class="primary-action" type="button" data-open-member-add><svg class="button-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>Tambah Anggota</button>
    </div>
    @if (session('status')) <div class="cmf-alert" role="status">{{ session('status') }}</div> @endif
    @if ($errors->any()) <div class="cmf-alert cmf-alert-error" role="alert"><strong>Periksa kembali isian.</strong><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div> @endif

    <section class="document-list-card">
        <form class="document-filter" method="GET" action="{{ route('members.index') }}" data-auto-filter>
            <label class="filter-search"><span class="sr-only">Cari anggota</span><input type="search" name="q" value="{{ $search }}" placeholder="Cari NIK, nama, atau email"></label>
        </form>
        <div class="table-scroll">
            <table class="document-list-table">
                <thead><tr><th>NIK</th><th>Nama</th><th>Email</th><th>Role</th><th>Status Login</th><th>Aksi</th></tr></thead>
                <tbody>
                    @forelse ($members as $member)
                        <tr>
                            <td><strong>{{ $member->nik }}</strong></td><td>{{ $member->nama }}</td><td>{{ $member->email ?: '—' }}</td>
                            <td><span class="member-status">{{ $member->role === 'admin' ? 'Admin' : 'User' }}</span></td>
                            <td><span class="member-status{{ $member->status_hapus || $member->freeze ? ' is-inactive' : '' }}">{{ $member->status_hapus ? 'Dinonaktifkan' : ($member->freeze ? 'Dibekukan' : 'Aktif') }}</span></td>
                            <td class="member-actions table-actions">
                                <button class="icon-action" type="button" data-edit-member data-url="{{ route('members.update', $member->getKey()) }}" data-name="{{ $member->nama }}" data-active="{{ $member->status_hapus || $member->freeze ? '0' : '1' }}" data-role="{{ $member->role }}" aria-label="Ubah anggota {{ $member->nama }}" title="Ubah nama, role, atau status"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m14 5 5 5M4 20l4.2-.9L19.5 7.8a2.1 2.1 0 0 0-3-3L5.2 16.1 4 20Z"/></svg></button>
                            </td>
                        </tr>
                    @empty
                        <tr><td class="empty-list" colspan="6">Belum ada anggota yang cocok dengan pencarian.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($members->hasPages()) <div class="list-pagination">{{ $members->links() }}</div> @endif
    </section>

    <div class="member-modal" data-member-add-modal hidden><div class="member-modal-backdrop" data-close-member-modal></div><section class="member-modal-panel" role="dialog" aria-modal="true" aria-labelledby="member-add-title"><button class="member-modal-close" type="button" data-close-member-modal aria-label="Tutup">×</button><p class="eyebrow">MASTER ANGGOTA</p><h2 id="member-add-title">Tambah Anggota</h2><p class="page-description">Pilih anggota yang sudah terdaftar di mst_anggota.</p><form method="POST" action="{{ route('members.store') }}">@csrf<label class="cmf-field"><span>NIK - Nama</span><select name="id_anggota" required><option value="">Pilih anggota...</option>@foreach ($availableMembers as $person)<option value="{{ $person->id_anggota }}">{{ $person->nik }} - {{ $person->nama }}</option>@endforeach</select></label><div class="member-modal-actions"><button class="secondary-action" type="button" data-close-member-modal>Batal</button><button class="primary-action" type="submit">Aktifkan Anggota</button></div></form></section></div>
    <div class="member-modal" data-member-edit-modal hidden><div class="member-modal-backdrop" data-close-member-modal></div><section class="member-modal-panel" role="dialog" aria-modal="true" aria-labelledby="member-edit-title"><button class="member-modal-close" type="button" data-close-member-modal aria-label="Tutup">×</button><p class="eyebrow">MASTER ANGGOTA</p><h2 id="member-edit-title">Ubah Anggota</h2><form method="POST" data-member-edit-form>@csrf @method('PUT')<label class="cmf-field"><span>Nama</span><input type="text" name="nama" required maxlength="255"></label><label class="cmf-field"><span>Status Login</span><select name="aktif"><option value="1">Aktif</option><option value="0">Nonaktif</option></select></label><label class="cmf-field"><span>Role</span><select name="role"><option value="user">User</option><option value="admin">Admin</option></select></label><div class="member-modal-actions"><button class="secondary-action" type="button" data-close-member-modal>Batal</button><button class="primary-action" type="submit">Simpan Perubahan</button></div></form></section></div>
@endsection
