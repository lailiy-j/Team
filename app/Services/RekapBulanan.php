<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PrintJob;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use OpenSpout\Common\Entity\Cell;
use OpenSpout\Common\Entity\Cell\StringCell;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Border;
use OpenSpout\Common\Entity\Style\BorderPart;
use OpenSpout\Common\Entity\Style\CellAlignment;
use OpenSpout\Common\Entity\Style\CellVerticalAlignment;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\AutoFilter;
use OpenSpout\Writer\XLSX\Entity\SheetView;
use OpenSpout\Writer\XLSX\Options;
use OpenSpout\Writer\XLSX\Writer;

/**
 * Rekap penjualan 1 bulan ke file Excel (.xlsx), 5 sheet yang sudah rapi:
 *  1. Ringkasan      — angka utama bulan itu
 *  2. Pesanan        — semua pesanan yang MASUK bulan itu (semua status)
 *  3. Harian         — pesanan masuk & pendapatan per tanggal
 *  4. Produk Terjual — produk dari pesanan LUNAS bulan itu, urut terlaris
 *  5. Cetak          — pesanan cetak dari pesanan LUNAS bulan itu
 *
 * Pendapatan dihitung dari pesanan yang diverifikasi (lunas) di bulan itu,
 * sama seperti "Pendapatan hari ini" di dashboard. Semua tanggal dalam WIB.
 */
class RekapBulanan
{
    public const ZONA = 'Asia/Jakarta';

    private const NAVY = '12364F';
    private const MERAH = 'C0392B';
    private const KRIM = 'F7F1E6';
    private const GARIS = 'D9D2C3';
    private const RUPIAH = '"Rp"#,##0';
    private const TANGGAL = 'dd/mm/yyyy hh:mm';
    private const JOROK = "\u{2003}\u{2003}";

    private Carbon $awal;
    private Carbon $akhir;

    /** Pesanan yang masuk (dibuat) di bulan ini, semua status */
    private Collection $masuk;

    /** Pesanan yang lunas (diverifikasi) di bulan ini */
    private Collection $lunas;

    /**
     * Tulis rekap bulan $tahun-$bulan ke $path (.xlsx).
     */
    public function tulis(int $tahun, int $bulan, string $path): void
    {
        $this->awal = Carbon::create($tahun, $bulan, 1, 0, 0, 0, self::ZONA);
        $this->akhir = $this->awal->copy()->addMonth();
        $this->ambilData();

        $options = new Options();
        $writer = new Writer($options);
        $writer->openToFile($path);

        $this->sheetRingkasan($writer, $options);
        $this->sheetPesanan($writer);
        $this->sheetHarian($writer);
        $this->sheetProduk($writer);
        $this->sheetCetak($writer);

        $writer->setCurrentSheet($writer->getSheets()[0]); // file dibuka di Ringkasan
        $writer->close();
    }

    public function namaFile(int $tahun, int $bulan): string
    {
        return sprintf('Rekap-Abadi-Makmur-%04d-%02d.xlsx', $tahun, $bulan);
    }

    /* ======================================================================
     |  Data
     * ====================================================================== */

    private function ambilData(): void
    {
        // Database menyimpan waktu dalam zona aplikasi; batas bulan dihitung dalam WIB
        $zonaDb = config('app.timezone');
        $dari = $this->awal->copy()->setTimezone($zonaDb);
        $sampai = $this->akhir->copy()->setTimezone($zonaDb);

        $this->masuk = Order::with(['items', 'printJobs'])
            ->where('created_at', '>=', $dari)->where('created_at', '<', $sampai)
            ->orderBy('created_at')->orderBy('id')
            ->get();

        $this->lunas = Order::with(['items', 'printJobs'])
            ->whereIn('status', Order::STATUS_ADMIN)
            ->where('verified_at', '>=', $dari)->where('verified_at', '<', $sampai)
            ->orderBy('verified_at')->orderBy('id')
            ->get();
    }

    private function wib(?Carbon $waktu): ?Carbon
    {
        return $waktu?->copy()->setTimezone(self::ZONA);
    }

