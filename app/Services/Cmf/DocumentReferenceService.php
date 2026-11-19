<?php

namespace App\Services\Cmf;

use Illuminate\Validation\ValidationException;

class DocumentReferenceService
{
    public function formOptions($type, $document, array $references = [])
    {
        if ($type === 'cr') {
            return [];
        }

        $catalog = config('cmf.documents');
        $currentData = $document && is_array($document->data) ? $document->data : [];
        $currentCrNumber = $references['nomor_rfc']
            ?: ($currentData['nomor_rfc'] ?? ($document ? $document->related_document : null));
        $usedCrNumbers = $this->usedCrNumbers($type, $document);
        $crOptions = [];

        foreach ($catalog['cr']['model']::query()->orderByDesc('created_at')->get() as $cr) {
            if (isset($usedCrNumbers[$cr->document_number]) && $cr->document_number !== $currentCrNumber) {
                continue;
            }

            $crOptions[] = [
                'value' => $cr->document_number,
                'label' => $cr->document_number,
            ];
        }

        $options = ['nomor_rfc' => $crOptions];

        if ($type === 'rb') {
            $options['nomor_deployment'] = $this->childOptions('dpr', 'rb', 'nomor_deployment', $document, $references['nomor_deployment'] ?? null);
        }

        if ($type === 'barb') {
            $options['nomor_rollback'] = $this->childOptions('rb', 'barb', 'nomor_rollback', $document, $references['nomor_rollback'] ?? null);
        }

        return $options;
    }

    public function validateSelection($type, array $data, $document = null, $allowIncomplete = false)
    {
        if ($type === 'cr') {
            return;
        }

        $catalog = config('cmf.documents');
        $crNumber = trim((string) ($data['nomor_rfc'] ?? ''));

        if ($crNumber === '') {
            if ($allowIncomplete) {
                return;
            }

            throw ValidationException::withMessages([
                'data.nomor_rfc' => 'Pilih nomor CR terkait terlebih dahulu.',
            ]);
        }

        $cr = $catalog['cr']['model']::query()
            ->where('document_number', $crNumber)
            ->lockForUpdate()
            ->first();

        if (!$cr) {
            throw ValidationException::withMessages([
                'data.nomor_rfc' => 'Nomor CR yang dipilih tidak ditemukan.',
            ]);
        }

        if ($this->referenceIsUsedByType($type, $crNumber, $document)) {
            throw ValidationException::withMessages([
                'data.nomor_rfc' => 'CR ini sudah memiliki dokumen ' . $catalog[$type]['short_title'] . '.',
            ]);
        }

        if ($type === 'rb') {
            $this->validateChildSelection($data, 'nomor_deployment', 'dpr', 'rb', $document, $crNumber, $allowIncomplete);
        }

        if ($type === 'barb') {
            $this->validateChildSelection($data, 'nomor_rollback', 'rb', 'barb', $document, $crNumber, $allowIncomplete);
        }
    }

    public function relatedDocuments($crNumber)
    {
        $related = [];
        $catalog = config('cmf.documents');

        foreach (config('cmf.workflow_order', []) as $type) {
            if ($type === 'cr' || !isset($catalog[$type])) {
                continue;
            }

            $related[$type] = $catalog[$type]['model']::query()
                ->where(function ($query) use ($crNumber) {
                    $query->where('related_document', $crNumber)
                        ->orWhere('data->nomor_rfc', $crNumber);
                })
                ->orderBy('created_at')
                ->get();
        }

        return $related;
    }

    public function selectedReferences($type, $document, $request)
    {
        $catalog = config('cmf.documents');
        $data = $document && is_array($document->data) ? $document->data : [];
        $requestData = $request->input('data', []);
        $requestData = is_array($requestData) ? $requestData : [];

        $crNumber = $requestData['nomor_rfc'] ?? $request->old('data.nomor_rfc') ?? ($data['nomor_rfc'] ?? null);
        if (!$crNumber && $document && $document->related_document) {
            $crNumber = $document->related_document;
        }

        if (!$crNumber && $request->filled('cr_id')) {
            $selectedCr = $catalog['cr']['model']::find($request->input('cr_id'));
            $crNumber = $selectedCr ? $selectedCr->document_number : null;
        }

        $deploymentNumber = $requestData['nomor_deployment'] ?? $request->old('data.nomor_deployment') ?? ($data['nomor_deployment'] ?? null);
        $rollbackNumber = $requestData['nomor_rollback'] ?? $request->old('data.nomor_rollback') ?? ($data['nomor_rollback'] ?? null);

        return [
            'nomor_rfc' => $crNumber,
            'nomor_deployment' => $deploymentNumber,
            'nomor_rollback' => $rollbackNumber,
        ];
    }

