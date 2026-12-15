<?php

namespace App\Http\Controllers\Peminjam;

use App\Http\Controllers\Controller;
use App\Models\UnitBarang;
use Illuminate\Http\RedirectResponse;

/**
 * Tujuan QR label unit (https://…/u/{kode}): peminjam memindai label dengan kamera HP
 * lalu langsung dibawa ke form ajuan dengan jenis alat unit itu sudah terpilih.
 */
class PindaiUnitController extends Controller
{
    public function __invoke(string $kode): RedirectResponse
    {
        $unit = UnitBarang::where('kode_unit', strtoupper($kode))->first();

        if (! $unit) {
            return redirect()->route('peminjam.katalog.index')
                ->with('error', "Kode alat {$kode} tidak dikenal. Silakan pilih alat dari katalog.");
        }

        // Ketersediaan tetap dicek di form ajuan (unit ini bisa saja sedang dipinjam)
        return redirect()->route('peminjam.ajuan.create', ['barang_id' => $unit->barang_id]);
    }
}
