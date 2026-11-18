<?php

namespace App\Http\Controllers\Cmf;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Cmf\DocumentNumberService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class DocumentController extends Controller
{
    public function home()
    {
        $catalog = config('cmf.documents');
        $documents = [];

        foreach (config('cmf.workflow_order', array_keys($catalog)) as $type) {
            if (isset($catalog[$type])) {
                $documents[$type] = $catalog[$type];
            }
        }

        return view('documents.home', compact('documents'));
    }

    public function index(Request $request, $type)
    {
        $meta = $this->documentType($type);
        $model = $meta['model'];
        $query = $model::query();
        $search = trim($request->input('q', ''));

        if ($search !== '') {
            $query->where(function ($builder) use ($search) {
                $builder->where('document_number', 'like', '%' . $search . '%')
                    ->orWhere('related_document', 'like', '%' . $search . '%')
                    ->orWhereRaw('CAST(data AS CHAR) LIKE ?', ['%' . $search . '%']);
            });
        }

        if ($request->filled('from')) {
            $query->whereDate('created_at', '>=', $request->input('from'));
        }

        if ($request->filled('to')) {
            $query->whereDate('created_at', '<=', $request->input('to'));
        }

        $documents = $query->orderByDesc('created_at')->paginate(15)->withQueryString();

        return view('documents.index', compact('meta', 'type', 'documents', 'search'));
    }

    public function create(Request $request, $type, DocumentNumberService $numberService)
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
        }

        if (!$document) {
            $document = DB::transaction(function () use ($model, $meta, $numberService) {
                return $model::create([
                    'document_number' => $numberService->next($meta['code']),
                    'related_document' => null,
                    'data' => [],
                    'status' => 'draft',
                    'created_by' => Auth::user()->getAuthIdentifier(),
                ]);
            });
            $request->session()->put($draftKey, $document->id);
        }

        return view('documents.form', [
            'meta' => $meta,
            'type' => $type,
            'document' => $document,
            'documentData' => $document->data ?: [],
            'members' => $this->memberOptions(),
        ]);
    }

    public function store(Request $request, $type, DocumentNumberService $numberService)
    {
        $meta = $this->documentType($type);
        $data = $this->validatedData($request, $meta);

        $document = DB::transaction(function () use ($meta, $type, $numberService, $request, $data) {
            $model = $meta['model'];

            return $model::create([
                'document_number' => $numberService->next($meta['code']),
                'related_document' => $request->input('related_document') ?: null,
                'data' => $data,
                'created_by' => Auth::user()->getAuthIdentifier(),
            ]);
        });

        $nextType = $this->nextStep($request, $type);
        if ($nextType) {
            return redirect()->route('documents.module.create', $nextType)
                ->with('status', 'Dokumen ' . $document->document_number . ' berhasil disimpan.');
        }

        return redirect()->route('documents.module.show', [$type, $document->id])
            ->with('status', 'Dokumen berhasil disimpan.');
    }

    public function show($type, $id)
    {
        $meta = $this->documentType($type);
        $document = $meta['model']::findOrFail($id);

        return view('documents.show', compact('meta', 'type', 'document'));
    }

    public function edit($type, $id)
    {
        $meta = $this->documentType($type);
        $document = $meta['model']::findOrFail($id);

        return view('documents.form', [
            'meta' => $meta,
            'type' => $type,
            'document' => $document,
            'documentData' => $document->data ?: [],
            'members' => $this->memberOptions(),
        ]);
    }

    public function update(Request $request, $type, $id)
    {
        $meta = $this->documentType($type);
        $document = $meta['model']::findOrFail($id);
        $data = $this->validatedData($request, $meta);

        if ($request->has('related_document')) {
            $document->related_document = $request->input('related_document') ?: null;
        }
        $document->data = $data;
        $saveAsDraft = $document->status === 'draft' && $request->input('save_action') === 'draft';
        $document->status = $saveAsDraft ? 'draft' : 'complete';
        $document->save();

        $draftKey = $this->draftSessionKey($type);
        if (!$saveAsDraft && (string) $request->session()->get($draftKey) === (string) $document->id) {
            $request->session()->forget($draftKey);
        }

        $destination = $this->requestedStep($request, $type) ?: $this->nextStep($request, $type);
        if ($destination === 'list:cr') {
            return redirect()->route('documents.module.index', 'cr')
                ->with('status', ($saveAsDraft ? 'Draft ' : 'Dokumen ') . $document->document_number . ' berhasil disimpan.');
        }
        if ($destination) {
            return redirect()->route('documents.module.create', $destination)
                ->with('status', 'Dokumen ' . $document->document_number . ($saveAsDraft ? ' tersimpan sebagai draft.' : ' berhasil diperbarui.'));
        }

        if ($saveAsDraft) {
            return redirect()->route('documents.module.create', $type)
                ->with('status', 'Draft ' . $document->document_number . ' berhasil disimpan.');
        }

        return redirect()->route('documents.module.show', [$type, $document->id])
            ->with('status', 'Perubahan dokumen berhasil disimpan.');
    }

    public function destroy($type, $id)
    {
        $meta = $this->documentType($type);
        $meta['model']::findOrFail($id)->delete();

        return redirect()->route('documents.module.index', $type)
            ->with('status', 'Dokumen berhasil dihapus.');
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
        return 'cmf_draft_' . $type;
    }
}
