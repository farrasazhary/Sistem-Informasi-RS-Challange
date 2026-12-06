<?php

namespace App\Http\Controllers;

use App\Services\ApiService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Mengelola autentikasi pengguna (login, registrasi pasien, dan logout).
 */
class AuthController extends Controller
{
    public function __construct(private readonly ApiService $api) {}

    /**
     * Menampilkan halaman login atau mengarahkan ke dashboard jika sudah login.
     */
    public function showLogin(): View|RedirectResponse
    {
        if (session()->has('api_user')) {
            return $this->redirectByRole(session('api_user')['role']);
        }

        return view('auth.login');
    }

    /**
     * Memproses login pengguna ke Express API dan menyimpan token ke sesi.
     */
    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $res = $this->api->post('/auth/login', $credentials);
        if (!$res['ok']) {
            return back()->withInput(['email' => $credentials['email']])->with('error', $res['message']);
        }

        $this->storeAuthSession($res['data']);

        return $this->redirectByRole($res['data']['user']['role']);
    }

    /**
     * Menampilkan halaman registrasi akun pasien baru.
     */
    public function showRegister(): View|RedirectResponse
    {
        if (session()->has('api_user')) {
            return $this->redirectByRole(session('api_user')['role']);
        }

        return view('auth.register');
    }

    /**
     * Mendaftarkan akun pasien baru dan langsung mengaktifkan sesinya.
     */
    public function registerPatient(Request $request): RedirectResponse
    {
        $payload = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:160'],
            'password' => ['required', 'string', 'min:6'],
            'birth_date' => ['nullable', 'date'],
            'gender' => ['required', 'in:L,P'],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:500'],
        ]);

        $res = $this->api->post('/auth/register-patient', [
            'name' => $payload['name'],
            'email' => $payload['email'],
            'password' => $payload['password'],
            'birthDate' => $payload['birth_date'] ?? null,
            'gender' => $payload['gender'],
            'phone' => $payload['phone'] ?? null,
            'address' => $payload['address'] ?? null,
        ]);

        if (!$res['ok']) {
            return back()->withInput()->with('error', $res['message']);
        }

        $this->storeAuthSession($res['data']);

        return redirect()->route('patient.dashboard')->with('success', 'Registrasi pasien berhasil! Nomor Rekam Medis Anda telah dibuat.');
    }

    /**
     * Menghapus sesi login dan mengarahkan kembali ke halaman login.
     */
    public function logout(Request $request): RedirectResponse
    {
        $request->session()->forget(['api_token', 'api_user']);
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', 'Anda telah keluar dari sistem.');
    }

    /**
     * Menyimpan JWT token dan data user aktif ke dalam sesi Laravel.
     */
    private function storeAuthSession(array $authData): void
    {
        session([
            'api_token' => $authData['token'],
            'api_user' => $authData['user'],
        ]);
    }

    /**
     * Mengarahkan user ke dashboard sesuai role masing-masing.
     */
    private function redirectByRole(?string $role): RedirectResponse
    {
        return match ($role) {
            'dokter' => redirect()->route('doctor.dashboard'),
            'farmasi' => redirect()->route('pharmacy.dashboard'),
            'pasien' => redirect()->route('patient.dashboard'),
            default => redirect()->route('login'),
        };
    }
}
