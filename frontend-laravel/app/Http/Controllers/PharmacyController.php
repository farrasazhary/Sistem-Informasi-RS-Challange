<?php

namespace App\Http\Controllers;

use App\Services\ApiService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Mengelola seluruh aksi pada dashboard role Farmasi.
 */
class PharmacyController extends Controller
{
    public function __construct(private readonly ApiService $api) {}

    /**
     * Menampilkan dashboard farmasi (follow up dokter, antrean resep, master obat, mutasi stok).
     */
    public function dashboard(): View
    {
        $medicinesRes = $this->api->get('/medicines');
        $followupsRes = $this->api->get('/followups');
        $prescriptionsRes = $this->api->get('/prescriptions');
        $movementsRes = $this->api->get('/stock-movements', ['limit' => 20]);

        return view('pharmacy.dashboard', [
            'user' => session('api_user'),
            'medicines' => $medicinesRes['data'] ?? [],
            'followups' => $followupsRes['data'] ?? [],
            'prescriptions' => $prescriptionsRes['data'] ?? [],
            'movements' => $movementsRes['data'] ?? [],
            'apiError' => !$medicinesRes['ok'] ? $medicinesRes['message'] : null,
        ]);
    }

    /**
     * Menambahkan master obat baru ke sistem farmasi.
     */
    public function storeMedicine(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'category' => ['required', 'string', 'max:80'],
            'unit' => ['required', 'string', 'max:40'],
            'stock' => ['required', 'integer', 'min:0'],
        ]);

        $res = $this->api->post('/medicines', [
            'name' => $validated['name'],
            'category' => $validated['category'],
            'unit' => $validated['unit'],
            'stock' => (int) $validated['stock'],
        ]);

        if (!$res['ok']) {
            return back()->withInput()->with('error', $res['message']);
        }

        $code = $res['data']['code'] ?? '';
        return back()->with('success', "Obat {$res['data']['name']} ({$code}) berhasil ditambahkan ke master farmasi.");
    }

    /**
     * Menambah stok obat dan otomatis memenuhi follow up dokter yang menunggu.
     */
    public function restockMedicine(Request $request, int $id): RedirectResponse
    {
        $validated = $request->validate([
            'quantity' => ['required', 'integer', 'min:1'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        $res = $this->api->patch("/medicines/{$id}/restock", [
            'quantity' => (int) $validated['quantity'],
            'notes' => $validated['notes'] ?? 'Restock oleh farmasi',
        ]);

        if (!$res['ok']) {
            return back()->withInput()->with('error', $res['message']);
        }

        $fulfilledCount = count($res['data']['fulfilled_followup_ids'] ?? []);
        $medName = $res['data']['medicine']['name'] ?? 'Obat';
        $newStock = $res['data']['medicine']['stock'] ?? 0;

        $msg = "Stok {$medName} berhasil ditambah (+{$validated['quantity']}), total kini {$newStock}.";
        if ($fulfilledCount > 0) {
            $msg .= " {$fulfilledCount} permintaan follow up dokter otomatis ditandai 'Stok Tersedia'!";
        }

        return back()->with('success', $msg);
    }

    /**
     * Menandai resep sudah diserahkan ke pasien (status selesai).
     */
    public function dispensePrescription(int $id): RedirectResponse
    {
        $res = $this->api->patch("/prescriptions/{$id}/dispense");

        if (!$res['ok']) {
            return back()->withInput()->with('error', $res['message']);
        }

        return back()->with('success', "Resep {$res['data']['prescription_code']} telah diserahkan ke pasien (Selesai).");
    }
}