    private function childOptions($childType, $ownerType, $referenceField, $document, $selectedNumber = null)
    {
        $catalog = config('cmf.documents');
        if (!$selectedNumber && $document && is_array($document->data)) {
            $selectedNumber = $document->data[$referenceField] ?? null;
        }
        $usedNumbers = [];

        foreach ($catalog[$ownerType]['model']::query()->get(['id', 'data']) as $owner) {
            if ($document && (string) $owner->getKey() === (string) $document->getKey()) {
                continue;
            }

            $ownerData = is_array($owner->data) ? $owner->data : [];
            $number = $ownerData[$referenceField] ?? null;

            if ($number) {
                $usedNumbers[$number] = true;
            }
        }

        $options = [];
        foreach ($catalog[$childType]['model']::query()->orderByDesc('created_at')->get(['id', 'document_number', 'related_document', 'data']) as $child) {
            $childData = is_array($child->data) ? $child->data : [];
            $number = $child->document_number;

            if (isset($usedNumbers[$number]) && $number !== $selectedNumber) {
                continue;
            }

            $options[] = [
                'value' => $number,
                'label' => $number,
                'parent_cr' => $childData['nomor_rfc'] ?? $child->related_document,
            ];
        }

        return $options;
    }

    private function validateChildSelection(array $data, $field, $childType, $ownerType, $document, $crNumber, $allowIncomplete)
    {
        $number = trim((string) ($data[$field] ?? ''));

        if ($number === '') {
            if ($allowIncomplete) {
                return;
            }

            throw ValidationException::withMessages([
                'data.' . $field => 'Pilih dokumen terkait terlebih dahulu.',
            ]);
        }

        $catalog = config('cmf.documents');
        $child = $catalog[$childType]['model']::query()
            ->where('document_number', $number)
            ->lockForUpdate()
            ->first();

        if (!$child || $this->crNumberFor($child) !== $crNumber) {
            throw ValidationException::withMessages([
                'data.' . $field => 'Dokumen yang dipilih tidak terkait dengan CR tersebut.',
            ]);
        }

        foreach ($catalog[$ownerType]['model']::query()->get() as $owner) {
            if ($document && (string) $owner->getKey() === (string) $document->getKey()) {
                continue;
            }

            $ownerData = is_array($owner->data) ? $owner->data : [];
            if (($ownerData[$field] ?? null) === $number) {
                throw ValidationException::withMessages([
                    'data.' . $field => 'Dokumen tersebut sudah digunakan oleh dokumen lain.',
                ]);
            }
        }
    }

    private function referenceIsUsedByType($type, $crNumber, $exceptDocument)
    {
        $model = config('cmf.documents.' . $type . '.model');
        $query = $model::query()->where(function ($builder) use ($crNumber) {
            $builder->where('related_document', $crNumber)
                ->orWhere('data->nomor_rfc', $crNumber);
        });

        if ($exceptDocument) {
            $query->where($exceptDocument->getKeyName(), '<>', $exceptDocument->getKey());
        }

        return $query->exists();
    }

    private function usedCrNumbers($type, $exceptDocument)
    {
        $model = config('cmf.documents.' . $type . '.model');
        $query = $model::query();

        if ($exceptDocument) {
            $query->where($exceptDocument->getKeyName(), '<>', $exceptDocument->getKey());
        }

        $used = [];
        foreach ($query->get(['related_document', 'data']) as $document) {
            $number = $this->crNumberFor($document);
            if ($number) {
                $used[$number] = true;
            }
        }

        return $used;
    }

    private function crNumberFor($document)
    {
        $data = is_array($document->data) ? $document->data : [];

        return $data['nomor_rfc'] ?? $document->related_document;
    }
}