    private function totalProduk(Order $o): int
    {
        return (int) $o->items->sum('subtotal');
    }

    private function totalCetak(Order $o): int
    {
        return (int) $o->printJobs->sum('harga');
    }

    /* ======================================================================
     |  Sheet 1 — Ringkasan
     * ====================================================================== */

    private function sheetRingkasan(Writer $writer, Options $options): void
    {
        $sheet = $writer->getCurrentSheet();
        $sheet->setName('Ringkasan');
        $sheet->setColumnWidth(42, 1);
        $sheet->setColumnWidth(38, 2);

        $produkLaris = $this->rekapProduk()->first();
        $pendapatanProduk = $this->lunas->sum(fn (Order $o) => $this->totalProduk($o));
        $pendapatanCetak = $this->lunas->sum(fn (Order $o) => $this->totalCetak($o));
        $pendapatan = (int) $this->lunas->sum('total');

        $judul = (new Style())->setFontBold()->setFontSize(16)->setFontColor(self::NAVY);
        $sub = (new Style())->setFontColor('6B7280');
        $bagian = (new Style())->setFontBold()->setFontColor('FFFFFF')->setBackgroundColor(self::NAVY);
        $label = (new Style())->setBorder($this->garisBawah());
        $angka = (new Style())->setCellAlignment(CellAlignment::RIGHT)->setBorder($this->garisBawah());
        $uang = (clone $angka)->setFormat(self::RUPIAH);
        $totalLabel = (new Style())->setFontBold()->setBackgroundColor(self::KRIM)->setBorder($this->garisBawah());
        $totalUang = (clone $totalLabel)->setFontColor(self::MERAH)->setFormat(self::RUPIAH)->setCellAlignment(CellAlignment::RIGHT);
        $catatan = (new Style())->setFontColor('6B7280')->setFontSize(9)->setShouldWrapText();

        $baris = fn (string $teks, int|string $nilai, ?Style $gayaNilai = null) => new Row([
            $this->teks($teks, $label),
            is_string($nilai) ? $this->teks($nilai, $gayaNilai ?? $angka) : Cell::fromValue($nilai, $gayaNilai ?? $angka),
        ]);

        $writer->addRows([
            (new Row([$this->teks('Rekap Penjualan Teman Abadi Makmur', $judul)]))->setHeight(26),
            new Row([$this->teks('Periode ' . $this->awal->locale('id')->isoFormat('MMMM Y'), $sub)]),
            new Row([$this->teks('Dibuat ' . now(self::ZONA)->locale('id')->isoFormat('D MMMM Y, HH:mm') . ' WIB', $sub)]),
            Row::fromValues([]),

            new Row([$this->teks('PESANAN MASUK', $bagian), $this->teks('', $bagian)]),
            $baris('Total pesanan masuk', $this->masuk->count()),
            // Spasi lebar (em space) dipakai untuk menjorok: spasi biasa di awal teks dibuang Excel
            $baris(self::JOROK . 'dari Web', $this->masuk->where('sumber', 'web')->count()),
            $baris(self::JOROK . 'dari Chatbot', $this->masuk->where('sumber', 'chatbot')->count()),
            $baris('Menunggu verifikasi', $this->masuk->where('status', Order::MENUNGGU)->count()),
            $baris('Terverifikasi (diproses / siap / selesai)', $this->masuk->whereIn('status', Order::STATUS_ADMIN)->count()),
            $baris('Ditolak', $this->masuk->where('status', Order::DITOLAK)->count()),
            Row::fromValues([]),

            new Row([$this->teks('PENDAPATAN (pesanan lunas bulan ini)', $bagian), $this->teks('', $bagian)]),
            $baris('Pesanan lunas', $this->lunas->count()),
            $baris('Pendapatan produk', $pendapatanProduk, $uang),
            $baris('Pendapatan cetak', $pendapatanCetak, $uang),
            new Row([$this->teks('TOTAL PENDAPATAN', $totalLabel), Cell::fromValue($pendapatan, $totalUang)]),
            $baris('Rata-rata per pesanan', $this->lunas->count() ? (int) round($pendapatan / $this->lunas->count()) : 0, $uang),
            $baris('Barang terjual (pcs)', (int) $this->lunas->sum(fn (Order $o) => $o->items->sum('qty'))),
            $baris('Lembar dicetak', (int) $this->lunas->sum(fn (Order $o) => $o->printJobs->sum(fn (PrintJob $p) => $p->jumlah_halaman * $p->salinan))),
            $baris('Produk terlaris', $produkLaris ? $produkLaris['nama'] . ' (' . $produkLaris['qty'] . ' pcs)' : '-'),
            Row::fromValues([]),

            (new Row([$this->teks(
                'Catatan: "Pesanan masuk" dihitung dari tanggal pesanan dibuat. "Pendapatan" dihitung dari pesanan '
                . 'yang diverifikasi admin (lunas) di bulan ini. Rincian ada di sheet Pesanan, Harian, Produk Terjual, dan Cetak.',
                $catatan,
            )]))->setHeight(40),
        ]);

        // Judul & catatan melebar ke 2 kolom
        foreach ([1, 2, 3, 23] as $row) {
            $options->mergeCells(0, $row, 1, $row, 0);
        }
    }

