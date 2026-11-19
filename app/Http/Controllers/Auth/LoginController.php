<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use App\Models\User;

class LoginController extends Controller
{
    public function index()
    {
        return view('auth.login');
    }

    public function authenticate(Request $request)
    {
        $credentials = $request->validate([
            'nik' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $user = User::where('nik', $credentials['nik'])
            ->where('status_hapus', 0)
            ->where('freeze', 0)
            ->first();

        if (!$user || !Hash::check(
            $credentials['password'],
            $user->password_hash
        )) {
            return back()
                ->withErrors([
                    'nik' => 'NIK atau password tidak valid.',
                ])
                ->onlyInput('nik');
        }

        Auth::login($user);

        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }
}
