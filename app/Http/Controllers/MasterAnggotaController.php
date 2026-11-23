<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;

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

        $availableMembers = User::query()->where(function ($query) {
            $query->where('status_hapus', true)->orWhere('freeze', true);
        })->orderBy('nama')->get(['id_anggota', 'nik', 'nama']);

        return view('master-anggota.index', compact('members', 'search', 'availableMembers'));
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
            'id_anggota' => ['required', 'integer', 'exists:mst_anggota,id_anggota'],
        ]);
        $member = User::findOrFail($validated['id_anggota']);
        $member->status_hapus = 0;
        $member->freeze = 0;
        $member->save();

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
            'nama' => ['required', 'string', 'max:255'],
            'aktif' => ['required', 'in:0,1'],
            'role' => ['required', 'in:admin,user'],
        ]);

        $removingAdminAccess = $member->role === 'admin'
            && ($validated['role'] === 'user' || $validated['aktif'] !== '1');
        if ($removingAdminAccess) {
            $otherAdmins = User::query()
                ->where('role', 'admin')
                ->where('status_hapus', false)
                ->where('freeze', false)
                ->where('id_anggota', '<>', $member->id_anggota)
                ->count();
            if ($otherAdmins === 0) {
                return back()->withErrors(['role' => 'Setidaknya harus ada satu admin aktif agar tetap bisa mengelola role dan anggota.'])->withInput();
            }
        }

        $member->nama = $validated['nama'];
        $member->role = $validated['role'];
        $member->status_hapus = $validated['aktif'] === '1' ? 0 : 1;
        if ($validated['aktif'] === '1') $member->freeze = 0;

        $member->save();

        if ((string) auth()->id() === (string) $member->getAuthIdentifier() && $member->role !== 'admin') {
            return redirect()->route('dashboard')->with('status', 'Role akun Anda telah diubah menjadi user.');
        }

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