    /* ======================================================================
     |  Sheet 2 — Pesanan (semua pesanan masuk)
     * ====================================================================== */

    private function sheetPesanan(Writer $writer): void
    {
        $kolom = [
            ['No', 5], ['Tanggal Masuk', 17], ['Order ID', 16], ['Nama Pemesan', 22], ['WhatsApp', 15],
            ['Sumber', 9], ['Isi Pesanan', 44], ['Produk', 13], ['Cetak', 12], ['Total', 14],
            ['Status', 19], ['Diverifikasi', 17], ['Catatan / Alasan Ditolak', 32],
        ];
        $this->sheetBaru($writer, 'Pesanan', $kolom);

        $s = $this->gayaData();
        foreach ($this->masuk->values() as $i => $o) {
            $isi = $o->items->map(fn (OrderItem $it) => $it->nama . ($it->warna ? ' (' . $it->warna . ')' : '') . ' × ' . $it->qty)
                ->concat($o->printJobs->map(fn (PrintJob $p) => 'Cetak ' . $p->file_nama . ' (' . $p->jumlah_halaman . ' hal × ' . $p->salinan . ')'))
                ->implode("\n");

            $keterangan = $o->status === Order::DITOLAK ? 'Ditolak: ' . $o->alasan_tolak : ($o->catatan ?? '');
            // Excel tidak menyesuaikan tinggi baris sendiri saat file dibuka: hitung dari jumlah baris teks
            $barisTeks = max(substr_count($isi, "\n") + 1, (int) ceil(mb_strlen($keterangan) / 34), 1);

            $writer->addRow((new Row([
                Cell::fromValue($i + 1, $s['tengah']),
                Cell::fromValue($this->wib($o->created_at), $s['tanggal']),
                $this->teks($o->kode ?? '-', $s['tebal']),
                $this->teks($o->nama, $s['teks']),
                $this->teks($o->whatsapp, $s['teks']),
                $this->teks(ucfirst($o->sumber), $s['tengah']),
                $this->teks($isi, $s['bungkus']),
                Cell::fromValue($this->totalProduk($o), $s['uang']),
                Cell::fromValue($this->totalCetak($o), $s['uang']),
                Cell::fromValue((int) $o->total, $s['uang']),
                $this->teks($o->status_label, $this->gayaStatus($o->status)),
                $o->verified_at ? Cell::fromValue($this->wib($o->verified_at), $s['tanggal']) : $this->teks('-', $s['tengah']),
                $this->teks($keterangan, $s['bungkus']),
            ]))->setHeight(15 * $barisTeks + 3));
        }

        $this->barisTotal($writer, count($kolom), [
            0 => 'TOTAL (' . $this->masuk->count() . ' pesanan)',
            7 => $this->masuk->sum(fn (Order $o) => $this->totalProduk($o)),
            8 => $this->masuk->sum(fn (Order $o) => $this->totalCetak($o)),
            9 => (int) $this->masuk->sum('total'),
        ]);
        $this->filter($writer, count($kolom), $this->masuk->count());
    }

