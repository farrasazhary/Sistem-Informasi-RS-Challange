@extends('layouts.app')

@section('title', 'Dashboard Farmasi - SIRS Sederhana')

@section('content')
<div class="mb-6">
    <h1 class="text-2xl font-bold text-slate-900">Dashboard Farmasi</h1>
    <p class="text-sm text-slate-500">
        {{ $user['name'] }} &mdash; SIPA: {{ $user['profile']['sipa_number'] ?? '-' }}
    </p>
</div>

<div class="space-y-6">
    {{-- 1. Permintaan Follow Up dari Dokter --}}
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-6">
        <div class="flex items-center justify-between mb-4">
            <div>
                <h2 class="text-lg font-bold text-slate-900">Permintaan Follow Up Stok dari Dokter</h2>
                <p class="text-xs text-slate-500">Tambahkan stok obat di bawah agar dokter dapat segera meresepkan ke pasien.</p>
            </div>
        </div>

        @if(count($followups) === 0)
            <p class="text-sm text-slate-500">Belum ada permintaan follow up dari dokter.</p>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="text-xs uppercase text-slate-500 border-b border-slate-200">
                        <tr>
                            <th class="py-2 pr-3">Dokter</th>
                            <th class="py-2 pr-3">Obat & Stok Saat Ini</th>
                            <th class="py-2 pr-3">Kebutuhan / Catatan</th>
                            <th class="py-2 pr-3">Status</th>
                            <th class="py-2 text-right">Aksi Restock</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($followups as $fu)
                            <tr>
                                <td class="py-3 pr-3">
                                    <div class="font-semibold text-slate-900">{{ $fu['doctor_name'] }}</div>
                                    <div class="text-xs text-slate-500">
                                        Pasien: {{ $fu['patient_name'] ?? 'Umum' }}
                                    </div>
                                </td>
                                <td class="py-3 pr-3">
                                    <div class="font-semibold text-slate-900">{{ $fu['medicine_name'] }}</div>
                                    <div class="text-xs text-slate-500">
                                        Stok sekarang: <strong>{{ $fu['current_stock'] }} {{ $fu['unit'] }}</strong>
                                    </div>
                                </td>
                                <td class="py-3 pr-3 text-xs">
                                    <div>Butuh: <strong>{{ $fu['requested_qty'] }} {{ $fu['unit'] }}</strong></div>
                                    <div class="text-slate-500">{{ $fu['doctor_note'] ?? '-' }}</div>
                                </td>
                                <td class="py-3 pr-3">
                                    <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold {{ \App\Support\UiBadge::followupClass($fu['status']) }}">
                                        {{ str_replace('_', ' ', $fu['status']) }}
                                    </span>
                                </td>
                                <td class="py-3 text-right">
                                    @if($fu['status'] === 'menunggu_farmasi')
                                        <form action="{{ route('pharmacy.medicines.restock', $fu['medicine_id']) }}" method="POST"
                                            class="inline-flex items-center gap-2">
                                            @csrf
                                            <input type="number" name="quantity" min="1" value="{{ max(20, $fu['requested_qty']) }}"
                                                class="w-20 rounded-lg border border-slate-300 px-2 py-1 text-xs">
                                            <input type="hidden" name="notes" value="Restock menindaklanjuti follow up #{{ $fu['id'] }}">
                                            <button type="submit"
                                                class="px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold">
                                                + Tambah Stok
                                            </button>
                                        </form>
                                    @else
                                        <span class="text-xs text-slate-400">Terpenuhi</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    {{-- 2. Antrean Resep Pasien --}}
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-6">
        <h2 class="text-lg font-bold text-slate-900 mb-4">Antrean Resep Masuk</h2>
        @if(count($prescriptions) === 0)
            <p class="text-sm text-slate-500">Belum ada resep dari dokter.</p>
        @else
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                @foreach($prescriptions as $rx)
                    <div class="p-4 rounded-xl border border-slate-200 bg-slate-50 flex flex-col justify-between">
                        <div>
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-bold text-sm text-slate-900">{{ $rx['prescription_code'] }}</span>
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold {{ \App\Support\UiBadge::prescriptionClass($rx['status']) }}">
                                    {{ str_replace('_', ' ', $rx['status']) }}
                                </span>
                            </div>
                            <div class="text-xs text-slate-600 mt-1">
                                Pasien: <strong>{{ $rx['patient_name'] }}</strong> ({{ $rx['medical_record_number'] }}) &bull; {{ $rx['doctor_name'] }}
                            </div>
                            <ul class="mt-2.5 space-y-1 text-xs text-slate-700 border-t border-slate-200 pt-2">
                                @foreach($rx['items'] as $item)
                                    <li>&bull; <strong>{{ $item['medicine_name'] }}</strong> &mdash; {{ $item['quantity'] }} {{ $item['unit'] }} ({{ $item['dosage'] }})</li>
                                @endforeach
                            </ul>
                        </div>

                        @if($rx['status'] === 'siap_diambil')
                            <form action="{{ route('pharmacy.prescriptions.dispense', $rx['id']) }}" method="POST" class="mt-4">
                                @csrf
                                <button type="submit"
                                    class="w-full py-2 rounded-lg bg-teal-600 hover:bg-teal-700 text-white text-xs font-semibold">
                                    Serahkan Obat ke Pasien
                                </button>
                            </form>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    {{-- 3. Master Data Obat & Form Tambah Obat --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 bg-white rounded-2xl shadow-sm border border-slate-200 p-6">
            <h2 class="text-lg font-bold text-slate-900 mb-4">Master Data & Stok Obat</h2>
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="text-xs uppercase text-slate-500 border-b border-slate-200">
                        <tr>
                            <th class="py-2 pr-3">Kode & Nama</th>
                            <th class="py-2 pr-3">Stok</th>
                            <th class="py-2 pr-3">Status</th>
                            <th class="py-2 text-right">Restock Cepat</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($medicines as $m)
                            <tr>
                                <td class="py-2.5 pr-3">
                                    <div class="font-semibold text-slate-900">{{ $m['name'] }}</div>
                                    <div class="text-xs text-slate-500">{{ $m['code'] }} &bull; {{ $m['category'] }}</div>
                                </td>
                                <td class="py-2.5 pr-3 font-semibold text-xs">
                                    {{ $m['stock'] }} {{ $m['unit'] }}
                                </td>
                                <td class="py-2.5 pr-3">
                                    <span class="px-2 py-0.5 rounded-full text-xs font-semibold {{ \App\Support\UiBadge::stockClass((int) $m['stock'], (int) $m['min_stock']) }}">
                                        {{ $m['availability_status'] }}
                                    </span>
                                </td>
                                <td class="py-2.5 text-right">
                                    <form action="{{ route('pharmacy.medicines.restock', $m['id']) }}" method="POST" class="inline-flex items-center gap-1.5">
                                        @csrf
                                        <input type="number" name="quantity" min="1" value="25" class="w-16 rounded-lg border border-slate-300 px-2 py-1 text-xs">
                                        <button type="submit" class="px-2.5 py-1 rounded-lg bg-slate-800 hover:bg-slate-900 text-white text-xs font-semibold">
                                            + Stok
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="space-y-6">
            <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-5">
                <h2 class="text-base font-bold text-slate-900">Tambah Master Obat Baru</h2>
                <p class="text-[11px] text-slate-500 mt-0.5 mb-3">Kode obat akan dibuat otomatis oleh sistem.</p>
                <form action="{{ route('pharmacy.medicines.store') }}" method="POST" class="space-y-3">
                    @csrf
                    <div>
                        <label class="block text-[11px] font-medium text-slate-600 mb-1">Nama Obat *</label>
                        <input type="text" name="name" value="{{ old('name') }}" required placeholder="Contoh: Ibuprofen 400mg"
                            class="w-full rounded-lg border border-slate-300 px-2.5 py-2 text-xs">
                    </div>
                    <div>
                        <label class="block text-[11px] font-medium text-slate-600 mb-1">Kategori *</label>
                        <input type="text" name="category" value="{{ old('category') }}" required placeholder="Contoh: Analgesik / Antibiotik"
                            class="w-full rounded-lg border border-slate-300 px-2.5 py-2 text-xs">
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block text-[11px] font-medium text-slate-600 mb-1">Jenis / Satuan *</label>
                            <select name="unit" required class="w-full rounded-lg border border-slate-300 px-2.5 py-2 text-xs bg-white">
                                <option value="tablet" {{ old('unit', 'tablet') === 'tablet' ? 'selected' : '' }}>Tablet</option>
                                <option value="kapsul" {{ old('unit') === 'kapsul' ? 'selected' : '' }}>Kapsul</option>
                                <option value="botol" {{ old('unit') === 'botol' ? 'selected' : '' }}>Botol</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-[11px] font-medium text-slate-600 mb-1">Stok *</label>
                            <input type="number" name="stock" min="0" value="{{ old('stock', 0) }}" required
                                class="w-full rounded-lg border border-slate-300 px-2.5 py-2 text-xs">
                        </div>
                    </div>
                    <button type="submit" class="w-full py-2 rounded-lg bg-teal-600 hover:bg-teal-700 text-white text-xs font-semibold">
                        Simpan Obat
                    </button>
                </form>
            </div>

            <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-5">
                <h2 class="text-base font-bold text-slate-900 mb-3">Mutasi Stok Terbaru</h2>
                <div class="space-y-2 max-h-64 overflow-y-auto text-xs">
                    @forelse($movements as $mv)
                        <div class="p-2 rounded-lg bg-slate-50 border border-slate-100 flex items-center justify-between">
                            <div>
                                <div class="font-semibold text-slate-800">{{ $mv['medicine_name'] }}</div>
                                <div class="text-slate-500">{{ $mv['notes'] }} ({{ $mv['actor_name'] }})</div>
                            </div>
                            <span class="font-bold {{ $mv['type'] === 'masuk' ? 'text-emerald-600' : 'text-rose-600' }}">
                                {{ $mv['type'] === 'masuk' ? '+' : '-' }}{{ $mv['quantity'] }}
                            </span>
                        </div>
                    @empty
                        <p class="text-slate-500">Belum ada mutasi stok.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
