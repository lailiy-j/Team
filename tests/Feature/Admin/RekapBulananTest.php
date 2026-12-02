<?php

namespace Tests\Feature\Admin;

use App\Models\Order;
use App\Models\PrintJob;
use App\Models\User;
use App\Services\RekapBulanan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use OpenSpout\Reader\XLSX\Reader;
use Tests\TestCase;
use ZipArchive;

class RekapBulananTest extends TestCase
{
    use RefreshDatabase;

    private User $pelanggan;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::create(2026, 11, 23, 10, 0, 0, 'Asia/Jakarta'));
        $this->pelanggan = $this->pelanggan();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    /**
     * Pesanan dengan waktu tertentu (waktu ditulis dalam WIB).
     *
     * @param array<int, array{0: string, 1: int, 2: int}> $produk [nama, harga, qty]
     */
    private function pesanan(string $status, string $masukWib, ?string $lunasWib = null, array $produk = [], int $cetak = 0, array $ubah = []): Order
    {
        $o = (new Order())->forceFill($ubah + [
            'user_id' => $this->pelanggan->id, 'nama' => 'Ainun Rara', 'whatsapp' => '081234567890',
            'sumber' => 'web', 'bukti_path' => 'bukti/x.jpg',
        ]);
        $o->status = $status;
        $o->total = 0;
        // Disimpan dalam zona aplikasi (UTC), seperti now() di aplikasi asli
        $o->created_at = Carbon::parse($masukWib, 'Asia/Jakarta')->setTimezone(config('app.timezone'));
        $o->verified_at = $lunasWib ? Carbon::parse($lunasWib, 'Asia/Jakarta')->setTimezone(config('app.timezone')) : null;
        if ($lunasWib) {
            $o->kode = 'AM-' . Carbon::parse($lunasWib)->format('ymd') . '-' . str_pad((string) (Order::count() + 1), 4, '0', STR_PAD_LEFT);
        }
        $o->save();

        $total = 0;
        foreach ($produk as [$nama, $harga, $qty]) {
            $o->items()->create(['nama' => $nama, 'harga' => $harga, 'qty' => $qty, 'subtotal' => $harga * $qty]);
            $total += $harga * $qty;
        }
        if ($cetak) {
            $job = new PrintJob([
                'user_id' => $this->pelanggan->id, 'file_path' => 'cetak/a.pdf', 'file_nama' => 'Skripsi.pdf',
                'jenis' => 'bw', 'ukuran' => 'A4', 'halaman' => '1-' . $cetak, 'salinan' => 2,
            ]);
            $job->order_id = $o->id;
            $job->jumlah_halaman = $cetak;
            $job->tarif = 200;
            $job->harga = $cetak * 2 * 200;
            $job->save();
            $total += $job->harga;
        }

        $o->total = $total;
        $o->save();

        return $o;
    }

    /** Baca semua sheet dari file xlsx: [nama sheet => daftar baris]. */
    private function baca(string $isiFile): array
    {
        $path = tempnam(sys_get_temp_dir(), 'uji') . '.xlsx';
        file_put_contents($path, $isiFile);

        $reader = new Reader();
        $reader->open($path);
        $hasil = [];
        foreach ($reader->getSheetIterator() as $sheet) {
            foreach ($sheet->getRowIterator() as $row) {
                $hasil[$sheet->getName()][] = $row->toArray();
            }
        }
        $reader->close();
        @unlink($path);

        return $hasil;
    }

    private function unduh(string $bulan): \Illuminate\Testing\TestResponse
    {
        return $this->actingAs($this->admin())->get('/admin/rekap?bulan=' . $bulan);
    }

    public function test_rekap_bulanan_berisi_lima_sheet_dengan_angka_benar(): void
    {
        // November (WIB)
        $this->pesanan(Order::SELESAI, '2026-11-02 09:00', '2026-11-02 10:00', [['Pulpen Gel', 3500, 4], ['Buku Tulis', 4000, 2]]);
        $this->pesanan(Order::DIPROSES, '2026-11-05 14:00', '2026-11-05 15:00', [['Pulpen Gel', 3500, 2]], cetak: 10, ubah: ['sumber' => 'chatbot']);
        $this->pesanan(Order::MENUNGGU, '2026-11-20 08:00', null, [['Buku Tulis', 4000, 1]]);
        $this->pesanan(Order::DITOLAK, '2026-11-21 08:00', null, [['Pulpen Gel', 3500, 1]], ubah: ['alasan_tolak' => 'Nominal kurang']);
        // 1 Nov 01:00 WIB = 31 Okt 18:00 UTC → tetap masuk November
        $this->pesanan(Order::SIAP, '2026-11-01 01:00', '2026-11-01 02:00', [['Map Plastik', 3000, 1]]);
        // Oktober → tidak ikut
        $this->pesanan(Order::SELESAI, '2026-10-30 09:00', '2026-10-30 10:00', [['Pulpen Gel', 3500, 50]]);

        $res = $this->unduh('2026-11')->assertOk()->assertDownload('Rekap-Abadi-Makmur-2026-11.xlsx');
        $data = $this->baca($res->streamedContent() ?: file_get_contents($res->baseResponse->getFile()->getPathname()));

        $this->assertSame(['Ringkasan', 'Pesanan', 'Harian', 'Produk Terjual', 'Cetak'], array_keys($data));

        // Ringkasan: label => nilai
        $ringkasan = collect($data['Ringkasan'])->filter(fn ($r) => count($r) >= 2)->mapWithKeys(fn ($r) => [trim((string) $r[0], " \u{2003}") => $r[1]]);
        $this->assertSame(5, $ringkasan['Total pesanan masuk']);
        $this->assertSame(1, $ringkasan['dari Chatbot']);
        $this->assertSame(1, $ringkasan['Menunggu verifikasi']);
        $this->assertSame(3, $ringkasan['Terverifikasi (diproses / siap / selesai)']);
        $this->assertSame(1, $ringkasan['Ditolak']);
        $this->assertSame(3, $ringkasan['Pesanan lunas']);
        $this->assertSame(14000 + 8000 + 7000 + 3000, $ringkasan['Pendapatan produk']);
        $this->assertSame(4000, $ringkasan['Pendapatan cetak']);
        $this->assertSame(36000, $ringkasan['TOTAL PENDAPATAN']);
        $this->assertSame(12000, $ringkasan['Rata-rata per pesanan']);
        $this->assertSame(9, $ringkasan['Barang terjual (pcs)']);
        $this->assertSame(20, $ringkasan['Lembar dicetak']);
        $this->assertSame('Pulpen Gel (6 pcs)', $ringkasan['Produk terlaris']);

        // Pesanan: header + 5 pesanan + TOTAL, urut tanggal masuk
        $pesanan = $data['Pesanan'];
        $this->assertSame('Order ID', $pesanan[0][2]);
        $this->assertCount(7, $pesanan);
        $this->assertSame('Siap Diambil', $pesanan[1][10]);
        $this->assertSame('2026-11-01 01:00', $pesanan[1][1]->format('Y-m-d H:i'));
        $this->assertSame('Ditolak: Nominal kurang', $pesanan[5][12]);
        $this->assertSame('TOTAL (5 pesanan)', $pesanan[6][0]);

        // Harian: 30 hari November + TOTAL
        $this->assertCount(1 + 30 + 1, $data['Harian']);
        $this->assertSame(36000, end($data['Harian'])[5]);

        // Produk terjual: urut terlaris
        $this->assertSame(['Pulpen Gel', 6, 21000], array_slice($data['Produk Terjual'][1], 1, 3));
        $this->assertSame('Buku Tulis', $data['Produk Terjual'][2][1]);

        // Cetak: 1 baris dari pesanan lunas
        $this->assertSame('Skripsi.pdf', $data['Cetak'][1][4]);
        $this->assertSame(20, $data['Cetak'][1][10]);
    }

    public function test_bulan_kosong_tetap_menghasilkan_file_rapi(): void
    {
        $res = $this->unduh('2026-06')->assertOk();
        $data = $this->baca(file_get_contents($res->baseResponse->getFile()->getPathname()));

        $this->assertCount(2, $data['Pesanan']); // header + TOTAL
        $this->assertCount(1 + 30 + 1, $data['Harian']);
    }

    public function test_nama_berawalan_sama_dengan_tidak_menjadi_rumus(): void
    {
        $this->pesanan(Order::SELESAI, '2026-11-02 09:00', '2026-11-02 10:00', [['Pulpen', 1000, 1]], ubah: [
            'nama' => '=HYPERLINK("http://jahat.test","klik")',
        ]);

        $res = $this->unduh('2026-11')->assertOk();
        $path = $res->baseResponse->getFile()->getPathname();
        $copy = tempnam(sys_get_temp_dir(), 'uji');
        copy($path, $copy);

        $zip = new ZipArchive();
        $zip->open($copy);
        $sheetPesanan = $zip->getFromName('xl/worksheets/sheet2.xml');
        $zip->close();
        @unlink($copy);

        $this->assertStringNotContainsString('<f>', $sheetPesanan);
        $this->assertStringContainsString('HYPERLINK', $sheetPesanan);
    }

    public function test_validasi_dan_hak_akses(): void
    {
        $this->unduh('2026-12')->assertSessionHasErrors('bulan'); // bulan depan
        $this->unduh('november')->assertSessionHasErrors('bulan');

        // Tanpa ?bulan = bulan ini
        $this->actingAs($this->admin())->get('/admin/rekap')->assertOk()->assertDownload('Rekap-Abadi-Makmur-2026-11.xlsx');

        $this->actingAs($this->pelanggan)->get('/admin/rekap?bulan=2026-11')->assertRedirect(route('admin.login'));
    }

    public function test_tombol_rekap_ada_di_dashboard(): void
    {
        $this->actingAs($this->admin())->get('/admin')
            ->assertSee(route('admin.rekap'), false)
            ->assertSee('Unduh Excel');
    }

    public function test_nama_file(): void
    {
        $this->assertSame('Rekap-Abadi-Makmur-2026-01.xlsx', (new RekapBulanan())->namaFile(2026, 1));
    }
}
