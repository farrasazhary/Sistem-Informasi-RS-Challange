@extends('layouts.app')

@section('title', 'Dashboard Dokter - SIRS Sederhana')

@section('content')
<div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
    <div>
        <h1 class="text-2xl font-bold text-slate-900">Dashboard Dokter</h1>
        <p class="text-sm text-slate-500">
            {{ $user['name'] }} &mdash; Spesialis {{ $user['profile']['specialization'] ?? '-' }} (STR: {{ $user['profile']['str_number'] ?? '-' }})
        </p>
    </div>
</div>

{{-- Notifikasi Khusus saat Stok Obat Kurang -> Arahkan Follow Up ke Farmasi --}}
@if(session('stock_shortages'))
    <div class="mb-6 p-5 rounded-2xl bg-amber-50 border border-amber-300">
        <h2 class="text-base font-bold text-amber-900">Stok Obat Tidak Mencukupi untuk Resep</h2>
        <p class="text-sm text-amber-800 mt-1">
            Resep belum dibuat karena stok obat berikut kosong atau kurang. Kirim <strong>Follow Up ke Farmasi</strong> agar stok segera ditambahkan:
        </p>
        <div class="mt-4 space-y-3">
            @foreach(session('stock_shortages') as $shortage)
                <form action="{{ route('doctor.followups.store') }}" method="POST"
                    class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-white p-3.5 rounded-xl border border-amber-200">
                    @csrf
                    <input type="hidden" name="medicine_id" value="{{ $shortage['medicine_id'] }}">
                    <input type="hidden" name="patient_id" value="{{ session('shortage_patient_id') }}">
                    <input type="hidden" name="requested_qty" value="{{ $shortage['requested_quantity'] }}">
                    <div>
                        <div class="font-semibold text-sm text-slate-900">
                            {{ $shortage['medicine_name'] }} ({{ $shortage['medicine_code'] }})
                        </div>
                        <div class="text-xs text-slate-600">
                            Stok tersedia: <strong class="text-rose-600">{{ $shortage['available_stock'] }} {{ $shortage['unit'] }}</strong>
                            &bull; Dibutuhkan: <strong>{{ $shortage['requested_quantity'] }} {{ $shortage['unit'] }}</strong>
                        </div>
                    </div>
                    <div class="flex items-center gap-2">
                        <input type="text" name="doctor_note" placeholder="Catatan ke farmasi..."
                            value="Mohon restock untuk pasien terkait"
                            class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs w-56">
                        <button type="submit"
                            class="px-3.5 py-2 rounded-lg bg-amber-600 hover:bg-amber-700 text-white text-xs font-semibold whitespace-nowrap">
                            Follow Up ke Farmasi
                        </button>
                    </div>
                </form>
            @endforeach
        </div>
    </div>
