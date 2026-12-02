{{-- Nota PDF (dompdf). CSS sederhana: dompdf tidak mendukung Tailwind / flexbox. --}}
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Nota {{ $order->kode }}</title>
    <style>
        @page { margin: 24px 28px; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1f2937; }
        .kepala { background: #12364f; color: #fff; padding: 12px 14px; }
        .kepala b { font-size: 14px; }
        .kepala span { color: #cbd5e1; font-size: 10px; }
        .lunas { float: right; background: #dcfce7; color: #15803d; font-weight: bold; padding: 3px 8px; font-size: 10px; margin-top: 4px; }
        .order { padding: 14px; border-bottom: 2px dashed #e5ddd0; }
        .order td { vertical-align: top; }
        .label { font-size: 9px; letter-spacing: 2px; color: #6b7280; font-weight: bold; }
        .kode { font-size: 24px; font-weight: bold; color: #c0392b; }
        .abu { color: #6b7280; }
        table { width: 100%; border-collapse: collapse; }
        .rincian { padding: 12px 14px; }
        .rincian td { padding: 4px 0; }
        .kanan { text-align: right; }
        .garis td { border-top: 1px solid #e5ddd0; padding-top: 8px; }
        .total { font-size: 15px; font-weight: bold; color: #c0392b; }
        .kaki { margin-top: 18px; text-align: center; font-size: 9px; color: #6b7280; }
    </style>
</head>
<body>
    <div class="kepala">
        <span class="lunas">LUNAS · QRIS</span>
        <b>NOTA DIGITAL</b><br>
        <span>Abadi Makmur · Stationery &amp; Printing</span>
    </div>

    <div class="order">
        <table>
            <tr>
                <td>
                    <div class="label">ORDER ID</div>
                    <div class="kode">{{ $order->kode }}</div>
                    <div class="abu">{{ $waktu }} · a.n. {{ $order->nama }}</div>
                    <div class="abu">Status: {{ $order->status_label }}</div>
                </td>
                <td class="kanan" style="width: 110px;">
                    <img src="{{ $qr }}" width="100" height="100" alt="QR Order ID">
                </td>
            </tr>
        </table>
    </div>

    <div class="rincian">
        <table>
            @foreach ($order->items as $item)
                <tr>
                    <td>{{ $item->nama }}{{ $item->warna ? ' (' . $item->warna . ')' : '' }} × {{ $item->qty }}</td>
                    <td class="kanan">Rp{{ number_format($item->subtotal, 0, ',', '.') }}</td>
                </tr>
            @endforeach
            @foreach ($order->printJobs as $job)
                <tr>
                    <td>Cetak · {{ $job->file_nama }}<br><span class="abu">{{ $job->detail }}</span></td>
                    <td class="kanan">Rp{{ number_format($job->harga, 0, ',', '.') }}</td>
                </tr>
            @endforeach
            <tr class="garis">
                <td><b>Total dibayar</b></td>
                <td class="kanan total">Rp{{ number_format($order->total, 0, ',', '.') }}</td>
            </tr>
            <tr><td class="abu">Metode</td><td class="kanan abu">QRIS Toko · bukti diverifikasi admin</td></tr>
            <tr><td class="abu">Pengambilan</td><td class="kanan abu">{{ config('app.alamat_toko') }}</td></tr>
        </table>
    </div>

    <div class="kaki">
        Tunjukkan Order ID atau QR di atas kepada kasir saat mengambil pesanan.<br>
        Teman Abadi Makmur · {{ config('app.jam_toko') }}
    </div>
</body>
</html>
