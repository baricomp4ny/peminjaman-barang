<?php

namespace App\Services;

use App\Enums\KondisiUnit;
use App\Enums\StatusUnit;
use App\Exceptions\PeminjamanException;
use App\Models\Barang;
use App\Models\Peminjaman;
use App\Models\RiwayatKondisiUnit;
use App\Models\UnitBarang;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/** Satu pintu untuk mengubah kondisi/status unit sekaligus mencatat riwayatnya. */
class KondisiUnitService
{
    /**
     * Ubah kondisi & status unit; riwayat hanya ditulis bila ada yang berubah.
     * Dipanggil di dalam transaksi pemanggil (pengembalian / ubah unit).
     */
    public function catat(
        UnitBarang $unit,
        KondisiUnit $kondisi,
        StatusUnit $status,
        string $jenis,
        ?User $admin = null,
        ?string $keterangan = null,
        ?Peminjaman $peminjaman = null,
    ): ?RiwayatKondisiUnit {
        $kondisiLama = $unit->kondisi;
        $statusLama = $unit->status;

        $unit->update(['kondisi' => $kondisi, 'status' => $status]);

        if ($kondisiLama === $kondisi && $statusLama === $status) {
            return null;
        }

        return RiwayatKondisiUnit::create([
            'unit_barang_id' => $unit->id,
            'jenis' => $jenis,
            'kondisi_lama' => $kondisiLama,
            'kondisi_baru' => $kondisi,
            'status_lama' => $statusLama,
            'status_baru' => $status,
            'keterangan' => $keterangan,
            'dicatat_oleh' => $admin?->id,
            'peminjaman_id' => $peminjaman?->id,
        ]);
    }

    /** Unit selesai diperbaiki → kondisi baik & tersedia lagi. Hanya untuk unit berstatus perbaikan. */
    public function perbaikanSelesai(UnitBarang $unit, User $admin, string $keterangan): RiwayatKondisiUnit
    {
        return DB::transaction(function () use ($unit, $admin, $keterangan) {
            // Kunci baris supaya dua klik bersamaan tidak mencatat dua kali
            $unit = UnitBarang::lockForUpdate()->findOrFail($unit->id);

            if ($unit->status !== StatusUnit::Perbaikan) {
                throw new PeminjamanException("Unit {$unit->kode_unit} tidak sedang dalam perbaikan.");
            }

            return $this->catat($unit, KondisiUnit::Baik, StatusUnit::Tersedia, 'perbaikan_selesai', $admin, $keterangan);
        });
    }

    /**
     * Stok jumlah (tanpa kode unit): ubah kondisi sejumlah unit sekaligus,
     * mis. 2 gunting rusak → baik setelah diperbaiki. Unit yang sedang dipinjam tidak ikut diubah.
     * Setiap unit dicatat di riwayat kondisi. Mengembalikan jumlah unit yang diubah.
     */
    public function ubahStokJumlah(Barang $barang, KondisiUnit $dari, KondisiUnit $menjadi, int $jumlah, User $admin, string $keterangan): int
    {
        if ($barang->menggunakanQr()) {
            throw new PeminjamanException("{$barang->nama} memakai QR per unit. Ubah kondisinya lewat menu Unit & Kondisi.");
        }

        return DB::transaction(function () use ($barang, $dari, $menjadi, $jumlah, $admin, $keterangan) {
            // Kunci unit yang akan diubah supaya dua admin tidak mengubah unit yang sama bersamaan
            $unit = UnitBarang::where('barang_id', $barang->id)
                ->where('kondisi', $dari)
                ->where('status', '!=', StatusUnit::Dipinjam)
                ->orderBy('id')
                ->limit($jumlah)
                ->lockForUpdate()
                ->get();

            if ($unit->count() < $jumlah) {
                throw new PeminjamanException("Stok {$barang->nama} berkondisi {$dari->label()} yang tidak sedang dipinjam hanya {$unit->count()} unit.");
            }

            // Rusak → baik dicatat sebagai perbaikan selesai; perubahan lain sebagai ubah manual
            $jenis = $dari === KondisiUnit::Rusak && $menjadi === KondisiUnit::Baik ? 'perbaikan_selesai' : 'ubah_manual';
            foreach ($unit as $u) {
                $this->catat($u, $menjadi, $menjadi->statusUnit(), $jenis, $admin, $keterangan);
            }

            return $unit->count();
        });
    }
}
