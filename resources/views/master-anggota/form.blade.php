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
            <label class="cmf-field"><span>Jenis Kelamin</span><select name="jenis_kelamin"><option value="">Pilih...</option><option value="1" {{ old('jenis_kelamin', $member->jenis_kelamin ?? '') == '1' ? 'selected' : '' }}>Laki-laki</option><option value="2" {{ old('jenis_kelamin', $member->jenis_kelamin ?? '') == '2' ? 'selected' : '' }}>Perempuan</option></select></label>
            <label class="cmf-field"><span>Email</span><input type="email" name="email" value="{{ old('email', $member->email ?? '') }}"></label>
            <label class="cmf-field"><span>Password {{ $member ? '(isi hanya jika ingin mengganti)' : '' }}</span><input type="password" name="password" {{ $member ? '' : 'required' }} autocomplete="new-password"></label>
            <div class="member-account-flags">
                <label class="choice-option"><input type="checkbox" name="freeze" value="1" {{ old('freeze', $member->freeze ?? false) ? 'checked' : '' }}><span>Bekukan akses login</span></label>
                @if ($member)<label class="choice-option"><input type="checkbox" name="status_hapus" value="1" {{ old('status_hapus', $member->status_hapus) ? 'checked' : '' }}><span>Nonaktifkan anggota</span></label>@endif
            </div>
        </div>
        <div class="member-form-actions"><a class="cancel-action" href="{{ route('members.index') }}"><svg class="button-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="m18 6-12 12M6 6l12 12"/></svg>Batal</a><button class="primary-action" type="submit"><svg class="button-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 4h12l3 3v13H4V4h1Zm3 0v6h8V4m-8 16v-7h8v7"/></svg>{{ $member ? 'Simpan Perubahan' : 'Tambah Anggota' }}</button></div>
    </form>
@endsection