    /* ======================================================================
     |  Sheet 3 — Harian
     * ====================================================================== */

    private function sheetHarian(Writer $writer): void
    {
        $kolom = [['Tanggal', 22], ['Pesanan Masuk', 15], ['Web', 9], ['Chatbot', 10], ['Pesanan Lunas', 15], ['Pendapatan', 16]];
        $this->sheetBaru($writer, 'Harian', $kolom);

        $s = $this->gayaData();
        $hari = 0;
        for ($tgl = $this->awal->copy(); $tgl->lt($this->akhir); $tgl->addDay(), $hari++) {
            $masuk = $this->masuk->filter(fn (Order $o) => $this->wib($o->created_at)->isSameDay($tgl));
            $lunas = $this->lunas->filter(fn (Order $o) => $this->wib($o->verified_at)->isSameDay($tgl));
            $minggu = $tgl->isSunday();

            $writer->addRow(new Row([
                $this->teks($tgl->locale('id')->isoFormat('ddd, D MMM Y'), $minggu ? $s['libur'] : $s['teks']),
                Cell::fromValue($masuk->count(), $s['angka']),
                Cell::fromValue($masuk->where('sumber', 'web')->count(), $s['angka']),
                Cell::fromValue($masuk->where('sumber', 'chatbot')->count(), $s['angka']),
                Cell::fromValue($lunas->count(), $s['angka']),
                Cell::fromValue((int) $lunas->sum('total'), $s['uang']),
            ]));
        }

        $this->barisTotal($writer, count($kolom), [
            0 => 'TOTAL',
            1 => $this->masuk->count(),
            2 => $this->masuk->where('sumber', 'web')->count(),
            3 => $this->masuk->where('sumber', 'chatbot')->count(),
            4 => $this->lunas->count(),
            5 => (int) $this->lunas->sum('total'),
        ], uang: [5]);
        $this->filter($writer, count($kolom), $hari);
    }

    /* ======================================================================
     |  Sheet 4 — Produk Terjual
     * ====================================================================== */

    /**
     * @return Collection<int, array{nama: string, qty: int, pendapatan: int}>
     */
    private function rekapProduk(): Collection
    {
        return $this->lunas->flatMap->items
            ->groupBy('nama')
            ->map(fn (Collection $items, string $nama) => [
                'nama'       => $nama,
                'qty'        => (int) $items->sum('qty'),
                'pendapatan' => (int) $items->sum('subtotal'),
            ])
            ->sortByDesc(fn (array $p) => [$p['qty'], $p['pendapatan']])
            ->values();
    }

    private function sheetProduk(Writer $writer): void
    {
        $kolom = [['No', 5], ['Produk', 38], ['Terjual (pcs)', 14], ['Pendapatan', 16], ['% Pendapatan Produk', 20]];
        $this->sheetBaru($writer, 'Produk Terjual', $kolom);

        $s = $this->gayaData();
        $produk = $this->rekapProduk();
        $total = max(1, $produk->sum('pendapatan'));
        $persen = (clone $s['angka'])->setFormat('0.0%');

        foreach ($produk as $i => $p) {
            $writer->addRow(new Row([
                Cell::fromValue($i + 1, $s['tengah']),
                $this->teks($p['nama'], $i < 3 ? $s['tebal'] : $s['teks']),
                Cell::fromValue($p['qty'], $s['angka']),
                Cell::fromValue($p['pendapatan'], $s['uang']),
                Cell::fromValue(round($p['pendapatan'] / $total, 4), $persen),
            ]));
        }

        $this->barisTotal($writer, count($kolom), [
            0 => 'TOTAL',
            2 => (int) $produk->sum('qty'),
            3 => (int) $produk->sum('pendapatan'),
        ], uang: [3]);
        $this->filter($writer, count($kolom), $produk->count());
    }

