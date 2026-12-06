<?php

namespace App\Support;

/**
 * Helper pemetaan class badge Tailwind berdasarkan status domain SIRS.
 */
class UiBadge
{
    /**
     * Mengembalikan class warna badge untuk status follow up dokter-farmasi.
     */
    public static function followupClass(string $status): string
    {
        return match ($status) {
            'menunggu_farmasi' => 'bg-amber-100 text-amber-800',
            'stok_tersedia' => 'bg-emerald-100 text-emerald-800',
            'sudah_diresepkan' => 'bg-slate-100 text-slate-700',
            default => 'bg-slate-100 text-slate-700',
        };
    }

    /**
     * Mengembalikan class warna badge untuk ketersediaan stok obat.
     */
    public static function stockClass(int $stock, int $minStock): string
    {
        if ($stock <= 0) {
            return 'bg-rose-100 text-rose-700';
        }
        if ($stock <= $minStock) {
            return 'bg-amber-100 text-amber-700';
        }

        return 'bg-emerald-100 text-emerald-700';
    }

    /**
     * Mengembalikan class warna badge untuk status resep pasien.
     */
    public static function prescriptionClass(string $status): string
    {
        return $status === 'selesai'
            ? 'bg-emerald-100 text-emerald-800'
            : 'bg-blue-100 text-blue-800';
    }
}
