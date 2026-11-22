<x-app-layout>
    <x-slot name="header"><span class="text-sm text-marian-500">Data Barang</span></x-slot>

    <x-admin.judul :judul="$barang->nama" :kembali="route('admin.barang.index')">
        <x-link-button variant="secondary" :href="route('admin.unit.label', ['barang_id' => $barang->id])" target="_blank">Cetak Label QR</x-link-button>
        <x-link-button variant="secondary" :href="route('admin.barang.edit', $barang)">Ubah</x-link-button>
        <x-link-button :href="route('admin.unit.create', ['barang_id' => $barang->id])">+ Tambah Unit</x-link-button>
    </x-admin.judul>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="rounded-3xl bg-white p-6 shadow-lembut ring-1 ring-marian-100">
            @if ($barang->foto)
                <img src="{{ Storage::url($barang->foto) }}" alt="Foto {{ $barang->nama }}" class="mb-4 aspect-video w-full rounded object-cover">
            @endif
            <dl class="space-y-3 text-sm">
                <div><dt class="text-marian-500">Kode</dt><dd class="font-mono font-medium">{{ $barang->kode }}</dd></div>
                <div><dt class="text-marian-500">Kategori</dt><dd class="font-medium">{{ $barang->kategori->nama }}</dd></div>
                <div><dt class="text-marian-500">Deskripsi</dt><dd>{{ $barang->deskripsi ?: '—' }}</dd></div>
                <div>
                    <dt class="text-marian-500">Metode Pencatatan</dt>
                    <dd>{{ $barang->metode_pencatatan->label() }}</dd>
                </div>
                <div>
                    <dt class="text-marian-500">Stok</dt>
                    <dd>{{ $unit->where('status', 'tersedia')->where('kondisi', \App\Enums\KondisiUnit::Baik)->count() }} tersedia dari {{ $unit->count() }} unit</dd>
                </div>
            </dl>
        </div>

        <div class="rounded-3xl bg-white shadow-lembut ring-1 ring-marian-100 lg:col-span-2">
            <div class="border-b px-4 py-3 font-semibold text-marian-900">{{ $barang->menggunakanQr() ? 'Unit Ber-QR' : 'Rincian Stok Berdasarkan Jumlah' }}</div>
            @if (! $barang->menggunakanQr())
                <div class="grid gap-3 p-4 sm:grid-cols-2 lg:grid-cols-4">
                    @forelse ($ringkasanStok as $stok)
                        <div class="rounded-2xl bg-marian-50 p-4">
                            <div class="text-xs text-marian-600">{{ $stok->kondisi->label() }} · {{ $stok->status->label() }}</div>
                            <div class="mt-1 text-2xl font-bold text-marian-900">{{ $stok->jumlah }}</div>
                        </div>
                    @empty
                        <p class="text-sm text-marian-500">Belum ada stok. Tambahkan jumlah unit untuk mulai mencatat persediaan.</p>
                    @endforelse
                </div>
            @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-marian-100 text-sm">
                    <thead class="bg-marian-50 text-left text-xs font-semibold uppercase text-marian-500">
                        <tr>
                            <th class="px-4 py-3">Kode QR</th>
                            <th class="px-4 py-3">Kondisi</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-marian-50">
                        @forelse ($unit as $u)
                            <tr>
                                <td class="whitespace-nowrap px-4 py-3 font-mono font-medium">{{ $u->kode_unit ?? '— (stok jumlah)' }}</td>
                                <td class="px-4 py-3"><x-admin.badge :value="$u->kondisi" /></td>
                                <td class="px-4 py-3"><x-admin.badge :value="$u->status" /></td>
                                <td class="space-x-3 whitespace-nowrap px-4 py-3 text-right">
                                    @if ($u->status === \App\Enums\StatusUnit::Perbaikan)
                                    <a href="{{ route('admin.unit.edit', $u) }}#perbaikan" class="font-semibold text-marian-900 hover:underline">Perbaikan selesai</a>
                                @endif
                                <a href="{{ route('admin.unit.edit', $u) }}" class="font-medium text-indigo-600 hover:text-indigo-800">Ubah</a>
                                    <x-admin.hapus :action="route('admin.unit.destroy', $u)" :nama="($u->kode_unit ? 'unit '.$u->kode_unit : 'stok '.$barang->nama)" />
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="px-4 py-8 text-center text-marian-500">Belum ada stok. Klik "Tambah Unit" untuk menambahkan jumlah stok.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @endif
        </div>
    </div>

    <section class="mt-6 rounded-3xl bg-white shadow-lembut ring-1 ring-marian-100">
        <div class="border-b px-4 py-3">
            <h2 class="font-semibold text-marian-900">Riwayat Peminjaman</h2>
            <p class="mt-1 text-xs text-marian-500">Transaksi yang sudah mencatat serah-terima unit {{ $barang->nama }}.</p>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-marian-100 text-sm">
                <thead class="bg-marian-50 text-left text-xs font-semibold uppercase text-marian-500">
                    <tr>
                        <th class="px-4 py-3">Tanggal Serah-terima</th>
                        <th class="px-4 py-3">Peminjam</th>
                        <th class="px-4 py-3">Jumlah Unit</th>
                        <th class="px-4 py-3">Kode Unit</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3">Transaksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-marian-50">
                    @forelse ($riwayat as $item)
                        <tr>
                            <td class="whitespace-nowrap px-4 py-3">{{ $item->diserahkan_pada?->translatedFormat('d M Y H:i') ?? '—' }}</td>
                            <td class="px-4 py-3">{{ $item->peminjam->name }}</td>
                            <td class="px-4 py-3">{{ $item->peminjamanUnit->count() }} unit</td>
                            <td class="px-4 py-3 font-mono text-xs">{{ $item->peminjamanUnit->map(fn ($baris) => $baris->unitBarang->kode_unit)->join(', ') }}</td>
                            <td class="px-4 py-3"><x-admin.badge :value="$item->status" /></td>
                            <td class="whitespace-nowrap px-4 py-3">
                                <a href="{{ route('admin.peminjaman.show', $item) }}" class="font-medium text-indigo-600 hover:underline">
                                    {{ $item->kode_peminjaman }}
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-6 text-center text-marian-500">Belum ada unit jenis barang ini yang pernah diserahkan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($riwayat->hasPages())
            <div class="p-4">{{ $riwayat->links() }}</div>
        @endif
    </section>
</x-app-layout>