    /* ======================================================================
     |  Sheet 5 — Cetak
     * ====================================================================== */

    private function sheetCetak(Writer $writer): void
    {
        $kolom = [
            ['No', 5], ['Lunas', 17], ['Order ID', 16], ['Pemesan', 20], ['Nama File', 32], ['Jenis', 12],
            ['Ukuran', 11], ['Halaman', 14], ['Jml Hal', 9], ['Salinan', 9], ['Total Lembar', 13], ['Harga', 13],
        ];
        $this->sheetBaru($writer, 'Cetak', $kolom);

        $s = $this->gayaData();
        $no = 0;
        $lembar = 0;
        $harga = 0;
        foreach ($this->lunas as $o) {
            foreach ($o->printJobs as $p) {
                $no++;
                $lembar += $p->jumlah_halaman * $p->salinan;
                $harga += $p->harga;

                $writer->addRow(new Row([
                    Cell::fromValue($no, $s['tengah']),
                    Cell::fromValue($this->wib($o->verified_at), $s['tanggal']),
                    $this->teks($o->kode ?? '-', $s['tebal']),
                    $this->teks($o->nama, $s['teks']),
                    $this->teks($p->file_nama, $s['teks']),
                    $this->teks(PrintJob::JENIS[$p->jenis] ?? $p->jenis, $s['teks']),
                    $this->teks($p->ukuran, $s['tengah']),
                    $this->teks($p->halaman, $s['tengah']),
                    Cell::fromValue((int) $p->jumlah_halaman, $s['angka']),
                    Cell::fromValue((int) $p->salinan, $s['angka']),
                    Cell::fromValue($p->jumlah_halaman * $p->salinan, $s['angka']),
                    Cell::fromValue((int) $p->harga, $s['uang']),
                ]));
            }
        }

        $this->barisTotal($writer, count($kolom), [0 => 'TOTAL', 10 => $lembar, 11 => $harga], uang: [11]);
        $this->filter($writer, count($kolom), $no);
    }

    /* ======================================================================
     |  Bantuan format
     * ====================================================================== */

    /**
     * Sheet baru dengan header berwarna, lebar kolom, dan baris header dibekukan.
     *
     * @param array<int, array{0: string, 1: float|int}> $kolom
     */
    private function sheetBaru(Writer $writer, string $nama, array $kolom): void
    {
        $sheet = $writer->addNewSheetAndMakeItCurrent();
        $sheet->setName($nama);
        $sheet->setSheetView((new SheetView())->setFreezeRow(2)); // baris 1 (header) tetap terlihat saat scroll

        // Lebar minimal = panjang judul kolom + ruang untuk tombol filter, supaya judul tidak terpotong
        foreach ($kolom as $i => [$judul, $lebar]) {
            $sheet->setColumnWidth(max($lebar, mb_strlen($judul) * 1.15 + 5), $i + 1);
        }

        $header = (new Style())
            ->setFontBold()
            ->setFontColor('FFFFFF')
            ->setBackgroundColor(self::NAVY)
            ->setCellAlignment(CellAlignment::CENTER)
            ->setCellVerticalAlignment(CellVerticalAlignment::CENTER)
            ->setShouldWrapText()
            ->setBorder($this->garisSemua('FFFFFF'));

        $writer->addRow(new Row(array_map(fn ($k) => $this->teks($k[0], $header), $kolom), (new Style())->setFontBold()));
    }

