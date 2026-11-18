@extends('layouts.app')

@section('title', 'Dokumen Perubahan')

@section('content')
    <div class="page-heading">
        <div>
            <p class="eyebrow">PENGELOLAAN DOKUMEN</p>
            <h1>Dokumen Perubahan</h1>
            <p class="page-description">Pilih jenis formulir. Setiap dokumen dapat dibuat secara mandiri.</p>
        </div>
    </div>

    <div class="document-module-grid">
        @foreach ($documents as $type => $item)
            <a class="document-module-card" href="{{ route('documents.module.index', $type) }}">
                <span class="document-module-code">{{ $item['code'] }}</span>
                <div class="document-module-copy">
                    <h2>{{ $item['short_title'] }}</h2>
                    <p>{{ $item['description'] }}</p>
                    <span>Lihat dokumen <span aria-hidden="true">→</span></span>
                </div>
            </a>
        @endforeach
    </div>
@endsection
