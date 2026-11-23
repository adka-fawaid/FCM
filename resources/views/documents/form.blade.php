@extends('layouts.app')
@section('title', (($document && $document->status !== 'draft') ? 'Ubah ' : 'Buat ') . $meta['short_title'])
@section('content')
    @include('documents.partials.workflow-steps', ['type' => $type, 'document' => $document])
    @if (session('status')) <div class="cmf-alert" role="status">{{ session('status') }}</div> @endif
    <div class="page-heading document-form-heading">
        <div>
            <h1>{{ ($document && $document->status !== 'draft') ? 'Ubah ' : '' }}{{ $meta['short_title'] }}</h1>
        </div>
        <label class="document-number-chip">
            <span>Nomor Dokumen</span>
            <input type="text" readonly aria-readonly="true" value="{{ $displayDocumentNumber }}">
        </label>
    </div>
    @if ($errors->any())
        <div class="cmf-alert cmf-alert-error" role="alert">
            <strong>Periksa kembali isian berikut.</strong>
            <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif
    <form class="cmf-form-card" data-cmf-form data-cmf-type="{{ $type }}" data-cmf-document-id="{{ $document ? $document->id : '' }}" method="POST" action="{{ $document ? route('documents.module.update', [$type, $document->id]) : route('documents.module.store', $type) }}">
        @csrf
        @if ($document) @method('PUT') @endif
        @if ($crContextId)<input type="hidden" name="cr_id" value="{{ $crContextId }}">@endif
        <input type="hidden" name="save_action" value="">
        <input type="hidden" name="navigate_to" value="">
        <nav class="form-tabs" aria-label="Bagian formulir" data-form-tabs>
            @foreach ($meta['sections'] as $index => $section)
                <button class="form-tab{{ $index === 0 ? ' is-active' : '' }}" type="button" data-tab="{{ $index }}" aria-selected="{{ $index === 0 ? 'true' : 'false' }}">
                    <span class="form-tab-number">{{ $index + 1 }}</span>
                    <span>{{ $section['title'] }}</span>
                </button>
            @endforeach
        </nav>
        <div class="form-progress-row">
            <span data-form-progress>Bagian 1 dari {{ count($meta['sections']) }}</span>
            <div class="form-progress-track"><span data-form-progress-bar></span></div>
        </div>
        @foreach ($meta['sections'] as $index => $section)
            <section class="form-tab-panel{{ $index === 0 ? ' is-active' : '' }}" data-panel="{{ $index }}" aria-label="{{ $section['title'] }}" {{ $index === 0 ? '' : 'hidden' }}>
                <div class="form-section-heading">
                    <span>Bagian {{ $index + 1 }}</span>
                    <h2>{{ $section['title'] }}</h2>
                </div>
                <div class="cmf-fields-grid">
                    @foreach ($section['fields'] as $field)
                        @include('documents.partials.field', ['field' => $field, 'documentData' => $documentData])
                    @endforeach
                </div>
            </section>
        @endforeach
        <div class="form-navigation">
            <button class="secondary-action form-button-previous" type="button" data-previous disabled><svg class="button-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="m14.5 18-6-6 6-6"/></svg>Sebelumnya</button>
            <div class="form-navigation-right">
                <a class="cancel-action form-button-cancel" href="{{ route('documents.module.index', $type) }}"><svg class="button-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="m18 6-12 12M6 6l12 12"/></svg>Batal</a>
                <button class="secondary-action form-button-next" type="button" data-next>Bagian Berikutnya<svg class="button-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="m9.5 6 6 6-6 6"/></svg></button>
                @php $workflowOrder = config('cmf.workflow_order'); $workflowIndex = array_search($type, $workflowOrder, true); $nextWorkflowType = $workflowOrder[$workflowIndex + 1] ?? null; @endphp
                @if ($nextWorkflowType)
                    <button class="secondary-action form-button-continue" type="submit" name="continue_to" value="{{ $nextWorkflowType }}"><svg class="button-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12.5 9.5 17 19 7.5"/></svg>Simpan &amp; Lanjut</button>
                @endif
                @if (!$document || $document->status === 'draft')
                    <button class="secondary-action form-button-draft" type="submit" name="save_action" value="draft"><svg class="button-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 4h12l3 3v13H4V4h1Zm3 0v6h8V4m-8 16v-7h8v7"/></svg>Simpan Draft</button>
                @endif
                <button class="primary-action {{ $document && $document->status !== 'draft' ? 'form-button-save-changes' : 'form-button-save' }}" type="submit" name="save_action" value="complete"><svg class="button-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 4h12l3 3v13H4V4h1Zm3 0v6h8V4m-8 16v-7h8v7"/></svg>{{ ($document && $document->status !== 'draft') ? 'Simpan Perubahan' : 'Simpan Dokumen' }}</button>
            </div>
        </div>
    </form>
@endsection
