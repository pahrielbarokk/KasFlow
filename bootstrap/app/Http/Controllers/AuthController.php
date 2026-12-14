<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

use Illuminate\View\View;

class AuthController extends Controller
{
    /** Menampilkan formulir masuk untuk pengguna. */
    public function showLogin(): View
    {
        return view('auth', ['mode' => 'login']);
    }

    /** Menampilkan formulir pendaftaran akun kasir. */
    public function showRegister(): View
    {
        return view('auth', ['mode' => 'register']);
    }

    /** Memvalidasi kredensial, membuat sesi, lalu mengarahkan pengguna ke halaman tujuan. */
    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            return back()
                ->withErrors(['email' => 'Email atau kata sandi tidak sesuai.'])
                ->onlyInput('email');
        }

        $request->session()->regenerate();

        return redirect()->intended('/')->with('status', 'Berhasil login.');
    }

    /** Membuat akun kasir baru, mengenkripsi kata sandi, lalu langsung masuk sebagai pengguna itu. */
    public function register(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:1000'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'address' => $data['address'] ?? null,
            'password' => Hash::make($data['password']),
            'role' => 'kasir',
        ]);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect('/');
    }

    /** Mengakhiri sesi pengguna dan mengganti token sesi sebelum kembali ke halaman masuk. */
    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('status', 'Berhasil logout.');
    }

    /** Mengirimkan data profil yang aman untuk ditampilkan pada antarmuka. */
    public function profile(Request $request): JsonResponse
    {
        return response()->json($request->user()->only([
            'name',
            'email',
            'phone',
            'address',
            'role',
        ]));
    }

    /** Memvalidasi perubahan profil dan mengizinkan email yang tetap dimiliki pengguna ini. */
    public function updateProfile(Request $request): JsonResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user->id),
            ],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:1000'],
        ]);

        $user->update($data);

        return response()->json($user->only([
            'name',
            'email',
            'phone',
            'address',
        ]));
    }
}
