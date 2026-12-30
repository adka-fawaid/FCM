<?php

namespace App\Http\Controllers\Cmf;

use App\Http\Controllers\Controller;
use App\Models\Cmf\ChangeRequest;
use App\Models\Cmf\Deployment;
use App\Models\Cmf\RollbackPlan;
use App\Models\User;
use App\Services\Cmf\DocumentNumberService;
use App\Services\Cmf\DocumentReferenceService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class DocumentController extends Controller
{
    public function all(Request $request)
    {
        $catalog = config('cmf.documents');
        $searchInput = $request->input('q', '');
        $search = is_string($searchInput) ? trim($searchInput) : '';
        $period = $request->input('month');
        if (!is_string($period) || !preg_match('/^\\d{4}-(0[1-9]|1[0-2])$/', $period)) $period = null;
        $model = $catalog['cr']['model'];
        $query = $model::query();

        if ($search !== '') {
            $query->where(function ($builder) use ($search) {
                $builder->where('document_number', 'like', '%' . $search . '%')
                    ->orWhereRaw('CAST(data AS CHAR) LIKE ?', ['%' . $search . '%']);
            });
        }

        if ($period) {
            $date = Carbon::createFromFormat('!Y-m', $period);
            $query->whereYear('created_at', $date->year)->whereMonth('created_at', $date->month);
        }

        $documents = $query->orderByDesc('created_at')->paginate(15)->withQueryString();

        return view('documents.all', compact('catalog', 'documents', 'search', 'period'));
    }

    public function index(Request $request, $type)
    {
        $meta = $this->documentType($type);
        $model = $meta['model'];
        $query = $model::query();
        $searchInput = $request->input('q', '');
        $search = is_string($searchInput) ? trim($searchInput) : '';

        if ($search !== '') {
            $query->where(function ($builder) use ($search) {
                $builder->where('document_number', 'like', '%' . $search . '%')
                    ->orWhere('related_document', 'like', '%' . $search . '%')
                    ->orWhereRaw('CAST(data AS CHAR) LIKE ?', ['%' . $search . '%']);
            });
        }

        $period = $request->input('month');
        if (!is_string($period) || !preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $period)) {
            $period = null;
        }
        if ($period) {
            $date = Carbon::createFromFormat('!Y-m', $period);
            $query->whereYear('created_at', $date->year)->whereMonth('created_at', $date->month);
        }

        $documents = $query->orderByDesc('created_at')->paginate(15)->withQueryString();

        return view('documents.index', compact('meta', 'type', 'documents', 'search', 'period'));
    }

    public function create(Request $request, $type, DocumentNumberService $numberService, DocumentReferenceService $referenceService)
    {
        $meta = $this->documentType($type);
        $model = $meta['model'];
        $draftKey = $this->draftSessionKey($type);
        $document = null;

        if ($request->session()->has($draftKey)) {
            $document = $model::query()
                ->whereKey($request->session()->get($draftKey))
                ->where('status', 'draft')
                ->where('created_by', Auth::user()->getAuthIdentifier())
                ->first();
            if (!$document) {
                $request->session()->forget($draftKey);
            }
        }

        $selectedReferences = $referenceService->selectedReferences($type, $document, $request);
        $references = $this->resolveReferences($type, $selectedReferences);
        $documentData = $document ? ($document->data ?: []) : [];
        foreach ($selectedReferences as $field => $number) {
            if ($number && !isset($documentData[$field])) {
                $documentData[$field] = $number;
            }
        }
        if ($type === 'uat' && empty($documentData['tanggal_uat'])) {
            $documentData['tanggal_uat'] = $document && $document->created_at
                ? $document->created_at->format('Y-m-d')
                : Carbon::today()->format('Y-m-d');
        }
        $referenceOptions = $referenceService->formOptions($type, $document, $selectedReferences);

        return view('documents.form', [
            'meta' => $meta,
            'type' => $type,
            'document' => $document,
            'documentData' => $documentData,
            'members' => $this->memberOptions(),
            'crContextId' => $references['cr'] ? $references['cr']->id : null,
            'referenceOptions' => $referenceOptions,
            'displayDocumentNumber' => $document ? $document->document_number : $numberService->preview($meta['code']),
        ]);
    }

    public function store(Request $request, $type, DocumentNumberService $numberService, DocumentReferenceService $referenceService)
    {
        $meta = $this->documentType($type);
        $data = $this->validatedData($request, $meta);
        $selectedReferences = $referenceService->selectedReferences($type, null, $request);
        $references = $this->resolveReferences($type, $selectedReferences);
        $saveAsDraft = $request->input('save_action') === 'draft';

        $document = DB::transaction(function () use ($meta, $type, $numberService, $request, $data, $references, $referenceService, $saveAsDraft) {
            $model = $meta['model'];
            $referenceService->validateSelection($type, $data, null, $saveAsDraft);
            $data = $this->applyReferences($data, $references, $meta);

            return $model::create([
                'document_number' => $numberService->next($meta['code']),
                'related_document' => $type === 'cr' || !$references['cr'] ? null : $references['cr']->document_number,
                'data' => $data,
                'status' => $saveAsDraft ? 'draft' : 'complete',
                'created_by' => Auth::user()->getAuthIdentifier(),
            ]);
        });

        if ($saveAsDraft) {
            $request->session()->put($this->draftSessionKey($type), $document->id);

            return redirect()->route('documents.module.edit', [$type, $document->id])
                ->with('status', 'Draft ' . $document->document_number . ' berhasil disimpan.');
        }

        $nextType = $this->nextStep($request, $type);
        if ($nextType) {
            return redirect()->route('documents.module.create', ['type' => $nextType, 'cr_id' => $type === 'cr' ? $document->id : ($references['cr'] ? $references['cr']->id : null)])
                ->with('status', 'Dokumen ' . $document->document_number . ' berhasil disimpan.');
        }

        return redirect()->route('documents.module.show', [$type, $document->id])
            ->with('status', 'Dokumen berhasil disimpan.');
    }

    public function show($type, $id, DocumentReferenceService $referenceService)
    {
        $meta = $this->documentType($type);
        $document = $meta['model']::findOrFail($id);
        $relatedDocuments = $type === 'cr'
            ? $referenceService->relatedDocuments($document->document_number)
            : [];

        return view('documents.show', compact('meta', 'type', 'document', 'relatedDocuments'));
    }

    public function printDocument($type, $id, Request $request, DocumentReferenceService $referenceService)
    {
        $meta = $this->documentType($type);
        $document = $meta['model']::findOrFail($id);
        $printData = is_array($document->data) ? $document->data : [];
        $documentDateFields = [
            'cr' => 'tanggal_pengajuan',
            'cia' => 'tanggal_cia',
            'vld' => 'tanggal_validasi_dokumen',
            'uat' => 'tanggal_uat',
            'dpr' => 'tanggal_deployment',
            'rb' => 'tanggal_rollback_dokumen',
            'barb' => 'tanggal_berita_acara',
        ];
        $documentDateField = $documentDateFields[$type] ?? null;
        if ($documentDateField && empty($printData[$documentDateField]) && $document->created_at) {
            $printData[$documentDateField] = $document->created_at->format('Y-m-d');
        }

        if ($type !== 'cr') {
            $crNumber = $printData['nomor_rfc'] ?? $document->related_document;
            if ($crNumber) {
                $cr = ChangeRequest::query()
                    ->where('document_number', $crNumber)
                    ->first();
                if ($cr && empty($printData['tanggal_rfc'])) {
                    $crData = is_array($cr->data) ? $cr->data : [];
                    $crCreatedAt = $cr->getAttribute('created_at');
                    $printData['tanggal_rfc'] = !empty($crData['tanggal_pengajuan'])
                        ? $crData['tanggal_pengajuan']
                        : ($crCreatedAt instanceof Carbon ? $crCreatedAt->format('Y-m-d') : null);
                }
            }
        }

        if ($type === 'rb' && !empty($printData['nomor_deployment']) && empty($printData['tanggal_deployment'])) {
            $deployment = Deployment::query()
                ->where('document_number', $printData['nomor_deployment'])
                ->first();
            if ($deployment) {
                $deploymentData = is_array($deployment->data) ? $deployment->data : [];
                $deploymentCreatedAt = $deployment->getAttribute('created_at');
                $printData['tanggal_deployment'] = !empty($deploymentData['tanggal_deployment'])
                    ? $deploymentData['tanggal_deployment']
                    : ($deploymentCreatedAt instanceof Carbon ? $deploymentCreatedAt->format('Y-m-d') : null);
            }
        }

        if ($type === 'barb' && !empty($printData['nomor_rollback']) && empty($printData['tanggal_rollback_dokumen'])) {
            $rollback = RollbackPlan::query()
                ->where('document_number', $printData['nomor_rollback'])
                ->first();
            if ($rollback) {
                $rollbackData = is_array($rollback->data) ? $rollback->data : [];
                $rollbackCreatedAt = $rollback->getAttribute('created_at');
                $printData['tanggal_rollback_dokumen'] = !empty($rollbackData['tanggal_rollback_dokumen'])
                    ? $rollbackData['tanggal_rollback_dokumen']
                    : ($rollbackCreatedAt instanceof Carbon ? $rollbackCreatedAt->format('Y-m-d') : null);
            }
        }
        $document->data = $printData;

        $includeRelated = $type === 'cr' && $request->query('scope') === 'all';
        $relatedDocuments = $includeRelated
            ? $referenceService->relatedDocuments($document->document_number)
            : [];

        return view('documents.print', compact('meta', 'type', 'document', 'includeRelated', 'relatedDocuments'));
    }

    public function edit($type, $id, DocumentReferenceService $referenceService)
    {
        $meta = $this->documentType($type);
        $document = $meta['model']::findOrFail($id);
        $request = request();
        $selectedReferences = $referenceService->selectedReferences($type, $document, $request);
        $references = $this->resolveReferences($type, $selectedReferences);
        $referenceOptions = $referenceService->formOptions($type, $document, $selectedReferences);
        $documentData = $document->data ?: [];
        if ($type === 'uat' && empty($documentData['tanggal_uat'])) {
            $documentData['tanggal_uat'] = $document->created_at
                ? $document->created_at->format('Y-m-d')
                : Carbon::today()->format('Y-m-d');
        }

        return view('documents.form', [
            'meta' => $meta,
            'type' => $type,
            'document' => $document,
            'documentData' => $documentData,
            'members' => $this->memberOptions(),
            'crContextId' => $references['cr'] ? $references['cr']->id : null,
            'referenceOptions' => $referenceOptions,
            'displayDocumentNumber' => $document->document_number,
        ]);
    }

    public function update(Request $request, $type, $id, DocumentReferenceService $referenceService)
    {
        $meta = $this->documentType($type);
        $document = $meta['model']::findOrFail($id);
        $data = $this->validatedData($request, $meta);
        $selectedReferences = $referenceService->selectedReferences($type, $document, $request);
        $references = $this->resolveReferences($type, $selectedReferences);
        $saveAsDraft = $document->status === 'draft' && $request->input('save_action') === 'draft';

        DB::transaction(function () use ($type, $data, $document, $references, $referenceService, $meta, $saveAsDraft) {
            $referenceService->validateSelection($type, $data, $document, $saveAsDraft);
            $document->related_document = $type === 'cr' || !$references['cr']
                ? null
                : $references['cr']->document_number;
            $document->data = $this->applyReferences($data, $references, $meta);
            $document->status = $saveAsDraft ? 'draft' : 'complete';
            $document->save();
        });

        $draftKey = $this->draftSessionKey($type);
        if ($saveAsDraft) {
            $request->session()->put($draftKey, $document->id);
        } elseif ((string) $request->session()->get($draftKey) === (string) $document->id) {
            $request->session()->forget($draftKey);
        }

        $destination = $this->requestedStep($request, $type) ?: $this->nextStep($request, $type);
        if ($destination === 'list:cr') {
            return redirect()->route('documents.module.index', 'cr')
                ->with('status', ($saveAsDraft ? 'Draft ' : 'Dokumen ') . $document->document_number . ' berhasil disimpan.');
        }
        if ($destination) {
            return redirect()->route('documents.module.create', [
                'type' => $destination,
                'cr_id' => $type === 'cr' ? $document->id : ($references['cr'] ? $references['cr']->id : null),
            ])
                ->with('status', 'Dokumen ' . $document->document_number . ($saveAsDraft ? ' tersimpan sebagai draft.' : ' berhasil diperbarui.'));
        }

        if ($saveAsDraft) {
            return redirect()->route('documents.module.create', $type)
                ->with('status', 'Draft ' . $document->document_number . ' berhasil disimpan.');
        }

        return redirect()->route('documents.module.show', [$type, $document->id])
            ->with('status', 'Perubahan dokumen berhasil disimpan.');
    }

    public function destroy($type, $id, DocumentReferenceService $referenceService)
    {
        $meta = $this->documentType($type);
        $document = $meta['model']::findOrFail($id);
        $dependentType = ['dpr' => 'rb', 'rb' => 'barb'][$type] ?? null;
        if ($dependentType) {
            $referenceField = $type === 'dpr' ? 'nomor_deployment' : 'nomor_rollback';
            $dependentModel = config('cmf.documents.' . $dependentType . '.model');
            $hasDependent = $dependentModel::query()
                ->where('data->' . $referenceField, $document->document_number)
                ->exists();
            if ($hasDependent) {
                return redirect()->route('documents.module.show', [$type, $id])
                    ->withErrors(['document' => 'Dokumen tidak dapat dihapus karena masih dipakai oleh dokumen turunannya.']);
            }
        }
        if ($type === 'cr') {
            $related = $referenceService->relatedDocuments($document->document_number);
            $hasChildren = false;
            foreach ($related as $items) {
                $hasChildren = $hasChildren || $items->isNotEmpty();
            }
            if ($hasChildren) {
                return redirect()->route('documents.module.show', [$type, $id])
                    ->withErrors(['document' => 'CR tidak dapat dihapus karena masih memiliki dokumen turunan. Hapus dokumen turunannya terlebih dahulu.']);
            }
        }
        $document->delete();

        return redirect()->route('documents.module.index', $type)
            ->with('status', 'Dokumen berhasil dihapus.');
    }

    private function resolveReferences($type, array $values)
    {
        $catalog = config('cmf.documents');
        $cr = null;
        $deployment = null;
        $rollback = null;

        if ($type !== 'cr' && !empty($values['nomor_rfc'])) {
            $cr = $catalog['cr']['model']::where('document_number', $values['nomor_rfc'])->first();
        }

        if ($type === 'rb' && !empty($values['nomor_deployment'])) {
            $deployment = $catalog['dpr']['model']::where('document_number', $values['nomor_deployment'])->first();
        }

        if ($type === 'barb' && !empty($values['nomor_rollback'])) {
            $rollback = $catalog['rb']['model']::where('document_number', $values['nomor_rollback'])->first();
        }

        return [
            'cr' => $cr,
            'deployment' => $deployment,
            'rollback' => $rollback,
            'values' => $values,
        ];
    }

    private function applyReferences(array $data, array $references, array $meta)
    {
        $fieldNames = [];
        foreach ($meta['sections'] as $section) {
            foreach ($section['fields'] as $field) {
                $fieldNames[] = $field['name'];
            }
        }

        foreach ($references['values'] as $name => $value) {
            if ($value !== null && $value !== '' && in_array($name, $fieldNames, true)) {
                $data[$name] = $value;
            }
        }

        return $data;
    }

    private function documentType($type)
    {
        $documents = config('cmf.documents');
        abort_unless(isset($documents[$type]), 404);

        return $documents[$type];
    }

    private function validatedData(Request $request, array $meta)
    {
        $rules = [
            'data' => ['nullable', 'array'],
            'related_document' => ['nullable', 'string', 'max:100'],
        ];

        foreach ($meta['sections'] as $section) {
            foreach ($section['fields'] as $field) {
                $path = 'data.' . $field['name'];

                if ($field['type'] === 'table') {
                    $rules[$path] = ['nullable', 'array', 'max:200'];
                    $rules[$path . '.*'] = ['array'];

                    foreach ($field['columns'] as $column) {
                        $rules[$path . '.*.' . $column['name']] = $this->fieldRules($column);
                    }
                } elseif ($field['type'] === 'checkboxes') {
                    $rules[$path] = ['nullable', 'array'];
                    $rules[$path . '.*'] = ['string', Rule::in($field['options'])];
                } else {
                    $rules[$path] = $this->fieldRules($field);
                }
            }
        }

        Validator::make($request->all(), $rules)->validate();

        $data = $this->cleanData($request->input('data', []), $meta['sections']);
        $data['_person_refs'] = $this->resolveMemberReferences($data, $meta['sections']);

        return $data;
    }

    private function fieldRules(array $field)
    {
        $type = $field['type'];

        if ($type === 'select' || $type === 'radio') {
            return ['nullable', 'string', Rule::in($field['options'])];
        }

        if ($type === 'date') {
            return ['nullable', 'date'];
        }

        if ($type === 'number') {
            return ['nullable', 'numeric'];
        }

        return ['nullable', 'string', 'max:' . ($type === 'textarea' ? 10000 : 1000)];
    }

    private function cleanData(array $input, array $sections)
    {
        $clean = [];

        foreach ($sections as $section) {
            foreach ($section['fields'] as $field) {
                $name = $field['name'];

                if (!array_key_exists($name, $input)) {
                    continue;
                }

                if ($field['type'] === 'table' && is_array($input[$name])) {
                    $clean[$name] = [];
                    foreach ($input[$name] as $row) {
                        if (!is_array($row)) {
                            continue;
                        }
                        $cleanRow = [];
                        foreach ($field['columns'] as $column) {
                            if (array_key_exists($column['name'], $row)) {
                                $cleanRow[$column['name']] = $row[$column['name']];
                            }
                        }
                        if ($cleanRow) {
                            $clean[$name][] = $cleanRow;
                        }
                    }
                } elseif ($field['type'] === 'checkboxes' && is_array($input[$name])) {
                    $clean[$name] = array_values($input[$name]);
                } elseif (is_scalar($input[$name]) || $input[$name] === null) {
                    $clean[$name] = $input[$name];
                }
            }
        }

        return $clean;
    }

    private function memberOptions()
    {
        return User::query()
            ->where('status_hapus', false)
            ->where('freeze', false)
            ->orderBy('nama')
            ->get(['nama', 'nik']);
    }

    private function resolveMemberReferences(array $data, array $sections)
    {
        $members = User::query()
            ->get(['id_anggota', 'nama', 'nik'])
            ->keyBy(function ($member) {
                return $member->nama . ' (' . $member->nik . ')';
            });
        $memberFields = config('cmf.member_fields', []);
        $references = [];

        foreach ($sections as $section) {
            foreach ($section['fields'] as $field) {
                $value = $data[$field['name']] ?? null;

                if (in_array($field['name'], $memberFields, true) && is_string($value) && trim($value) !== '') {
                    $references[$field['name']] = $this->memberReference($members, $value);
                }

                if ($field['type'] !== 'table' || !is_array($value)) {
                    continue;
                }

                foreach ($value as $rowIndex => $row) {
                    foreach ($field['columns'] as $column) {
                        $cell = $row[$column['name']] ?? null;
                        if (in_array($column['name'], $memberFields, true) && is_string($cell) && trim($cell) !== '') {
                            $key = $field['name'] . '.' . $rowIndex . '.' . $column['name'];
                            $references[$key] = $this->memberReference($members, $cell);
                        }
                    }
                }
            }
        }

        return $references;
    }

    private function memberReference($members, $value)
    {
        $member = $members->get(trim($value));

        return $member
            ? ['source' => 'mst_anggota', 'id_anggota' => $member->id_anggota]
            : ['source' => 'free_text'];
    }

    private function nextStep(Request $request, $type)
    {
        $order = config('cmf.workflow_order', []);
        $index = array_search($type, $order, true);
        $next = $index === false ? null : ($order[$index + 1] ?? null);

        return $next && $request->input('continue_to') === $next ? $next : null;
    }

    private function requestedStep(Request $request, $type)
    {
        $target = $request->input('navigate_to');
        $order = config('cmf.workflow_order', []);

        if ($target === 'list:cr') {
            return $target;
        }

        return $target !== $type && in_array($target, $order, true) ? $target : null;
    }

    private function draftSessionKey($type)
    {
        return 'cmf_saved_draft_v2_' . $type;
    }
}
