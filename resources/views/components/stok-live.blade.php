{{--
    Stok live: tiap 15 detik ambil stok terbaru dari database untuk produk yang tampil di halaman.
    Tandai elemen dengan atribut berikut (ID = id produk):
      data-stok-id="ID" data-stok-format="kartu|detail"  → teks stok diperbarui
      data-stok-btn="ID"                                  → tombol beli dinonaktifkan kalau stok habis
      data-stok-max="ID"                                  → input jumlah dibatasi stok
    Halaman juga bisa mendengarkan event "stok-live" (detail: {id: stok}) untuk logika sendiri.
--}}
<script>
    (() => {
        const URL_STOK = @json(route('stok'));

        function idDiHalaman() {
            const ids = new Set();
            document.querySelectorAll('[data-stok-id],[data-stok-btn],[data-stok-max]').forEach(el => {
                const id = el.dataset.stokId ?? el.dataset.stokBtn ?? el.dataset.stokMax;
                if (id) ids.add(id);
            });
            return [...ids];
        }

        function tampilkan(stok) {
            document.querySelectorAll('[data-stok-id]').forEach(el => {
                const n = stok[el.dataset.stokId];
                if (n === undefined) return;
                if (el.dataset.stokFormat === 'detail') {
                    el.textContent = n > 0 ? `Stok tersedia (${n})` : 'Stok habis';
                    el.classList.toggle('text-success', n > 0);
                    el.classList.toggle('text-red-600', n < 1);
                } else {
                    el.textContent = n > 0 ? `Stok ${n}` : 'Stok habis';
                    el.classList.toggle('text-brand', n < 1);
                    el.classList.toggle('font-semibold', n < 1);
                }
            });
            document.querySelectorAll('[data-stok-btn]').forEach(el => {
                const n = stok[el.dataset.stokBtn];
                if (n !== undefined) el.disabled = n < 1;
            });
            document.querySelectorAll('[data-stok-max]').forEach(el => {
                const n = stok[el.dataset.stokMax];
                if (n !== undefined) el.max = Math.max(1, n);
            });
            document.dispatchEvent(new CustomEvent('stok-live', { detail: stok }));
        }

        async function cekStok() {
            const ids = idDiHalaman();
            if (!ids.length || document.hidden) return;
            try {
                const res = await fetch(URL_STOK + '?' + ids.map(id => 'id[]=' + encodeURIComponent(id)).join('&'), { headers: { 'Accept': 'application/json' } });
                if (res.ok) tampilkan(await res.json());
            } catch (e) { /* koneksi putus sementara */ }
        }

        setInterval(cekStok, 15000);
        document.addEventListener('visibilitychange', () => { if (!document.hidden) cekStok(); });
    })();
</script>
