@extends('layouts.app')

@section('title', 'Portal Pasien - SIRS Sederhana')

@section('content')
<div class="mb-6">
    <h1 class="text-2xl font-bold text-slate-900">Portal Pasien</h1>
    <p class="text-sm text-slate-500">Lihat data rekam medis dan status pengambilan resep obat Anda.</p>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    {{-- Kartu Identitas Pasien --}}
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-6 h-fit">
        <div class="text-xs uppercase tracking-wider text-slate-400 font-semibold">Nomor Rekam Medis</div>
        <div class="text-2xl font-bold text-teal-600 mt-1">
            {{ $user['profile']['medical_record_number'] ?? '-' }}
        </div>

        <dl class="mt-5 space-y-3 text-sm border-t border-slate-100 pt-4">
            <div class="flex justify-between">
                <dt class="text-slate-500">Nama</dt>
                <dd class="font-semibold text-slate-900">{{ $user['name'] }}</dd>
            </div>
            <div class="flex justify-between">
                <dt class="text-slate-500">Jenis Kelamin</dt>
                <dd class="font-medium">{{ ($user['profile']['gender'] ?? 'L') === 'P' ? 'Perempuan' : 'Laki-laki' }}</dd>
            </div>
            <div class="flex justify-between">
                <dt class="text-slate-500">Tanggal Lahir</dt>
                <dd class="font-medium">{{ $user['profile']['birth_date'] ? substr($user['profile']['birth_date'], 0, 10) : '-' }}</dd>
            </div>
            <div class="flex justify-between">
                <dt class="text-slate-500">No. HP</dt>
                <dd class="font-medium">{{ $user['profile']['phone'] ?? '-' }}</dd>
            </div>
            <div>
                <dt class="text-slate-500 mb-1">Alamat</dt>
                <dd class="font-medium text-slate-800">{{ $user['profile']['address'] ?? '-' }}</dd>
            </div>
        </dl>
    </div>

    {{-- Daftar Resep Pasien --}}
    <div class="lg:col-span-2 bg-white rounded-2xl shadow-sm border border-slate-200 p-6">
        <h2 class="text-lg font-bold text-slate-900 mb-4">Riwayat Resep Obat Saya</h2>

        @if(count($prescriptions) === 0)
            <div class="p-8 text-center rounded-xl bg-slate-50 border border-dashed border-slate-300 text-sm text-slate-500">
                Belum ada resep obat yang tercatat untuk Anda.
            </div>
        @else
            <div class="space-y-4">
                @foreach($prescriptions as $rx)
                    <div class="p-5 rounded-2xl border border-slate-200 bg-slate-50">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <span class="font-bold text-base text-slate-900">{{ $rx['prescription_code'] }}</span>
                                <span class="text-xs text-slate-500 ml-2">
                                    {{ substr($rx['created_at'], 0, 10) }}
                                </span>
                            </div>
                            <span class="px-3 py-1 rounded-full text-xs font-semibold {{ \App\Support\UiBadge::prescriptionClass($rx['status']) }}">
                                {{ $rx['status'] === 'selesai' ? 'Sudah Diserahkan Farmasi' : 'Siap Diambil di Farmasi' }}
                            </span>
                        </div>

                        <div class="mt-2 text-sm text-slate-700">
                            <div>Dokter: <strong>{{ $rx['doctor_name'] }}</strong> ({{ $rx['doctor_specialization'] }})</div>
                            <div>Diagnosa: <strong>{{ $rx['diagnosis'] }}</strong></div>
                        </div>

                        <div class="mt-4 bg-white rounded-xl border border-slate-200 p-3.5">
                            <div class="text-xs font-semibold uppercase text-slate-400 mb-2">Rincian Obat & Aturan Pakai</div>
                            <div class="divide-y divide-slate-100">
                                @foreach($rx['items'] as $item)
                                    <div class="py-2 flex items-center justify-between text-sm">
                                        <div>
                                            <div class="font-semibold text-slate-900">{{ $item['medicine_name'] }}</div>
                                            <div class="text-xs text-teal-700 font-medium">Dosis: {{ $item['dosage'] }}</div>
                                        </div>
                                        <span class="font-semibold text-slate-700">{{ $item['quantity'] }} {{ $item['unit'] }}</span>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</div>
@endsection
