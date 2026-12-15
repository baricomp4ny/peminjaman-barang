<?php

namespace Tests\Feature;

use App\Models\Barang;
use App\Services\QrService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\DataPeminjaman;
use Tests\TestCase;

class QrPindaiUnitTest extends TestCase
{
    use DataPeminjaman, RefreshDatabase;

    private Barang $proyektor;

    protected function setUp(): void
    {
        parent::setUp();
        $this->proyektor = $this->buatBarang('PRJ', 2, 'Proyektor');
    }

    public function test_isi_qr_unit_memakai_app_url(): void
    {
        config(['app.url' => 'https://inventaris.example.ac.id/']);

        $this->assertSame('https://inventaris.example.ac.id/u/PRJ-001', app(QrService::class)->isiUnit('PRJ-001'));
    }

    public function test_scan_label_dengan_hp_membuka_form_ajuan_alat_itu(): void
    {
        $this->get('/u/PRJ-002')->assertRedirect(route('peminjam.ajuan.create', ['barang_id' => $this->proyektor->id]));
        // Huruf kecil (mis. diketik manual) tetap dikenali
        $this->get('/u/prj-002')->assertRedirect(route('peminjam.ajuan.create', ['barang_id' => $this->proyektor->id]));

        $this->get(route('peminjam.ajuan.create', ['barang_id' => $this->proyektor->id]))->assertOk();
    }

    public function test_kode_tidak_dikenal_kembali_ke_katalog_dengan_pesan(): void
    {
        $this->get('/u/XYZ-999')->assertRedirect(route('peminjam.katalog.index'))->assertSessionHas('error');
        $this->get('/u/kode<script>')->assertNotFound();
    }
}