@endif

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    {{-- Kolom Kiri & Tengah: Form Buat Resep + Follow Up + Riwayat --}}
    <div class="lg:col-span-2 space-y-6">
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-6">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h2 class="text-lg font-bold text-slate-900">Buat Resep Obat Pasien</h2>
                    <p class="text-xs text-slate-500">Pilih obat yang tersedia dari dropdown atau klik langsung dari Katalog Obat di sebelah kanan.</p>
                </div>
                <span id="followup-badge" class="hidden px-2.5 py-1 rounded-full bg-emerald-100 text-emerald-800 text-xs font-semibold">
                    Tindak Lanjut Follow Up #<span id="followup-badge-id"></span>
                </span>
            </div>

            <form id="prescription-form" action="{{ route('doctor.prescriptions.store') }}" method="POST" class="space-y-4">
                @csrf
                <input type="hidden" name="followup_id" id="rx_followup_id" value="{{ old('followup_id') }}">

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Pasien *</label>
                        <select name="patient_id" id="rx_patient_id" required
                            class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                            <option value="">-- Pilih Pasien --</option>
                            @foreach($patients as $p)
                                <option value="{{ $p['id'] }}" {{ old('patient_id') == $p['id'] ? 'selected' : '' }}>
                                    {{ $p['medical_record_number'] }} - {{ $p['full_name'] }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Diagnosa *</label>
                        <input type="text" name="diagnosis" value="{{ old('diagnosis') }}" required
                            placeholder="Contoh: ISPA / Gastritis"
                            class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    </div>
                </div>

                <div>
                    <div class="flex items-center justify-between mb-2">
                        <label class="block text-sm font-medium text-slate-700">Daftar Obat *</label>
                        <button type="button" onclick="addMedicineRow()"
                            class="text-xs font-semibold text-teal-600 hover:text-teal-700">
                            + Tambah Baris Obat
                        </button>
                    </div>

                    <div id="medicine-rows" class="space-y-2.5">
                        <div class="medicine-row bg-slate-50 p-2.5 rounded-xl border border-slate-200 space-y-1.5">
                            <div class="grid grid-cols-1 sm:grid-cols-12 gap-2 items-center">
                                <div class="sm:col-span-5">
                                    <select name="items[0][medicine_id]" required onchange="validateRowStock(this.closest('.medicine-row'))"
                                        class="med-select w-full rounded-lg border border-slate-300 px-2.5 py-2 text-xs bg-white">
                                        <option value="">-- Pilih Obat Tersedia --</option>
                                        @foreach($medicines as $m)
                                            <option value="{{ $m['id'] }}"
                                                data-stock="{{ $m['stock'] }}"
                                                data-unit="{{ $m['unit'] }}"
                                                {{ $m['stock'] <= 0 ? 'disabled' : '' }}>
                                                {{ $m['name'] }} {{ $m['stock'] <= 0 ? '(HABIS - Follow Up ke Farmasi)' : "(Stok: {$m['stock']} {$m['unit']})" }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="sm:col-span-2">
                                    <input type="number" name="items[0][quantity]" min="1" value="10" required placeholder="Qty"
                                        oninput="validateRowStock(this.closest('.medicine-row'))"
                                        class="med-qty w-full rounded-lg border border-slate-300 px-2.5 py-2 text-xs">
                                </div>
                                <div class="sm:col-span-4">
                                    <input type="text" name="items[0][dosage]" required placeholder="3x1 sesudah makan"
                                        class="w-full rounded-lg border border-slate-300 px-2.5 py-2 text-xs">
                                </div>
                                <div class="sm:col-span-1 text-right">
                                    <button type="button" onclick="removeMedicineRow(this)" class="text-rose-500 hover:text-rose-700 text-xs font-bold px-2 py-1">
                                        &times;
                                    </button>
                                </div>
                            </div>
                            <div class="row-stock-warning hidden flex items-center justify-between gap-2 text-[11px] text-rose-700 bg-rose-50 border border-rose-200 rounded-lg px-2.5 py-1.5">
                                <span class="warning-text"></span>
                                <button type="button" onclick="triggerFollowupFromRow(this.closest('.medicine-row'))"
                                    class="px-2 py-0.5 rounded bg-amber-600 hover:bg-amber-700 text-white font-semibold whitespace-nowrap">
                                    Follow Up Farmasi
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Catatan Tambahan</label>
                    <input type="text" name="notes" value="{{ old('notes') }}" placeholder="Opsional"
                        class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>

                <button id="rx-submit-btn" type="submit"
                    class="px-5 py-2.5 rounded-xl bg-teal-600 hover:bg-teal-700 disabled:bg-slate-300 disabled:cursor-not-allowed text-white text-sm font-semibold transition">
                    Simpan &amp; Kirim Resep ke Farmasi
                </button>
            </form>
        </div>

        {{-- Daftar Follow Up Dokter -> Farmasi --}}
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-6">
            <h2 class="text-lg font-bold text-slate-900 mb-1">Follow Up Stok ke Farmasi</h2>
            <p class="text-xs text-slate-500 mb-4">Jika farmasi sudah menambah stok, status berubah menjadi <strong>Stok Tersedia</strong> dan Anda bisa langsung meresepkan.</p>

            @if(count($followups) === 0)
                <p class="text-sm text-slate-500">Belum ada permintaan follow up stok.</p>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="text-xs uppercase text-slate-500 border-b border-slate-200">
                            <tr>
                                <th class="py-2 pr-3">Obat</th>
                                <th class="py-2 pr-3">Pasien</th>
                                <th class="py-2 pr-3">Butuh / Stok</th>
                                <th class="py-2 pr-3">Status</th>
                                <th class="py-2 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($followups as $fu)
                                <tr>
                                    <td class="py-2.5 pr-3">
                                        <div class="font-semibold text-slate-900">{{ $fu['medicine_name'] }}</div>
                                        <div class="text-xs text-slate-500">{{ $fu['doctor_note'] ?? '-' }}</div>
                                    </td>
                                    <td class="py-2.5 pr-3 text-xs">
                                        {{ $fu['patient_name'] ? "{$fu['medical_record_number']} - {$fu['patient_name']}" : '-' }}
                                    </td>
                                    <td class="py-2.5 pr-3 text-xs">
                                        {{ $fu['requested_qty'] }} / <strong>{{ $fu['current_stock'] }}</strong> {{ $fu['unit'] }}
                                    </td>
                                    <td class="py-2.5 pr-3">
                                        <span class="px-2 py-0.5 rounded-full text-xs font-semibold {{ \App\Support\UiBadge::followupClass($fu['status']) }}">
                                            {{ str_replace('_', ' ', $fu['status']) }}
                                        </span>
                                    </td>
                                    <td class="py-2.5 text-right">
                                        @if($fu['status'] === 'stok_tersedia')
                                            <button type="button"
                                                onclick="prefillFromFollowup({{ $fu['id'] }}, {{ $fu['patient_id'] ?? 'null' }}, {{ $fu['medicine_id'] }}, {{ $fu['requested_qty'] }})"
                                                class="px-3 py-1 rounded-lg bg-teal-600 hover:bg-teal-700 text-white text-xs font-semibold">
                                                Resepkan Sekarang
                                            </button>
                                        @else
                                            <span class="text-xs text-slate-400">-</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        {{-- Riwayat Resep Dokter --}}
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-6">
            <h2 class="text-lg font-bold text-slate-900 mb-4">Riwayat Resep yang Dibuat</h2>
            @if(count($prescriptions) === 0)
                <p class="text-sm text-slate-500">Belum ada resep yang dibuat.</p>
            @else
                <div class="space-y-3">
                    @foreach($prescriptions as $rx)
                        <div class="p-4 rounded-xl border border-slate-200 bg-slate-50">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div>
                                    <span class="font-bold text-sm text-slate-900">{{ $rx['prescription_code'] }}</span>
                                    <span class="text-xs text-slate-500 ml-2">{{ $rx['medical_record_number'] }} &bull; {{ $rx['patient_name'] }}</span>
                                </div>
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold {{ \App\Support\UiBadge::prescriptionClass($rx['status']) }}">
                                    {{ str_replace('_', ' ', $rx['status']) }}
                                </span>
                            </div>
                            <div class="text-xs text-slate-600 mt-1">Diagnosa: <strong>{{ $rx['diagnosis'] }}</strong></div>
                            <ul class="mt-2 space-y-1 text-xs text-slate-700">
                                @foreach($rx['items'] as $item)
                                    <li>&bull; {{ $item['medicine_name'] }} ({{ $item['quantity'] }} {{ $item['unit'] }}) &mdash; {{ $item['dosage'] }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    {{-- Kolom Kanan: Katalog Obat Interaktif & Follow Up Stok --}}
    <div class="space-y-6">
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-5">
            <div class="flex items-center justify-between gap-2 mb-2">
                <h2 class="text-base font-bold text-slate-900">Katalog Obat</h2>
                <span class="text-[11px] text-slate-500">Klik untuk resepkan</span>
            </div>
            <input type="text" id="catalog-search" oninput="filterCatalog(this.value)"
                placeholder="Cari nama / kode obat..."
                class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs mb-3">

            <div id="catalog-list" class="space-y-2 max-h-80 overflow-y-auto pr-1">
                @foreach($medicines as $m)
                    @php($isOut = (int) $m['stock'] <= 0)
                    <div class="catalog-item p-2.5 rounded-xl border text-xs transition {{ $isOut ? 'border-slate-200 bg-slate-100 opacity-75' : 'border-slate-200 bg-slate-50 hover:border-teal-300' }}"
                        data-search="{{ strtolower($m['name'] . ' ' . $m['code'] . ' ' . $m['category']) }}">
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <div class="font-semibold {{ $isOut ? 'text-slate-500 line-through' : 'text-slate-800' }}">{{ $m['name'] }}</div>
                                <div class="text-slate-500">{{ $m['code'] }} &bull; {{ $m['category'] }}</div>
                            </div>
                            <span class="px-2 py-0.5 rounded-full font-semibold whitespace-nowrap {{ \App\Support\UiBadge::stockClass((int) $m['stock'], (int) $m['min_stock']) }}">
                                {{ $isOut ? 'Habis' : "{$m['stock']} {$m['unit']}" }}
                            </span>
                        </div>
                        <div class="mt-2 flex items-center justify-end gap-1.5">
                            @if($isOut)
                                <button type="button" disabled
                                    title="Stok habis, tidak dapat diresepkan"
                                    class="px-2.5 py-1 rounded-lg bg-slate-200 text-slate-400 text-[11px] font-semibold cursor-not-allowed">
                                    Tidak Tersedia
                                </button>
                                <button type="button"
                                    onclick="prefillFollowupForm({{ $m['id'] }}, 10)"
                                    class="px-2.5 py-1 rounded-lg bg-amber-600 hover:bg-amber-700 text-white text-[11px] font-semibold">
                                    Follow Up
                                </button>
                            @else
                                <button type="button"
                                    onclick="pickMedicineForPrescription({{ $m['id'] }})"
                                    class="px-2.5 py-1 rounded-lg bg-teal-600 hover:bg-teal-700 text-white text-[11px] font-semibold">
                                    + Pilih ke Resep
                                </button>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <div id="manual-followup-card" class="bg-white rounded-2xl shadow-sm border border-slate-200 p-5">
            <h2 class="text-base font-bold text-slate-900 mb-3">Kirim Follow Up Stok</h2>
            <form action="{{ route('doctor.followups.store') }}" method="POST" class="space-y-3">
                @csrf
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Obat *</label>
                    <select id="fu_medicine_id" name="medicine_id" required class="w-full rounded-lg border border-slate-300 px-2.5 py-2 text-xs bg-white">
                        @foreach($medicines as $m)
                            <option value="{{ $m['id'] }}">{{ $m['name'] }} (Stok: {{ $m['stock'] }})</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Untuk Pasien (Opsional)</label>
                    <select id="fu_patient_id" name="patient_id" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 text-xs bg-white">
                        <option value="">-- Umum --</option>
                        @foreach($patients as $p)
                            <option value="{{ $p['id'] }}">{{ $p['medical_record_number'] }} - {{ $p['full_name'] }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Jumlah Dibutuhkan *</label>
                    <input id="fu_requested_qty" type="number" name="requested_qty" min="1" value="10" required
                        class="w-full rounded-lg border border-slate-300 px-2.5 py-2 text-xs">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Catatan ke Farmasi</label>
                    <input type="text" name="doctor_note" placeholder="Contoh: Stok habis, butuh segera"
                        class="w-full rounded-lg border border-slate-300 px-2.5 py-2 text-xs">
                </div>
                <button type="submit" class="w-full py-2 rounded-lg bg-amber-600 hover:bg-amber-700 text-white text-xs font-semibold">
                    Kirim Follow Up
                </button>
            </form>
        </div>
    </div>
</div>

<script>
let rowIndex = 1;
const medicineOptionsHtml = `@foreach($medicines as $m)<option value="{{ $m['id'] }}" data-stock="{{ $m['stock'] }}" data-unit="{{ $m['unit'] }}" {{ $m['stock'] <= 0 ? 'disabled' : '' }}>{{ $m['name'] }} {{ $m['stock'] <= 0 ? '(HABIS - Follow Up ke Farmasi)' : "(Stok: {$m['stock']} {$m['unit']})" }}</option>@endforeach`;

function addMedicineRow(preselectId = null, prefillQty = 10) {
    const container = document.getElementById('medicine-rows');
    const div = document.createElement('div');
    div.className = 'medicine-row bg-slate-50 p-2.5 rounded-xl border border-slate-200 space-y-1.5';
    div.innerHTML = `
        <div class="grid grid-cols-1 sm:grid-cols-12 gap-2 items-center">
            <div class="sm:col-span-5">
                <select name="items[${rowIndex}][medicine_id]" required onchange="validateRowStock(this.closest('.medicine-row'))"
                    class="med-select w-full rounded-lg border border-slate-300 px-2.5 py-2 text-xs bg-white">
                    <option value="">-- Pilih Obat Tersedia --</option>
                    ${medicineOptionsHtml}
                </select>
            </div>
            <div class="sm:col-span-2">
                <input type="number" name="items[${rowIndex}][quantity]" min="1" value="${prefillQty}" required
                    oninput="validateRowStock(this.closest('.medicine-row'))"
                    class="med-qty w-full rounded-lg border border-slate-300 px-2.5 py-2 text-xs">
            </div>
            <div class="sm:col-span-4">
                <input type="text" name="items[${rowIndex}][dosage]" required placeholder="3x1 sesudah makan"
                    class="w-full rounded-lg border border-slate-300 px-2.5 py-2 text-xs">
            </div>
            <div class="sm:col-span-1 text-right">
                <button type="button" onclick="removeMedicineRow(this)" class="text-rose-500 hover:text-rose-700 text-xs font-bold px-2 py-1">&times;</button>
            </div>
        </div>
        <div class="row-stock-warning hidden flex items-center justify-between gap-2 text-[11px] text-rose-700 bg-rose-50 border border-rose-200 rounded-lg px-2.5 py-1.5">
            <span class="warning-text"></span>
            <button type="button" onclick="triggerFollowupFromRow(this.closest('.medicine-row'))"
                class="px-2 py-0.5 rounded bg-amber-600 hover:bg-amber-700 text-white font-semibold whitespace-nowrap">
                Follow Up Farmasi
            </button>
        </div>
    `;
    container.appendChild(div);
    if (preselectId) {
        div.querySelector('.med-select').value = preselectId;
        validateRowStock(div);
    }
    rowIndex++;
}

function removeMedicineRow(btn) {
    const rows = document.querySelectorAll('.medicine-row');
    if (rows.length > 1) {
        btn.closest('.medicine-row').remove();
        updateSubmitState();
    }
}

function validateRowStock(row) {
    const select = row.querySelector('.med-select');
    const qtyInput = row.querySelector('.med-qty');
    const warningBox = row.querySelector('.row-stock-warning');
    const warningText = row.querySelector('.warning-text');

    const selected = select.options[select.selectedIndex];
    const stock = Number(selected?.dataset?.stock ?? -1);
    const unit = selected?.dataset?.unit ?? '';
    const qty = Number(qtyInput.value || 0);

    if (select.value && stock >= 0 && qty > stock) {
        warningText.textContent = `Stok tersisa ${stock} ${unit} (kurang ${qty - stock}). Kurangi jumlah atau follow up ke farmasi.`;
        warningBox.classList.remove('hidden');
        row.dataset.invalidStock = '1';
    } else {
        warningBox.classList.add('hidden');
        delete row.dataset.invalidStock;
    }
    updateSubmitState();
}

function updateSubmitState() {
    const hasInvalid = document.querySelector('.medicine-row[data-invalid-stock="1"]') !== null;
    document.getElementById('rx-submit-btn').disabled = hasInvalid;
}

function pickMedicineForPrescription(medicineId) {
    const emptyRow = Array.from(document.querySelectorAll('.medicine-row')).find(
        (r) => !r.querySelector('.med-select').value
    );
    if (emptyRow) {
        emptyRow.querySelector('.med-select').value = medicineId;
        validateRowStock(emptyRow);
    } else {
        addMedicineRow(medicineId);
    }
    document.getElementById('prescription-form').scrollIntoView({ behavior: 'smooth', block: 'start' });
}

function triggerFollowupFromRow(row) {
    const medId = row.querySelector('.med-select').value;
    const qty = row.querySelector('.med-qty').value || 10;
    const patientId = document.getElementById('rx_patient_id').value;
    prefillFollowupForm(medId, qty, patientId);
}

function prefillFollowupForm(medicineId, qty = 10, patientId = '') {
    document.getElementById('fu_medicine_id').value = medicineId;
    document.getElementById('fu_requested_qty').value = qty;
    if (patientId) {
        document.getElementById('fu_patient_id').value = patientId;
    }
    document.getElementById('manual-followup-card').scrollIntoView({ behavior: 'smooth', block: 'center' });
}

function filterCatalog(query) {
    const q = query.trim().toLowerCase();
    document.querySelectorAll('.catalog-item').forEach((el) => {
        el.classList.toggle('hidden', q !== '' && !el.dataset.search.includes(q));
    });
}

function prefillFromFollowup(followupId, patientId, medicineId, qty) {
    document.getElementById('rx_followup_id').value = followupId;
    document.getElementById('followup-badge-id').innerText = followupId;
    document.getElementById('followup-badge').classList.remove('hidden');

    if (patientId) {
        document.getElementById('rx_patient_id').value = patientId;
    }

    const firstRow = document.querySelector('.medicine-row');
    if (firstRow) {
        firstRow.querySelector('.med-select').value = medicineId;
        firstRow.querySelector('.med-qty').value = qty;
        validateRowStock(firstRow);
    }

    window.scrollTo({ top: 0, behavior: 'smooth' });
}
</script>
@endsection
