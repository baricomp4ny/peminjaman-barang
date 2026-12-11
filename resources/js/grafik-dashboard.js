/**
 * Grafik admin: Dashboard & Laporan Statistik (Chart.js, lewat Vite — bukan CDN).
 * Chart.js dimuat terpisah (dynamic import) hanya saat Dashboard dibuka, supaya halaman lain tetap ringan.
 * Satu seri per grafik → satu warna Marian, tanpa legenda; angka lengkap ada di tooltip & tabel.
 */
const BIRU = '#263C92'; // marian-800
const GRID = '#EEF1FB'; // marian-50, garis bantu samar
const TEKS = '#4863C4'; // marian-500

function opsi(horizontal, satuan) {
    const sumbuNilai = { beginAtZero: true, ticks: { precision: 0, color: TEKS }, grid: { color: GRID }, border: { display: false } };
    const sumbuLabel = { ticks: { color: TEKS }, grid: { display: false }, border: { display: false } };

    return {
        indexAxis: horizontal ? 'y' : 'x',
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: { display: false },
            tooltip: {
                backgroundColor: '#131E4A',
                padding: 10,
                displayColors: false,
                callbacks: { label: (ctx) => `${horizontal ? ctx.parsed.x : ctx.parsed.y} ${satuan}` },
            },
        },
        scales: horizontal ? { x: sumbuNilai, y: sumbuLabel } : { x: sumbuLabel, y: sumbuNilai },
    };
}

function batang(nilai) {
    // Batang tipis dengan ujung data membulat 4px
    return [{ data: nilai, backgroundColor: BIRU, hoverBackgroundColor: '#1E2F72', borderRadius: 4, borderSkipped: 'start', maxBarThickness: 28 }];
}

/**
 * Grafik batang generik: daftar = [{ ref, label, nilai, horizontal, satuan }].
 * Dipakai Dashboard (per bulan, Most Borrowed, frekuensi) dan Laporan Statistik Pemakaian.
 * Canvas dicari lewat x-ref; grafik yang canvas-nya tidak ada (data kosong) dilewati.
 */
export default (daftar) => ({
    async init() {
        const { Chart, BarController, BarElement, CategoryScale, LinearScale, Tooltip } = await import('chart.js');
        Chart.register(BarController, BarElement, CategoryScale, LinearScale, Tooltip);

        for (const g of daftar) {
            const kanvas = this.$refs[g.ref];
            if (!kanvas) continue;
            new Chart(kanvas, {
                type: 'bar',
                data: { labels: g.label, datasets: batang(g.nilai) },
                options: opsi(!!g.horizontal, g.satuan),
            });
        }
    },
});
