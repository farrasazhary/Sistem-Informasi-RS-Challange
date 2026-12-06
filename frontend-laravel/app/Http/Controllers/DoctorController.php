<?php

namespace App\Http\Controllers;

use App\Services\ApiService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Mengelola seluruh aksi pada dashboard role Dokter.
 */
class DoctorController extends Controller
{
    public function __construct(private readonly ApiService $api) {}

    /**
     * Menampilkan dashboard dokter beserta daftar pasien, obat, resep, dan follow up.
     */
    public function dashboard(): View
    {
        $patientsRes = $this->api->get('/patients');
        $medicinesRes = $this->api->get('/medicines');
        $prescriptionsRes = $this->api->get('/prescriptions');
        $followupsRes = $this->api->get('/followups');

        return view('doctor.dashboard', [
            'user' => session('api_user'),
            'patients' => $patientsRes['data'] ?? [],
            'medicines' => $medicinesRes['data'] ?? [],
            'prescriptions' => $prescriptionsRes['data'] ?? [],
            'followups' => $followupsRes['data'] ?? [],
            'apiError' => !$patientsRes['ok'] ? $patientsRes['message'] : null,
        ]);
    }

    /**
     * Mengirim resep baru ke Express API; menampilkan opsi follow up jika stok kurang.
     */
    public function storePrescription(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'patient_id' => ['required', 'integer'],
            'diagnosis' => ['required', 'string', 'max:255'],
            'notes' => ['nullable', 'string'],
            'followup_id' => ['nullable', 'integer'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.medicine_id' => ['required', 'integer'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'items.*.dosage' => ['required', 'string', 'max:120'],
        ]);

        $items = array_map(fn ($item) => [
            'medicineId' => (int) $item['medicine_id'],
            'quantity' => (int) $item['quantity'],
            'dosage' => $item['dosage'],
        ], $validated['items']);

        $res = $this->api->post('/prescriptions', [
            'patientId' => (int) $validated['patient_id'],
            'diagnosis' => $validated['diagnosis'],
            'notes' => $validated['notes'] ?? null,
            'followupId' => !empty($validated['followup_id']) ? (int) $validated['followup_id'] : null,
            'items' => $items,
        ]);

        if (!$res['ok']) {
            if ($res['status'] === 409 && $res['code'] === 'INSUFFICIENT_STOCK') {
                return back()
                    ->withInput()
                    ->with('error', $res['message'])
                    ->with('stock_shortages', $res['details']['shortages'] ?? [])
                    ->with('shortage_patient_id', (int) $validated['patient_id']);
            }

            return back()->withInput()->with('error', $res['message']);
        }

        return back()->with('success', "Resep {$res['data']['prescription_code']} berhasil dibuat dan diteruskan ke Farmasi.");
    }

    /**
     * Mengirim permintaan follow up stok obat yang kosong/kurang ke farmasi.
     */
    public function storeFollowup(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'medicine_id' => ['required', 'integer'],
            'patient_id' => ['nullable', 'integer'],
            'requested_qty' => ['required', 'integer', 'min:1'],
            'doctor_note' => ['nullable', 'string', 'max:255'],
        ]);

        $res = $this->api->post('/followups', [
            'medicineId' => (int) $validated['medicine_id'],
            'patientId' => !empty($validated['patient_id']) ? (int) $validated['patient_id'] : null,
            'requestedQty' => (int) $validated['requested_qty'],
            'doctorNote' => $validated['doctor_note'] ?? null,
        ]);

        if (!$res['ok']) {
            return back()->with('error', $res['message']);
        }

        return back()->with('success', 'Follow up permintaan stok obat berhasil dikirim ke Farmasi.');
    }
}
