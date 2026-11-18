<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class MasterAnggotaController extends Controller
{
    public function index(Request $request)
    {
        $search = trim($request->input('q', ''));
        $members = User::query()
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($nested) use ($search) {
                    $nested->where('nik', 'like', '%' . $search . '%')
                        ->orWhere('nama', 'like', '%' . $search . '%')
                        ->orWhere('email', 'like', '%' . $search . '%');
                });
            })
            ->orderBy('nama')
            ->paginate(20)
            ->withQueryString();

        return view('master-anggota.index', compact('members', 'search'));
    }

    public function create()
    {
        return view('master-anggota.form', ['member' => null]);
    }

    public function show($id)
    {
        return view('master-anggota.show', ['member' => User::findOrFail($id)]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'nik' => ['required', 'string', 'max:30', Rule::unique('mst_anggota', 'nik')],
            'nama' => ['required', 'string', 'max:255'],
            'jenis_kelamin' => ['nullable', 'in:1,2'],
            'email' => ['nullable', 'email', 'max:255'],
            'password' => ['required', 'string', 'max:255'],
            'freeze' => ['nullable', 'boolean'],
        ]);

        User::create([
            'nik' => $validated['nik'],
            'nama' => $validated['nama'],
            'jenis_kelamin' => $validated['jenis_kelamin'] ?? null,
            'email' => $validated['email'] ?? null,
            'password_hash' => Hash::make($validated['password']),
            'status_hapus' => 0,
            'freeze' => $request->boolean('freeze'),
        ]);

        return redirect()->route('members.index')->with('status', 'Anggota berhasil ditambahkan.');
    }

    public function edit($id)
    {
        return view('master-anggota.form', ['member' => User::findOrFail($id)]);
    }

    public function update(Request $request, $id)
    {
        $member = User::findOrFail($id);
        $validated = $request->validate([
            'nik' => ['required', 'string', 'max:30', Rule::unique('mst_anggota', 'nik')->ignore($member->getKey(), 'id_anggota')],
            'nama' => ['required', 'string', 'max:255'],
            'jenis_kelamin' => ['nullable', 'in:1,2'],
            'email' => ['nullable', 'email', 'max:255'],
            'password' => ['nullable', 'string', 'max:255'],
            'freeze' => ['nullable', 'boolean'],
            'status_hapus' => ['nullable', 'boolean'],
        ]);

        $member->nik = $validated['nik'];
        $member->nama = $validated['nama'];
        $member->jenis_kelamin = $validated['jenis_kelamin'] ?? null;
        $member->email = $validated['email'] ?? null;
        $member->freeze = $request->boolean('freeze');
        $member->status_hapus = $request->boolean('status_hapus');

        if (!empty($validated['password'])) {
            $member->password_hash = Hash::make($validated['password']);
        }

        $member->save();

        return redirect()->route('members.index')->with('status', 'Data anggota berhasil diperbarui.');
    }

    public function destroy($id)
    {
        $member = User::findOrFail($id);
        $member->status_hapus = 1;
        $member->save();

        return redirect()->route('members.index')->with('status', 'Anggota dinonaktifkan dari daftar login.');
    }
}
