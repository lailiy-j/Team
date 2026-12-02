/**
 * AI Chatbot — frontend (Vanilla JS + Fetch API, SDD M-04).
 * Dipakai oleh resources/views/pages/user/chatbot.blade.php (elemen #chatbot).
 *
 * Semua teks dari server/LLM dimasukkan lewat textContent → aman dari XSS (NFR-09).
 */

const root = document.getElementById('chatbot');
const URLS = JSON.parse(root.dataset.urls);
const CSRF = document.querySelector('meta[name="csrf-token"]')?.content ?? '';

const chat = document.getElementById('chat');
const list = document.getElementById('pesan');
const form = document.getElementById('form-chat');
const input = document.getElementById('input-chat');
const sendBtn = form.querySelector('button[type="submit"]');
const attach = document.getElementById('lampiran');
const historyNav = document.getElementById('riwayat');
const cartCount = document.getElementById('jumlah-keranjang');

let busy = false;
let pendingFile = null;   // file dari ikon 📎 yang menunggu formulir cetak

/* =====================================================================
 |  Util
 * ===================================================================== */

const rupiah = (n) => 'Rp' + Math.round(n).toLocaleString('id-ID');

function el(tag, className = '', text = null) {
    const node = document.createElement(tag);
    if (className) node.className = className;
    if (text !== null) node.textContent = text;
    return node;
}

/** Hanya izinkan link ke situs sendiri. */
function safeUrl(url) {
    try {
        const u = new URL(url, location.origin);
        return u.origin === location.origin ? u.href : '#';
    } catch {
        return '#';
    }
}

