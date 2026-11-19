@php
    $workflowOrder = config('cmf.workflow_order');
    $workflowIndex = array_search($type, $workflowOrder, true);
@endphp
<section class="entry-workflow" aria-labelledby="entry-workflow-title">
    <p class="eyebrow">PENGISIAN FORMULIR PERUBAHAN</p>
    <p class="entry-workflow-subtitle">Langkah {{ $workflowIndex + 1 }} dari {{ count($workflowOrder) }} · {{ config('cmf.documents.' . $type . '.title') }}</p>
    <nav class="workflow-stepper" aria-label="Langkah Entry Form">
        @foreach ($workflowOrder as $index => $stepType)
            @php
                $stepMeta = config('cmf.documents.' . $stepType);
                $isCurrent = $stepType === $type;
                $contextId = $type === 'cr' && $document ? $document->id : ($crContextId ?? null);
                $stepParameters = ['type' => $stepType];
                if ($contextId) $stepParameters['cr_id'] = $contextId;
                $stepUrl = $document && $isCurrent
                    ? route('documents.module.edit', ['type' => $stepType, 'id' => $document->id] + ($contextId ? ['cr_id' => $contextId] : []))
                    : route('documents.module.create', $stepParameters);
            @endphp
            <a class="workflow-step{{ $isCurrent ? ' is-current' : '' }}" href="{{ $stepUrl }}" data-workflow-step data-cmf-step-link data-cmf-step-target="{{ $stepType }}">
                <span class="workflow-step-top"><span class="workflow-step-number">{{ $index + 1 }}</span><span class="workflow-step-line"></span></span>
                <strong>{{ $stepMeta['short_title'] }}</strong>
                <small>{{ $isCurrent ? 'Sedang diisi' : 'Bisa dilewati' }}</small>
            </a>
        @endforeach
    </nav>
</section>
