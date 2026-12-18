<?php

namespace Tests\Feature\Transaksi;

use App\Models\Barang;
use App\Models\Peminjaman;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\Concerns\DataPeminjaman;
use Tests\TestCase;

/**
 * Klik "Kirim Ajuan" dua kali: hanya satu ajuan yang dibuat, dan kedua kiriman
 * diarahkan ke halaman status ajuan yang sama (kode + QR tetap terlihat).
 */
class KirimAjuanGandaTest extends TestCase
{
    use DataPeminjaman, RefreshDatabase;

    private Barang $barang;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::parse('2026-10-15 10:00'));
        Notification::fake();
        $this->barang = $this->buatBarang('PIP', 3, 'Pipet');
    }

    private function dataAjuan(array $ubah = []): array
    {
        return array_merge([
            'name' => 'Budi Santoso', 'nomor_identitas' => 'J0301209876', 'email' => 'budi@contoh.test', 'no_hp' => '081234567890',
            'tujuan' => 'Praktikum kultur jaringan', 'setuju_syarat' => '1',
            'kategori_pemakaian' => 'laboratorium',
            'tanggal_pinjam' => '2026-10-16', 'jam_pinjam' => '08:30',
            'tanggal_rencana_kembali' => '2026-10-17', 'jam_rencana_kembali' => '15:00',
            'items' => [['barang_id' => $this->barang->id, 'jumlah' => 1]],
        ], $ubah);
    }

    public function test_form_membawa_token_dan_tombol_terkunci_saat_mengirim(): void
    {
        $this->get('/ajuan')
            ->assertOk()
            ->assertSee('name="token_ajuan"', false)
            ->assertSee('Mengirim…');
    }

    public function test_kiriman_ganda_dengan_token_sama_hanya_membuat_satu_ajuan(): void
    {
        $data = $this->dataAjuan(['token_ajuan' => (string) Str::ulid()]);

        $pertama = $this->post('/ajuan', $data);
        $kedua = $this->post('/ajuan', $data);

        $this->assertSame(1, Peminjaman::count());
        $kode = Peminjaman::first()->kode_peminjaman;
        $pertama->assertRedirect(route('peminjam.status.show', $kode));
        $kedua->assertRedirect(route('peminjam.status.show', $kode))->assertSessionHasNoErrors();

        // Halaman status (kode + QR) tetap bisa dibuka, tidak dilempar ke form Cek Status
        $this->get(route('peminjam.status.show', $kode))->assertOk()->assertSee($kode);
    }

    public function test_surat_kiriman_kedua_tidak_ikut_tersimpan(): void
    {
        $data = $this->dataAjuan(['token_ajuan' => (string) Str::ulid()]);

        $this->post('/ajuan', $data + ['surat_peminjaman' => UploadedFile::fake()->create('surat.pdf', 50, 'application/pdf')]);
        $this->post('/ajuan', $data + ['surat_peminjaman' => UploadedFile::fake()->create('surat.pdf', 50, 'application/pdf')]);

        $this->assertCount(1, Storage::disk('local')->files('surat'));
    }

    public function test_token_berbeda_tetap_membuat_ajuan_baru(): void
    {
        $this->post('/ajuan', $this->dataAjuan(['token_ajuan' => (string) Str::ulid()]))->assertSessionHasNoErrors();
        $this->post('/ajuan', $this->dataAjuan(['token_ajuan' => (string) Str::ulid()]))->assertSessionHasNoErrors();

        $this->assertSame(2, Peminjaman::count());
    }

    public function test_token_dipakai_lagi_bila_kiriman_pertama_gagal_validasi(): void
    {
        $token = (string) Str::ulid();

        $this->post('/ajuan', $this->dataAjuan(['token_ajuan' => $token, 'tujuan' => '']))->assertSessionHasErrors('tujuan');
        $this->post('/ajuan', $this->dataAjuan(['token_ajuan' => $token]))->assertSessionHasNoErrors();

        $this->assertSame(1, Peminjaman::count());
    }

    public function test_token_tidak_valid_ditolak_dan_tanpa_token_tetap_bisa(): void
    {
        $this->post('/ajuan', $this->dataAjuan(['token_ajuan' => 'bukan-token']))->assertSessionHasErrors('token_ajuan');
        // Halaman form lama (sebelum ada token) tetap bisa mengirim
        $this->post('/ajuan', $this->dataAjuan())->assertSessionHasNoErrors();

        $this->assertSame(1, Peminjaman::count());
    }

    public function test_route_kirim_ajuan_dan_cek_status_memakai_kunci_sesi(): void
    {
        // Kiriman dari sesi yang sama diproses bergantian supaya tidak saling menimpa session
        $this->assertNotNull(Route::getRoutes()->getByName('peminjam.ajuan.store')->locksFor());
        $this->assertNotNull(Route::getRoutes()->getByName('peminjam.status.cek')->locksFor());
    }
}