async function api(url, { method = 'GET', body = null, json = true } = {}) {
    const headers = { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': CSRF };
    if (body && json) headers['Content-Type'] = 'application/json';

    const res = await fetch(url, {
        method,
        headers,
        credentials: 'same-origin',
        body: body ? (json ? JSON.stringify(body) : body) : null,
    });

    let data = null;
    try { data = await res.json(); } catch { /* bukan JSON */ }

    return { ok: res.ok, status: res.status, data };
}

function scrollDown() {
    chat.scrollTo({ top: chat.scrollHeight, behavior: 'smooth' });
}

function toast(text) {
    const t = document.getElementById('toast');
    t.textContent = text;
    t.style.opacity = 1;
    clearTimeout(window.__toast);
    window.__toast = setTimeout(() => (t.style.opacity = 0), 1800);
}

function setBusy(state) {
    busy = state;
    sendBtn.disabled = state;
    sendBtn.classList.toggle('opacity-50', state);
}

/** Pesan galat yang ramah berdasarkan status HTTP. */
function errorText(status) {
    if (status === 429) return 'Kamu mengirim pesan terlalu cepat. Tunggu sebentar lalu coba lagi ya 🙏';
    if (status === 419) return 'Sesi halaman sudah kedaluwarsa. Muat ulang halaman (F5) lalu coba lagi.';
    if (status === 422) return 'Pesan tidak valid (maksimal 500 karakter).';
    return 'Maaf, koneksi ke asisten sedang bermasalah. Coba lagi sebentar lagi.';
}

/* =====================================================================
 |  Render bubble
 * ===================================================================== */

function removeQuickReplies() {
    list.querySelectorAll('[data-quick]').forEach((n) => n.remove());
}

function userBubble(text) {
    const row = el('div', 'flex justify-end');
    row.append(el('p', 'bubble-user whitespace-pre-line', text));
    list.append(row);
    scrollDown();
}

/**
 * reply = { reply|text, products, quick_replies, form, action, attachment_actions }
 * file  = berkas 📎 yang sedang dibahas (untuk tombol Cetak / Cari barang)
 */
function botBubble(reply, file = null) {
    const row = el('div', 'flex gap-3');
    row.append(el('span', 'avatar-ai', 'AI'));

    const col = el('div', 'min-w-0 space-y-3');
    col.append(el('p', 'bubble-ai whitespace-pre-line', reply.reply ?? reply.text ?? ''));

    if (reply.products?.length) col.append(productRow(reply.products));
    if (file && reply.attachment_actions?.length) col.append(attachmentButtons(reply.attachment_actions, file));
    if (reply.form?.type === 'print') col.append(printForm(reply.form));
    if (reply.action?.url) {
        const a = el('a', 'btn-primary w-fit px-4 py-2 text-sm', reply.action.label);
        a.href = safeUrl(reply.action.url);
        col.append(a);
    }
    if (reply.quick_replies?.length) {
        const chips = el('div', 'flex flex-wrap gap-2');
        chips.dataset.quick = '1';
        reply.quick_replies.forEach((q) => {
            const b = el('button', 'chip', q.label);
            b.type = 'button';
            b.onclick = () => send(q.value);
            chips.append(b);
        });
        col.append(chips);
    }

    row.append(col);
    list.append(row);
    scrollDown();
}

function typing() {
    const row = el('div', 'flex gap-3');
    row.id = 'mengetik';
    row.append(el('span', 'avatar-ai', 'AI'));
    const p = el('p', 'bubble-ai text-gray-400', 'sedang mengetik');
    p.append(el('span', 'animate-pulse', '…'));
    row.append(p);
    list.append(row);
    scrollDown();
    return () => row.remove();
}

/* =====================================================================
 |  Kartu produk (FR-21: Lihat Detail & Tambah ke Keranjang)
 * ===================================================================== */

function productRow(products) {
    const wrap = el('div', 'flex gap-3 overflow-x-auto pb-1');

    products.forEach((p) => {
        const card = el('div', 'flex w-44 shrink-0 flex-col overflow-hidden rounded-xl border border-line bg-white');

        const img = el('div', 'relative h-24 bg-cream-dark');
        if (p.label) img.append(el('span', 'absolute left-2 top-2 z-10 rounded-full bg-navy px-2 py-0.5 text-[10px] font-bold text-white', p.label));
        if (p.image) {
            const i = el('img', 'h-full w-full object-cover');
            i.src = p.image;
            i.alt = p.name;
            i.loading = 'lazy';
            img.append(i);
        }
        card.append(img);

        const body = el('div', 'flex flex-1 flex-col p-3');
        body.append(el('p', 'text-sm font-semibold leading-snug', p.name));
        body.append(el('p', 'text-sm font-bold text-brand', p.price_label));
        body.append(el('p', 'text-[11px] ' + (p.stock > 0 ? 'text-gray-400' : 'font-semibold text-brand'), p.stock > 0 ? `Stok ${p.stock}` : 'Stok habis'));

        const detail = el('a', 'mt-2 text-center text-xs font-semibold text-navy underline', 'Lihat Detail');
        detail.href = safeUrl(p.url);
        body.append(detail);

        const add = el('button', 'mt-2 w-full rounded-md bg-brand py-1.5 text-xs font-semibold text-white hover:bg-brand-dark disabled:cursor-not-allowed disabled:opacity-40', '+ Keranjang');
        add.type = 'button';
        add.disabled = p.stock <= 0;   // FR-13
        add.onclick = () => addToCart(p, add);
        body.append(add);

        card.append(body);
        wrap.append(card);
    });

    return wrap;
}

async function addToCart(product, button) {
    button.disabled = true;
    const { ok, status, data } = await api(URLS.cart_add, { method: 'POST', body: { product_id: product.id, qty: 1, sumber: 'chatbot' } });

    if (ok) {
        button.textContent = '✓ Ditambahkan';
        button.classList.replace('bg-brand', 'bg-success');
        if (cartCount) cartCount.textContent = data?.jumlah ?? ((parseInt(cartCount.textContent) || 0) + 1);
        toast(product.name + ' masuk keranjang');
        return;
    }

    button.disabled = false;
    if (status === 401) {
        botBubble({ reply: 'Masuk dulu ya untuk menambahkan produk ke keranjang.', action: { label: 'Masuk / Daftar', url: URLS.login } });
    } else if (status === 404 || status === 405) {
        toast('Fitur keranjang belum tersambung ke backend');
    } else {
        toast(data?.message ?? 'Gagal menambahkan ke keranjang');
    }
}

/* =====================================================================
 |  Formulir cetak di dalam chat (FR-22) → dikirim ke Print Service (M-06)
 * ===================================================================== */

/** "1-5, 8, 11-13" → 9. Kosong = null. Format salah = NaN. Harga final tetap dihitung server. */
function countPages(range) {
    const text = range.trim();
    if (!text) return null;
    if (!/^\d+(\s*-\s*\d+)?(\s*,\s*\d+(\s*-\s*\d+)?)*$/.test(text)) return NaN;

    return text.split(',').reduce((sum, part) => {
        const [a, b] = part.split('-').map((n) => parseInt(n));
        return sum + (isNaN(b) ? 1 : Math.max(0, b - a + 1));
    }, 0);
}

function field(label, control, hint = null) {
    const w = el('div');
    w.append(el('label', 'mb-1 block text-xs font-semibold', label), control);
    if (hint) w.append(el('p', 'mt-1 text-[11px] text-gray-500', hint));
    return w;
}

function printForm(cfg) {
    const f = el('form', 'w-full max-w-md space-y-3 rounded-2xl border border-line bg-white p-4');
    f.noValidate = true;

    // Penanda asal pesanan untuk statistik admin (web / chatbot)
    const sumber = el('input');
    sumber.type = 'hidden';
    sumber.name = 'sumber';
    sumber.value = 'chatbot';
    f.append(sumber);

    // Berkas
    const file = el('input', 'block w-full text-sm file:mr-3 file:rounded-lg file:border-0 file:bg-navy file:px-4 file:py-2 file:text-white');
    file.type = 'file';
    file.name = 'dokumen';
    file.accept = cfg.accept;
    file.required = true;
    f.append(field('Berkas dokumen *', file, `PDF, DOCX, JPG, PNG · maks. ${cfg.max_size_mb} MB`));

    // Jenis cetak (tarif dari pengaturan toko)
    const rates = el('select', 'input py-2');
    rates.name = 'jenis';
    cfg.rates.forEach((r) => {
        const o = el('option', '', `${r.name} — ${rupiah(r.price_per_page)}/hal`);
        o.value = r.id;
        o.dataset.price = r.price_per_page;
        rates.append(o);
    });

    // Ukuran kertas
    const size = el('select', 'input py-2');
    size.name = 'ukuran';
    cfg.sizes.forEach((s) => {
        const o = el('option', '', s);
        o.value = s;
        size.append(o);
    });
    const row = el('div', 'grid grid-cols-2 gap-2');
    row.append(field('Jenis cetak', rates), field('Ukuran kertas', size));
    f.append(row);

    // Halaman & salinan
    const grid = el('div', 'grid grid-cols-[2fr_1fr] gap-2');
    const range = el('input', 'input py-2');
    range.name = 'halaman';
    range.placeholder = '1-24';
    range.required = true;
    const copies = el('input', 'input py-2');
    copies.name = 'salinan';
    copies.type = 'number';
    copies.min = 1;
    copies.max = 100;
    copies.value = 1;
    grid.append(field('Halaman yang dicetak *', range), field('Salinan', copies));
    f.append(grid);
    f.append(el('p', '-mt-1 text-[11px] text-gray-500', 'Contoh halaman: 1-5, 8, 11-13'));

    // Catatan
    const notes = el('input', 'input py-2');
    notes.name = 'catatan';
    notes.maxLength = 500;
    notes.placeholder = 'Contoh: hitam-putih, tolong dijilid';
    f.append(field('Catatan khusus', notes));

    const estimate = el('p', 'text-sm font-semibold text-navy');
    const error = el('p', 'hidden text-sm font-semibold text-brand');
    const submit = el('button', 'btn-primary w-full py-2.5 text-sm', 'Tambahkan ke Pesanan');
    submit.type = 'submit';
    f.append(estimate, error, submit);

    const calc = () => {
        const price = parseInt(rates.selectedOptions[0]?.dataset.price ?? 0);
        const pages = countPages(range.value);
        const n = Math.max(1, parseInt(copies.value) || 1);
        estimate.textContent = pages && !isNaN(pages)
            ? `Estimasi: ${pages} hal × ${n} salinan = ${rupiah(pages * n * price)}`
            : 'Estimasi dihitung setelah jumlah halaman diketahui.';
        return pages && !isNaN(pages) ? pages * n * price : null;
    };
    [rates, range, copies].forEach((c) => c.addEventListener('input', calc));
    calc();

    // File dari ikon 📎
    if (pendingFile) {
        const dt = new DataTransfer();
        dt.items.add(pendingFile);
        file.files = dt.files;
        pendingFile = null;
    }

    f.addEventListener('submit', async (e) => {
        e.preventDefault();
        const showError = (msg) => { error.textContent = msg; error.classList.remove('hidden'); };
        error.classList.add('hidden');

        const doc = file.files[0];
        if (!doc) return showError('Pilih berkas dokumen dulu.');
        if (doc.size > cfg.max_size_mb * 1024 * 1024) return showError(`Ukuran berkas maksimal ${cfg.max_size_mb} MB.`);
        const pages = countPages(range.value);
        if (pages === null) return showError('Isi halaman yang dicetak. Contoh: 1-24');
        if (isNaN(pages)) return showError('Format halaman salah. Contoh: 1-5, 8');

        submit.disabled = true;
        submit.textContent = 'Mengirim…';
        const clientEstimate = calc();

        const { ok, status, data } = await api(cfg.submit_url, { method: 'POST', body: new FormData(f), json: false });

        if (ok) {
            f.querySelectorAll('input, select, button').forEach((c) => (c.disabled = true));
            submit.textContent = '✓ Sudah ditambahkan';
            const est = Math.round(data?.estimated_cost ?? data?.estimate ?? clientEstimate ?? 0) || null;
            const res = await api(URLS.message, { method: 'POST', body: { event: 'print_submitted', estimate: est } });
            if (res.data?.reply) botBubble(res.data.reply);
            return;
        }

        submit.disabled = false;
        submit.textContent = 'Tambahkan ke Pesanan';
        if (status === 401) return showError('Kamu perlu login dulu untuk mengajukan cetak.');
        if (status === 419) return showError('Sesi halaman kedaluwarsa. Muat ulang halaman lalu coba lagi.');
        if (status === 422 && data?.errors) return showError(Object.values(data.errors).flat()[0]);
        showError(data?.message ?? 'Gagal mengirim pengajuan. Coba lagi.');
    });

    return f;
}

/* =====================================================================
 |  Kirim pesan
 * ===================================================================== */

async function send(text) {
    text = text.trim();
    if (!text || busy) return;

    removeQuickReplies();
    userBubble(text);
    setBusy(true);
    const stop = typing();

    const { ok, status, data } = await api(URLS.message, { method: 'POST', body: { message: text } }).catch(() => ({ ok: false, status: 0 }));

    stop();
    setBusy(false);

    if (ok && data?.reply) {
        botBubble(data.reply);
        refreshHistory();
    } else {
        botBubble({ reply: errorText(status) });
    }
}

form.addEventListener('submit', (e) => {
    e.preventDefault();
    const text = input.value;
    input.value = '';
    send(text);
});

/* =====================================================================
 |  Lampiran 📎: pilih Cetak atau Cari barang dari dokumen
 * ===================================================================== */

const MAX_MB = 20;
const ekstensi = (file) => (file.name.split('.').pop() || '').toLowerCase();

/** Tombol pilihan untuk berkas yang dilampirkan. actions: ['print', 'search'] */
function attachmentButtons(actions, file) {
    const wrap = el('div', 'flex flex-wrap gap-2');
    const tombol = {
        print:  ['🖨️ Cetak berkas ini', () => printFile(file)],
        search: ['🔍 Cari barang dari dokumen ini', () => searchFile(file)],
    };

    actions.filter((a) => tombol[a]).forEach((a) => {
        const [label, aksi] = tombol[a];
        const b = el('button', 'chip', label);
        b.type = 'button';
        b.onclick = () => {
            if (busy) return;
            wrap.querySelectorAll('button').forEach((x) => (x.disabled = true, x.classList.add('opacity-50')));
            aksi();
        };
        wrap.append(b);
    });

    return wrap;
}

function printFile(file) {
    pendingFile = file;   // otomatis dipasang di formulir cetak berikutnya
    send('Saya mau cetak dokumen');
}

async function searchFile(file) {
    if (busy) return;
    if (file.size > MAX_MB * 1024 * 1024) return botBubble({ reply: `Ukuran berkas maksimal ${MAX_MB} MB.` });

    removeQuickReplies();
    userBubble('🔍 Cari barang dari ' + file.name);
    setBusy(true);
    const stop = typing();

    const body = new FormData();
    body.append('aksi', 'cari');
    // Tamu tidak mengunggah berkas: server langsung membalas "login dulu"
    if (root.dataset.loggedIn === '1') body.append('dokumen', file);
    const { ok, status, data } = await api(URLS.lampiran, { method: 'POST', body, json: false }).catch(() => ({ ok: false, status: 0 }));

    stop();
    setBusy(false);

    if (ok && data?.reply) {
        botBubble(data.reply, file);
        refreshHistory();
    } else if (status === 422 && data?.errors) {
        botBubble({ reply: Object.values(data.errors).flat()[0] });
    } else {
        botBubble({ reply: errorText(status) });
    }
}

attach.addEventListener('change', async () => {
    const doc = attach.files[0];
    attach.value = '';
    if (!doc) return;

    // Kalau ada formulir cetak yang belum dikirim, isi berkasnya di sana
    const forms = [...list.querySelectorAll('form')].filter((f) => !f.querySelector('button[type="submit"]').disabled);
    const open = forms.at(-1);
    if (open) {
        const dt = new DataTransfer();
        dt.items.add(doc);
        open.querySelector('input[type="file"]').files = dt.files;
        toast('Berkas ' + doc.name + ' dipilih');
        open.scrollIntoView({ behavior: 'smooth', block: 'center' });
        return;
    }

    if (busy) return;
    removeQuickReplies();
    userBubble('📎 ' + doc.name);
    setBusy(true);
    const stop = typing();

    // Hanya nama & jenis berkas yang dikirim di sini; isinya baru diunggah kalau pelanggan memilih
    const { ok, status, data } = await api(URLS.lampiran, {
        method: 'POST',
        body: { aksi: 'pilih', nama: doc.name, ekstensi: ekstensi(doc) },
    }).catch(() => ({ ok: false, status: 0 }));

    stop();
    setBusy(false);

    if (ok && data?.reply) {
        botBubble(data.reply, doc);
        refreshHistory();
    } else if (status === 422) {
        botBubble({ reply: 'Berkas harus PDF, DOCX, JPG, atau PNG.' });
    } else {
        botBubble({ reply: errorText(status) });
    }
});

/* =====================================================================
 |  Riwayat & Chat Baru
 * ===================================================================== */

function renderConversation(payload) {
    list.innerHTML = '';
    (payload.messages ?? []).forEach((m) => (m.sender === 'user' ? userBubble(m.text) : botBubble(m)));
    if (payload.greeting) botBubble(payload.greeting);
    renderSessions(payload.sessions ?? []);
    chat.scrollTop = chat.scrollHeight;
}

function renderSessions(sessions) {
    if (!historyNav) return;
    historyNav.innerHTML = '';

    if (!sessions.length) {
        historyNav.append(el('p', 'px-3 py-2 text-white/50', root.dataset.loggedIn === '1' ? 'Belum ada riwayat.' : 'Masuk untuk menyimpan riwayat chat.'));
        return;
    }

    sessions.forEach((s) => {
        const b = el('button', 'block w-full truncate rounded-lg px-3 py-2 text-left ' + (s.active ? 'bg-white/15 font-semibold' : 'text-white/75 hover:bg-white/10'), s.title);
        b.type = 'button';
        b.onclick = async () => {
            const { ok, data } = await api(URLS.open.replace('__TOKEN__', s.token), { method: 'POST' });
            if (ok) renderConversation(data);
        };
        historyNav.append(b);
    });
}

async function refreshHistory() {
    if (root.dataset.loggedIn !== '1') return;
    const { ok, data } = await api(URLS.history);
    if (ok) renderSessions(data.sessions ?? []);
}

document.getElementById('chat-baru')?.addEventListener('click', async () => {
    const { ok, data } = await api(URLS.reset, { method: 'POST' });
    if (ok) renderConversation(data);
});

/* =====================================================================
 |  Mulai
 * ===================================================================== */

(async () => {
    const { ok, data } = await api(URLS.history).catch(() => ({ ok: false }));
    if (ok) {
        renderConversation(data);
    } else {
        botBubble({ reply: errorText(0) });
    }
    input.focus();
})();
