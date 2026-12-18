<?php

namespace Tests\Feature\Admin;

use App\Enums\KondisiUnit;
use App\Enums\MetodePencatatan;
use App\Enums\StatusUnit;
use App\Models\Barang;
use App\Models\Kategori;
use App\Models\RiwayatKondisiUnit;
use App\Models\UnitBarang;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\Concerns\DataPeminjaman;
use Tests\TestCase;

/** Stok jumlah (tanpa kode unit): ubah kondisi sejumlah unit sekaligus, mis. perbaikan gunting selesai. */
class UbahKondisiStokTest extends TestCase
{
    use DataPeminjaman, RefreshDatabase;

    private User $admin;

    private Barang $gunting;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(now()->setDate(2026, 10, 10)->setTime(10, 0));
        Notification::fake();
        $this->admin = User::factory()->admin()->create();
        $kategori = Kategori::firstOrCreate(['nama' => 'Umum']);
        $this->gunting = Barang::create([
            'kategori_id' => $kategori->id, 'kode' => 'GNT', 'nama' => 'Gunting',
            'metode_pencatatan' => MetodePencatatan::Jumlah,
        ]);
        // 3 baik tersedia, 3 rusak (perbaikan), 1 baik dipinjam
        foreach ([[3, 'baik', 'tersedia'], [3, 'rusak', 'perbaikan'], [1, 'baik', 'dipinjam']] as [$n, $kondisi, $status]) {
            for ($i = 0; $i < $n; $i++) {
                UnitBarang::create(['barang_id' => $this->gunting->id, 'kode_unit' => null, 'kondisi' => $kondisi, 'status' => $status]);
            }
        }
    }

    private function jumlah(string $kondisi, string $status): int
    {
        return UnitBarang::where('barang_id', $this->gunting->id)->where('kondisi', $kondisi)->where('status', $status)->count();
    }

    private function ubah(array $data)
    {
        return $this->actingAs($this->admin)->post(route('admin.barang.ubah-kondisi', $this->gunting), $data + ['keterangan' => 'Diasah ulang, sudah tajam']);
    }

    public function test_detail_stok_jumlah_menampilkan_form_ubah_kondisi(): void
    {
        $this->actingAs($this->admin)->get(route('admin.barang.show', $this->gunting))
            ->assertOk()
            ->assertSee('Ubah Kondisi Stok')
            ->assertSee('Rusak (3 unit)')
            ->assertSee('Riwayat Kondisi Stok');

        $this->get(route('admin.unit.index'))->assertSee('Perbaikan selesai')->assertSee('Ubah kondisi');
    }

    public function test_perbaikan_selesai_sebagian_dan_tercatat_di_riwayat(): void
    {
        $this->ubah(['dari' => 'rusak', 'menjadi' => 'baik', 'jumlah' => 2])
            ->assertRedirect(route('admin.barang.show', $this->gunting))
            ->assertSessionHas('success', '2 unit Gunting diubah dari Rusak menjadi Baik.');

        $this->assertSame(5, $this->jumlah('baik', 'tersedia'));
        $this->assertSame(1, $this->jumlah('rusak', 'perbaikan'));
        $this->assertSame(2, RiwayatKondisiUnit::where('jenis', 'perbaikan_selesai')->where('dicatat_oleh', $this->admin->id)->count());

        // Riwayat digabung menjadi satu baris "2 unit"
        $this->get(route('admin.barang.show', $this->gunting))->assertSee('Diasah ulang, sudah tajam')->assertSee('2 unit');
    }

    public function test_tandai_rusak_dan_hilang_tidak_menyentuh_unit_dipinjam(): void
    {
        $this->ubah(['dari' => 'baik', 'menjadi' => 'hilang', 'jumlah' => 3])->assertSessionHasNoErrors();

        $this->assertSame(0, $this->jumlah('baik', 'tersedia'));
        $this->assertSame(3, $this->jumlah('hilang', 'hilang'));
        $this->assertSame(1, $this->jumlah('baik', 'dipinjam'));
        $this->assertSame(3, RiwayatKondisiUnit::where('jenis', 'ubah_manual')->count());
    }

    public function test_jumlah_melebihi_stok_kondisi_asal_ditolak(): void
    {
        // Baik yang tidak dipinjam hanya 3 (1 unit sedang dipinjam)
        $this->ubah(['dari' => 'baik', 'menjadi' => 'rusak', 'jumlah' => 4])
            ->assertSessionHas('error', 'Stok Gunting berkondisi Baik yang tidak sedang dipinjam hanya 3 unit.');

        $this->assertSame(3, $this->jumlah('baik', 'tersedia'));
        $this->assertSame(0, RiwayatKondisiUnit::count());
    }

    public function test_validasi_input(): void
    {
        $this->ubah(['dari' => 'rusak', 'menjadi' => 'rusak', 'jumlah' => 1])->assertSessionHasErrors('menjadi');
        $this->ubah(['dari' => 'rusak', 'menjadi' => 'baik', 'jumlah' => 0])->assertSessionHasErrors('jumlah');
        $this->ubah(['dari' => 'rusak', 'menjadi' => 'baik', 'jumlah' => 1, 'keterangan' => ''])->assertSessionHasErrors('keterangan');
        $this->ubah(['dari' => 'patah', 'menjadi' => 'baik', 'jumlah' => 1])->assertSessionHasErrors('dari');
    }

    public function test_alat_ber_qr_ditolak(): void
    {
        $mikroskop = $this->buatBarang('MKR', 2, 'Mikroskop');

        $this->actingAs($this->admin)->post(route('admin.barang.ubah-kondisi', $mikroskop), [
            'dari' => 'baik', 'menjadi' => 'rusak', 'jumlah' => 1, 'keterangan' => 'Lensa retak',
        ])->assertSessionHas('error', 'Mikroskop memakai QR per unit. Ubah kondisinya lewat menu Unit & Kondisi.');

        $this->assertSame(0, UnitBarang::where('barang_id', $mikroskop->id)->where('kondisi', KondisiUnit::Rusak)->count());
    }

    public function test_peringatan_bila_ajuan_disetujui_kekurangan_stok(): void
    {
        // Kapasitas 4 gunting baik (3 tersedia + 1 dipinjam); ajuan disetujui memakai 4, jadi 1 rusak membuat stok kurang
        $this->buatPeminjaman(User::factory()->create(), 'disetujui', '2026-10-12', '2026-10-13', [$this->gunting->id => 4]);

        $this->ubah(['dari' => 'baik', 'menjadi' => 'rusak', 'jumlah' => 1])
            ->assertSessionHas('success')
            ->assertSessionHas('error', fn ($pesan) => str_contains((string) $pesan, 'stok tidak lagi cukup'));
        $this->assertSame(4, UnitBarang::where('barang_id', $this->gunting->id)->where('status', StatusUnit::Perbaikan)->count());
    }

    public function test_hanya_admin(): void
    {
        $this->post(route('admin.barang.ubah-kondisi', $this->gunting), ['dari' => 'rusak', 'menjadi' => 'baik', 'jumlah' => 1, 'keterangan' => 'Coba tanpa login'])
            ->assertRedirect(route('login'));
        $this->assertSame(3, $this->jumlah('rusak', 'perbaikan'));
    }
}
