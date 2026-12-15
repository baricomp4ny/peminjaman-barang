<?php

namespace App\Services;

use SimpleSoftwareIO\QrCode\Generator;

/**
 * Pembuatan QR (SVG).
 * Isi QR unit = alamat {APP_URL}/u/{kode_unit} (dipindai kamera HP → form ajuan; scan admin mengambil kodenya).
 * Isi QR peminjaman = kode_peminjaman (PJM-…).
 */
class QrService
{
    /** Isi QR label unit. Memakai APP_URL (bukan host request) supaya label yang dicetak dari localhost tetap benar. */
    public function isiUnit(string $kodeUnit): string
    {
        return rtrim((string) config('app.url'), '/').'/u/'.rawurlencode($kodeUnit);
    }

    public function svg(string $isi, int $ukuran = 160): string
    {
        return (string) (new Generator)
            ->format('svg')
            ->size($ukuran)
            ->margin(1)
            ->errorCorrection('M')
            ->generate($isi);
    }
}
