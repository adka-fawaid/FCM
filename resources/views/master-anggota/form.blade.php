@extends('layouts.app')

@section('title', $member ? 'Ubah Anggota' : 'Tambah Anggota')

@section('content')
    <div class="page-heading">
        <div><a class="back-link" href="{{ route('members.index') }}">Master Anggota</a><p class="eyebrow">DATA REFERENSI</p><h1>{{ $member ? 'Ubah Anggota' : 'Tambah Anggota' }}</h1><p class="page-description">Perubahan disimpan ke tabel mst_anggota.</p></div>
    </div>
    @if ($errors->any()) <div class="cmf-alert cmf-alert-error" role="alert"><strong>Periksa kembali isian berikut.</strong><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div> @endif

    <form class="member-form-card" method="POST" action="{{ $member ? route('members.update', $member->getKey()) : route('members.store') }}">
        @csrf
        @if ($member) @method('PUT') @endif
        <div class="member-form-grid">
            <label class="cmf-field"><span>NIK</span><input type="text" name="nik" required maxlength="30" value="{{ old('nik', $member->nik ?? '') }}"></label>
            <label class="cmf-field"><span>Nama</span><input type="text" name="nama" required value="{{ old('nama', $member->nama ?? '') }}"></label>
            <label class="cmf-field"><span>Jenis Kelamin</span><select name="jenis_kelamin"><option value="">Pilih...</option><option value="1" @selected(old('jenis_kelamin', $member->jenis_kelamin ?? '') == '1')>Laki-laki</option><option value="2" @selected(old('jenis_kelamin', $member->jenis_kelamin ?? '') == '2')>Perempuan</option></select></label>
            <label class="cmf-field"><span>Email</span><input type="email" name="email" value="{{ old('email', $member->email ?? '') }}"></label>
            <label class="cmf-field"><span>Password {{ $member ? '(isi hanya jika ingin mengganti)' : '' }}</span><input type="password" name="password" {{ $member ? '' : 'required' }} autocomplete="new-password"></label>
            <div class="member-account-flags">
                <label class="choice-option"><input type="checkbox" name="freeze" value="1" @checked(old('freeze', $member->freeze ?? false))><span>Bekukan akses login</span></label>
                @if ($member)<label class="choice-option"><input type="checkbox" name="status_hapus" value="1" @checked(old('status_hapus', $member->status_hapus))><span>Nonaktifkan anggota</span></label>@endif
            </div>
        </div>
        <div class="member-form-actions"><a class="cancel-action" href="{{ route('members.index') }}">Batal</a><button class="primary-action" type="submit">{{ $member ? 'Simpan Perubahan' : 'Tambah Anggota' }}</button></div>
    </form>
@endsection
