@extends('layouts.user')

@section('title', 'Layanan Cetak Dokumen · Teman Abadi Makmur')

{{-- Data dari PrintController@create: $tarif (dari pengaturan toko), $ukuran --}}

@section('content')
<div class="mx-auto max-w-6xl px-6 py-10">
    <p class="text-xs font-bold tracking-widest text-brand">LAYANAN CETAK DOKUMEN</p>
    <h1 class="heading mt-1 text-3xl">Ajukan cetak dari rumah</h1>
    <p class="mt-2 text-sm text-gray-600">
        Unggah file, atur detailnya, lalu ambil hasil cetak di toko dengan Order ID. Bisa juga lewat
        <a href="{{ route('chatbot') }}" class="font-semibold text-brand underline">AI Chatbot</a>.
    </p>

    @if ($errors->any())
        <div class="mt-6 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
            @foreach ($errors->all() as $e)
                <p>{{ $e }}</p>
            @endforeach
        </div>
    @endif

    @guest
        <div class="mt-6 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
            <a href="{{ route('login') }}" class="font-semibold underline">Masuk</a> atau
            <a href="{{ route('register') }}" class="font-semibold underline">daftar</a> dulu untuk mengajukan cetak.
        </div>
    @endguest

    <form action="{{ route('cetak.store') }}" method="POST" enctype="multipart/form-data"
          class="mt-6 grid items-start gap-6 lg:grid-cols-[1fr_320px]"
          onsubmit="this.querySelectorAll('[type=submit]').forEach(b => b.disabled = true);">
        @csrf
        {{-- Tombol yang diklik tidak ikut terkirim kalau dinonaktifkan, jadi aksinya dicatat di sini --}}
        <input type="hidden" name="aksi" id="aksi" value="keranjang">

        {{-- ================= FORM ================= --}}
        <div class="card space-y-6 p-6">

            {{-- 1. Unggah dokumen --}}
            <div>
                <p class="label">1. Unggah dokumen <span class="text-brand">*</span></p>
                <label id="dropzone"
                       class="flex cursor-pointer flex-col items-center justify-center rounded-xl border-2 border-dashed border-[#e3d2b3] bg-cream px-4 py-8 text-center transition">
                    <input type="file" name="dokumen" id="dokumen" accept=".pdf,.docx,.jpg,.jpeg,.png" class="sr-only" required>
                    <span class="text-2xl text-brand">⬆</span>
                    <p class="mt-2 text-sm"><b>Tarik &amp; lepas file</b> atau <span class="font-semibold text-brand underline">pilih dari perangkat</span></p>
                    <p class="mt-1 text-xs text-gray-500">PDF, DOCX, JPG, PNG · maks. 20 MB per file</p>
                </label>

                {{-- Kartu file terpilih (muncul setelah pilih file) --}}
                <div id="kartu-file" style="display: none" class="mt-3 items-center gap-3 rounded-xl border border-line p-3">
                    <span id="ikon-file" class="grid h-10 w-10 place-items-center rounded-md bg-brand text-[10px] font-bold text-white">PDF</span>
                    <div class="min-w-0 flex-1">
                        <p id="nama-file" class="truncate text-sm font-semibold"></p>
                        <p id="info-file" class="text-xs text-gray-500"></p>
                    </div>
                    <button type="button" onclick="hapusFile()" class="text-gray-400 hover:text-brand" aria-label="Hapus file">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M4 7h16M10 11v6M14 11v6M6 7l1 13h10l1-13M9 7V4h6v3"/></svg>
                    </button>
                </div>
            </div>

            {{-- 2. Jenis cetak --}}
            <div>
                <p class="label">2. Jenis cetak</p>
                <div class="grid gap-3 sm:grid-cols-2">
                    @foreach ($tarif as $kode => $t)
                        <label class="jenis cursor-pointer rounded-xl border p-4">
                            <input type="radio" name="jenis" value="{{ $kode }}" data-harga="{{ $t['harga'] }}"
                                   class="sr-only" @checked(old('jenis', 'bw') === $kode)>
                            <p class="font-semibold">{{ $t['label'] }}</p>
                            <p class="text-xs text-gray-500">Rp{{ number_format($t['harga'], 0, ',', '.') }}/hal</p>
                        </label>
                    @endforeach
                </div>
            </div>

            {{-- 3, 4, 5 --}}
            <div class="grid gap-4 sm:grid-cols-[1fr_1fr_auto]">
                <div>
                    <label class="label">3. Ukuran kertas</label>
                    <select name="ukuran" class="input">
                        @foreach ($ukuran as $u)
                            <option @selected(old('ukuran') === $u)>{{ $u }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="label">4. Halaman yang dicetak</label>
                    <input type="text" name="halaman" id="halaman" value="{{ old('halaman') }}" class="input" placeholder="1-24" required>
                    <p class="mt-1 text-[11px] text-gray-500">Contoh: 1-5, 8, 11-13</p>
                </div>
                <div>
                    <label class="label">5. Jumlah salinan</label>
                    <div class="flex items-center overflow-hidden rounded-lg border border-gray-200 bg-gray-100">
                        <button type="button" onclick="ubahSalinan(-1)" class="h-11 w-10 hover:bg-gray-200">−</button>
                        <input type="number" name="salinan" id="salinan" value="{{ old('salinan', 1) }}" min="1" max="100"
                               class="h-11 w-12 bg-white text-center font-semibold outline-none">
                        <button type="button" onclick="ubahSalinan(1)" class="h-11 w-10 hover:bg-gray-200">+</button>
                    </div>
                </div>
            </div>

            {{-- 6. Catatan --}}
            <div>
                <label class="label">6. Catatan khusus</label>
                <textarea name="catatan" rows="3" class="input"
                          placeholder="Contoh: tolong dijilid mika biru, halaman 1 cover dicetak berwarna.">{{ old('catatan') }}</textarea>
            </div>
        </div>

        {{-- ================= ESTIMASI ================= --}}
        <aside class="card sticky top-24 p-5">
            <h2 class="heading text-lg">Estimasi Biaya</h2>
            <dl class="mt-4 space-y-2 text-sm">
                <div class="flex justify-between"><dt class="text-gray-500">Halaman</dt><dd id="est-halaman"></dd></div>
                <div class="flex justify-between"><dt class="text-gray-500">Salinan</dt><dd id="est-salinan"></dd></div>
                <div class="flex justify-between"><dt id="est-tarif-label" class="text-gray-500"></dt><dd id="est-tarif"></dd></div>
            </dl>
            <div class="mt-4 flex items-center justify-between border-t border-line pt-4">
                <span class="font-semibold">Estimasi</span>
                <span id="est-total" class="font-heading text-2xl font-bold text-brand"></span>
            </div>
            <p class="mt-2 text-xs text-gray-500">Harga final dihitung ulang oleh sistem. Biaya jilid/finishing dikonfirmasi admin.</p>

            <button type="submit" onclick="document.getElementById('aksi').value = 'keranjang'" class="btn-primary mt-4 w-full">Tambah ke Keranjang</button>
            <button type="submit" onclick="document.getElementById('aksi').value = 'bayar'" class="btn-outline mt-3 w-full">Bayar Sekarang</button>
        </aside>
    </form>
</div>

<script>
    const rupiah = n => 'Rp' + n.toLocaleString('id-ID');

    // ---------- Hitung jumlah halaman dari teks "1-5, 8, 11-13" ----------
    function hitungHalaman(teks) {
        let total = 0;
        teks.split(',').forEach(bagian => {
            const [awal, akhir] = bagian.trim().split('-').map(n => parseInt(n));
            if (isNaN(awal)) return;
            total += isNaN(akhir) ? 1 : Math.max(0, akhir - awal + 1);
        });
        return total;
    }

    function hitungEstimasi() {
        const halaman = hitungHalaman(document.getElementById('halaman').value);
        const salinan = Math.max(1, parseInt(document.getElementById('salinan').value) || 1);
        const jenis = document.querySelector('input[name="jenis"]:checked');
        const tarif = parseInt(jenis.dataset.harga);
        const label = jenis.closest('label').querySelector('p').textContent;

        document.getElementById('est-halaman').textContent = halaman + ' hal';
        document.getElementById('est-salinan').textContent = '× ' + salinan;
        document.getElementById('est-tarif-label').textContent = 'Tarif ' + label.toLowerCase();
        document.getElementById('est-tarif').textContent = rupiah(tarif) + '/hal';
        document.getElementById('est-total').textContent = rupiah(halaman * salinan * tarif);

        // Tandai kartu jenis cetak yang aktif
        document.querySelectorAll('.jenis').forEach(k => {
            const aktif = k.querySelector('input').checked;
            k.classList.toggle('border-brand', aktif);
            k.classList.toggle('bg-red-50', aktif);
            k.classList.toggle('border-line', !aktif);
        });
    }

    function ubahSalinan(delta) {
        const input = document.getElementById('salinan');
        input.value = Math.max(1, (parseInt(input.value) || 1) + delta);
        hitungEstimasi();
    }

    // ---------- Upload file (tampilan) ----------
    const inputFile = document.getElementById('dokumen');
    const dropzone = document.getElementById('dropzone');

    function tampilkanFile(file) {
        const ext = file.name.split('.').pop().toUpperCase();
        const mb = (file.size / 1024 / 1024).toFixed(1);
        document.getElementById('ikon-file').textContent = ext;
        document.getElementById('nama-file').textContent = file.name;
        document.getElementById('info-file').textContent = mb + ' MB';
        document.getElementById('kartu-file').style.display = 'flex';
        deteksiHalaman(file, mb);
    }

    // ---------- Jumlah halaman dideteksi server (PDF, DOCX, gambar) ----------
    const URL_HITUNG = @json(route('cetak.hitung-halaman'));
    let nomorDeteksi = 0;

    async function deteksiHalaman(file, mb) {
        const nomor = ++nomorDeteksi; // abaikan hasil lama kalau file sudah diganti
        const info = document.getElementById('info-file');
        if (file.size > 20 * 1024 * 1024) return;
        info.textContent = mb + ' MB · menghitung halaman…';

        const data = new FormData();
        data.append('dokumen', file);
        try {
            const res = await fetch(URL_HITUNG, {
                method: 'POST',
                headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('input[name="_token"]').value },
                body: data,
            });
            if (nomor !== nomorDeteksi) return;
            const hasil = await res.json().catch(() => ({}));
            if (!res.ok || !hasil.halaman) {
                info.textContent = mb + ' MB';
                return;
            }
            info.textContent = mb + ' MB · ' + hasil.halaman + ' halaman terdeteksi';
            const halaman = document.getElementById('halaman');
            halaman.placeholder = '1-' + hasil.halaman;
            if (!halaman.value.trim()) {
                halaman.value = hasil.halaman > 1 ? '1-' + hasil.halaman : '1';
                hitungEstimasi();
            }
        } catch (e) {
            if (nomor === nomorDeteksi) info.textContent = mb + ' MB';
        }
    }

    function hapusFile() {
        nomorDeteksi++;
        inputFile.value = '';
        document.getElementById('kartu-file').style.display = 'none';
    }

    inputFile.addEventListener('change', () => inputFile.files[0] && tampilkanFile(inputFile.files[0]));

    // Drag & drop
    ['dragenter', 'dragover'].forEach(ev => dropzone.addEventListener(ev, e => {
        e.preventDefault();
        dropzone.classList.add('border-brand', 'bg-red-50');
    }));
    ['dragleave', 'drop'].forEach(ev => dropzone.addEventListener(ev, e => {
        e.preventDefault();
        dropzone.classList.remove('border-brand', 'bg-red-50');
    }));
    dropzone.addEventListener('drop', e => {
        if (!e.dataTransfer.files.length) return;
        inputFile.files = e.dataTransfer.files;
        tampilkanFile(e.dataTransfer.files[0]);
    });

    // ---------- Event ----------
    document.getElementById('halaman').addEventListener('input', hitungEstimasi);
    document.getElementById('salinan').addEventListener('input', hitungEstimasi);
    document.querySelectorAll('input[name="jenis"]').forEach(r => r.addEventListener('change', hitungEstimasi));

    hitungEstimasi();
</script>
@endsection
