<?php

namespace App\Http\Controllers;

use App\Services\ApiService;
use Illuminate\View\View;

/**
 * Mengelola portal dashboard untuk role Pasien.
 */
class PatientController extends Controller
{
    public function __construct(private readonly ApiService $api) {}

    /**
     * Menampilkan profil rekam medis dan daftar resep milik pasien yang sedang login.
     */
    public function dashboard(): View
    {
        $meRes = $this->api->get('/auth/me');
        $prescriptionsRes = $this->api->get('/prescriptions');

        $user = $meRes['ok'] ? $meRes['data'] : session('api_user');

        return view('patient.dashboard', [
            'user' => $user,
            'prescriptions' => $prescriptionsRes['data'] ?? [],
            'apiError' => !$prescriptionsRes['ok'] ? $prescriptionsRes['message'] : null,
        ]);
    }
}
