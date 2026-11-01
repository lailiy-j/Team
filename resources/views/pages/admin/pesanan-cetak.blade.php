@extends('layouts.admin')

@section('title', 'Pesanan Cetak Dokumen')

@section('header-right')
    <p class="text-sm text-gray-500">Hanya pesanan yang sudah lunas yang masuk antrian</p>
@endsection

@php
    // ===== Data dummy (nanti diganti data dari backend) =====
    // kolom: baru | dicetak | siap
    $antrian = [
        ['id' => 'AM-241020-0187', 'waktu' => '00:42',   'kolom' => 'baru',    'file' => 'Makalah_Biologi.pdf',   'ukuran' => '1,2 MB', 'halaman' => '1–24', 'salinan' => 2, 'jenis' => 'B/W',   'catatan' => 'Tolong dijilid mika biru, cover berwarna.', 'nama' => 'Ainun Rara'],
        ['id' => 'AM-241019-0184', 'waktu' => 'Kemarin', 'kolom' => 'baru',    'file' => 'Proposal_KKN_Desa.docx', 'ukuran' => '640 KB', 'halaman' => '1–12', 'salinan' => 3, 'jenis' => 'B/W',   'catatan' => 'Staples kiri atas.',                        'nama' => 'Rizky A.'],
        ['id' => 'AM-241019-0182', 'waktu' => 'Kemarin', 'kolom' => 'dicetak', 'file' => 'Poster_Lomba_A3.pdf',   'ukuran' => '4,8 MB', 'halaman' => '1',    'salinan' => 5, 'jenis' => 'Warna', 'catatan' => 'Kertas A3, art paper bila ada.',            'nama' => 'Laila F.'],
        ['id' => 'AM-241018-0163', 'waktu' => '18 Okt',  'kolom' => 'siap',    'file' => 'Tugas_Matematika.pdf',  'ukuran' => '820 KB', 'halaman' => '1–40', 'salinan' => 1, 'jenis' => 'B/W',   'catatan' => '',                                          'nama' => 'Ainun Rara'],
    ];

    $kolom = [
        'baru'    => ['judul' => 'Baru masuk',    'tombol' => 'Mulai Cetak',          'kelas' => 'bg-brand hover:bg-brand-dark',  'lanjut' => 'dicetak'],
        'dicetak' => ['judul' => 'Sedang dicetak','tombol' => 'Tandai Siap Diambil',  'kelas' => 'bg-navy hover:bg-navy-light',   'lanjut' => 'siap'],
        'siap'    => ['judul' => 'Siap diambil',  'tombol' => 'Cek Order ID & Selesai','kelas' => 'bg-success hover:opacity-90',   'lanjut' => 'selesai'],
    ];
@endphp

@section('content')
<div id="papan" class="grid items-start gap-5 lg:grid-cols-3"></div>

<script>
    const ANTRIAN = @json($antrian);
    const KOLOM = @json($kolom);

    function kartu(a) {
        const k = KOLOM[a.kolom];
        const ext = a.file.split('.').pop().toUpperCase();
        return `
        <div class="rounded-xl bg-white p-4 shadow-sm">
            <div class="flex items-start justify-between">
                <p class="font-heading text-lg font-bold text-brand">${a.id}</p>
                <span class="text-xs text-gray-500">${a.waktu}</span>
            </div>

            <div class="mt-3 flex items-center gap-3 rounded-xl border border-line bg-cream p-3">
                <span class="grid h-10 w-10 shrink-0 place-items-center rounded-md bg-brand text-[10px] font-bold text-white">${ext}</span>
                <div class="min-w-0 flex-1">
                    <p class="truncate text-sm font-semibold">${a.file}</p>
                    <p class="text-xs text-gray-500">${a.ukuran}</p>
                </div>
                {{-- Nanti href diganti link unduh file dari storage --}}
                <a href="#" onclick="event.preventDefault(); toast('Mengunduh ${a.file}')"
                   class="grid h-10 w-10 place-items-center rounded-lg border border-line bg-white hover:border-navy" aria-label="Unduh">
                    <svg class="h-4 w-4 text-navy" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M12 4v12m0 0-4-4m4 4 4-4M5 20h14"/></svg>
                </a>
            </div>

            <div class="mt-3 grid grid-cols-3 gap-2 text-center">
                ${[['Halaman', a.halaman], ['Salinan', a.salinan], ['Jenis', a.jenis]].map(([l, v]) => `
                    <div class="rounded-lg bg-gray-100 py-2">
                        <p class="text-xs text-gray-500">${l}</p>
                        <p class="text-sm font-bold">${v}</p>
                    </div>`).join('')}
            </div>

            <p class="mt-3 rounded-lg bg-amber-50 px-3 py-2.5 text-sm text-warning">
                <b>Catatan:</b> ${a.catatan || '—'}
            </p>

            <div class="mt-3 flex items-center justify-between text-sm">
                <span class="text-gray-700">${a.nama}</span>
                <span class="font-bold text-success">Lunas</span>
            </div>

            <button type="button" onclick="pindah('${a.id}')"
                    class="mt-3 w-full rounded-lg py-3 text-base font-semibold text-white transition ${k.kelas}">
                ${k.tombol}
            </button>
        </div>`;
    }

    function render() {
        document.getElementById('papan').innerHTML = Object.entries(KOLOM).map(([kode, k]) => {
            const isi = ANTRIAN.filter(a => a.kolom === kode);
            return `
            <section class="rounded-2xl bg-[#e9e5dd] p-3">
                <div class="flex items-center justify-between px-2 py-2">
                    <h2 class="heading text-base">${k.judul}</h2>
                    <span class="grid h-6 min-w-6 place-items-center rounded-full bg-white px-2 text-xs font-bold text-brand">${isi.length}</span>
                </div>
                <div class="mt-2 space-y-3">
                    ${isi.length ? isi.map(kartu).join('') : '<p class="py-6 text-center text-sm text-gray-400">Kosong</p>'}
                </div>
            </section>`;
        }).join('');
    }

    function pindah(id) {
        const a = ANTRIAN.find(x => x.id === id);
        const tujuan = KOLOM[a.kolom].lanjut;

        if (tujuan === 'selesai') {
            const ketik = prompt('Ketik / scan Order ID dari nota pelanggan:', '');
            if (ketik === null) return;
            if (ketik.trim().toUpperCase() !== id) { toast('Order ID tidak cocok'); return; }
            ANTRIAN.splice(ANTRIAN.indexOf(a), 1);
            toast(id + ' selesai diambil');
        } else {
            a.kolom = tujuan;
            toast(id + ' → ' + KOLOM[tujuan].judul);
        }
        render();
    }

    render();
</script>
@endsection