    /**
     * Baris TOTAL tebal berlatar krem. $nilai: [indeks kolom => isi].
     *
     * @param array<int, int|string> $nilai
     * @param int[]                  $uang  kolom yang berformat rupiah
     */
    private function barisTotal(Writer $writer, int $jumlahKolom, array $nilai, ?array $uang = null): void
    {
        $uang ??= [7, 8, 9];
        $dasar = (new Style())->setFontBold()->setBackgroundColor(self::KRIM)->setBorder($this->garisSemua(self::GARIS));

        $cells = [];
        for ($i = 0; $i < $jumlahKolom; $i++) {
            $isi = $nilai[$i] ?? null;
            if ($isi === null) {
                // Sel kosong sungguhan: label TOTAL boleh "meluber" ke sel ini, tidak terpotong di kolom No yang sempit
                $cells[] = Cell::fromValue(null, $dasar);
            } elseif (is_string($isi)) {
                $cells[] = $this->teks($isi, $dasar);
            } else {
                $gaya = (clone $dasar)->setCellAlignment(CellAlignment::RIGHT);
                $cells[] = Cell::fromValue($isi, in_array($i, $uang, true) ? $gaya->setFontColor(self::MERAH)->setFormat(self::RUPIAH) : $gaya);
            }
        }

        $writer->addRow(new Row($cells));
    }

    /** Tombol filter di header, untuk baris data (tanpa baris TOTAL). */
    private function filter(Writer $writer, int $jumlahKolom, int $jumlahBaris): void
    {
        if ($jumlahBaris > 0) {
            $writer->getCurrentSheet()->setAutoFilter(new AutoFilter(0, 1, $jumlahKolom - 1, $jumlahBaris + 1));
        }
    }

    /**
     * @return array<string, Style>
     */
    private function gayaData(): array
    {
        $dasar = fn () => (new Style())
            ->setBorder($this->garisSemua(self::GARIS))
            ->setCellVerticalAlignment(CellVerticalAlignment::TOP);

        return [
            'teks'    => $dasar(),
            'tebal'   => $dasar()->setFontBold()->setFontColor(self::NAVY),
            'bungkus' => $dasar()->setShouldWrapText(),
            'tengah'  => $dasar()->setCellAlignment(CellAlignment::CENTER),
            'angka'   => $dasar()->setCellAlignment(CellAlignment::RIGHT),
            'uang'    => $dasar()->setCellAlignment(CellAlignment::RIGHT)->setFormat(self::RUPIAH),
            'tanggal' => $dasar()->setCellAlignment(CellAlignment::CENTER)->setFormat(self::TANGGAL),
            'libur'   => $dasar()->setFontColor(self::MERAH),
        ];
    }

    private function gayaStatus(string $status): Style
    {
        [$latar, $huruf] = match ($status) {
            Order::MENUNGGU => ['FEF3C7', '92400E'],
            Order::DIPROSES => ['E0F2FE', self::NAVY],
            Order::SIAP     => ['DCFCE7', '166534'],
            Order::SELESAI  => ['F3F4F6', '374151'],
            Order::DITOLAK  => ['FEE2E2', '991B1B'],
            default         => ['FFFFFF', '000000'],
        };

        return (new Style())
            ->setBackgroundColor($latar)
            ->setFontColor($huruf)
            ->setFontBold()
            ->setCellAlignment(CellAlignment::CENTER)
            ->setCellVerticalAlignment(CellVerticalAlignment::TOP)
            ->setBorder($this->garisSemua(self::GARIS));
    }

    /**
     * Sel teks biasa. Sengaja tidak lewat Cell::fromValue(): teks yang diawali "=" akan
     * dianggap rumus — nama/catatan dari pelanggan tidak boleh menjadi rumus Excel.
     */
    private function teks(?string $isi, ?Style $gaya = null): Cell
    {
        return new StringCell((string) $isi, $gaya);
    }

    private function garisSemua(string $warna): Border
    {
        return new Border(
            new BorderPart(Border::TOP, $warna, Border::WIDTH_THIN),
            new BorderPart(Border::RIGHT, $warna, Border::WIDTH_THIN),
            new BorderPart(Border::BOTTOM, $warna, Border::WIDTH_THIN),
            new BorderPart(Border::LEFT, $warna, Border::WIDTH_THIN),
        );
    }

    private function garisBawah(): Border
    {
        return new Border(new BorderPart(Border::BOTTOM, self::GARIS, Border::WIDTH_THIN));
    }
}
