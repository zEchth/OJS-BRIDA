import Alpine from 'alpinejs';

window.Alpine = Alpine;

/**
 * Dialog konfirmasi menggantikan window.confirm().
 * Pemakaian: pasang data-confirm="Pesan" pada <form> (atau pada tombol submit-nya).
 * Opsional: data-confirm-title, data-confirm-ok (label tombol), data-confirm-tone="danger|gold".
 * Form tetap dikirim lewat requestSubmit() setelah pengguna menyetujui, jadi validasi dan spinner tombol tetap jalan.
 */
Alpine.data('confirmDialog', () => ({
    isOpen: false,
    title: 'Konfirmasi tindakan',
    message: '',
    okLabel: 'Ya, lanjutkan',
    tone: 'danger',
    proceed: null,
    opener: null,

    show(detail) {
        this.title = detail.title;
        this.message = detail.message;
        this.okLabel = detail.okLabel;
        this.tone = detail.tone;
        this.proceed = detail.proceed;
        this.opener = document.activeElement;
        this.isOpen = true;
        // Fokus awal di "Batal" supaya Enter tidak langsung menyetujui aksi yang merusak
        this.$nextTick(() => this.$refs.cancel?.focus());
    },

    close() {
        if (! this.isOpen) return;
        this.isOpen = false;
        this.proceed = null;
        this.$nextTick(() => this.opener?.focus?.());
    },

    accept() {
        const proceed = this.proceed;
        this.isOpen = false;
        this.proceed = null;
        proceed?.();
    },

    /** Fokus tidak keluar dari dialog saat menekan Tab */
    trap(event) {
        const items = [...this.$refs.panel.querySelectorAll('button:not([disabled])')];
        if (! items.length) return;
        const first = items[0];
        const last = items[items.length - 1];
        if (event.shiftKey && document.activeElement === first) {
            event.preventDefault();
            last.focus();
        } else if (! event.shiftKey && document.activeElement === last) {
            event.preventDefault();
            first.focus();
        }
    },
}));

/** "Hapus ..." menjadi tombol "Ya, hapus"; kalimat lain memakai "Ya, lanjutkan". */
const okLabelFor = (message) => {
    const verb = (message.trim().split(/\s+/)[0] || '').toLowerCase();
    const verbs = ['hapus', 'tolak', 'tarik', 'batalkan', 'lepas', 'arsipkan', 'nonaktifkan'];

    return verbs.includes(verb) ? `Ya, ${verb}` : 'Ya, lanjutkan';
};

document.addEventListener('submit', (event) => {
    const form = event.target;
    if (! (form instanceof HTMLFormElement) || form.dataset.confirmed === '1') return;

    const source = event.submitter?.dataset.confirm ? event.submitter : (form.dataset.confirm ? form : null);
    if (! source) return;

    event.preventDefault();

    const message = source.dataset.confirm;
    const submitter = event.submitter ?? null;

    // Halaman tanpa komponen dialog: pakai konfirmasi bawaan browser agar aksi tidak lolos tanpa tanya
    if (! window.__confirmDialogReady) {
        if (window.confirm(message)) {
            form.dataset.confirmed = '1';
            form.requestSubmit(submitter);
        }
        return;
    }

    window.dispatchEvent(new CustomEvent('confirm-request', {
        detail: {
            message,
            title: source.dataset.confirmTitle || 'Konfirmasi tindakan',
            okLabel: source.dataset.confirmOk || okLabelFor(message),
            tone: source.dataset.confirmTone || 'danger',
            proceed: () => {
                form.dataset.confirmed = '1';
                form.requestSubmit(submitter);
                // Setelah kirim (atau bila dibatalkan validasi), form boleh dikonfirmasi lagi
                setTimeout(() => delete form.dataset.confirmed, 0);
            },
        },
    }));
}, true);

/**
 * Form filter otomatis: pasang data-auto-submit pada <form method="GET"> bilah filter.
 * Dropdown dan kotak centang langsung menerapkan filter; kolom teks setelah pengguna berhenti mengetik.
 * Isian kosong tidak ikut ke URL, dan kolom cari yang sedang diketik difokuskan lagi setelah halaman dimuat.
 */
const AUTO_SUBMIT_DELAY = 600;
const AUTO_SUBMIT_FOCUS_KEY = 'autoSubmitFocus';
const autoSubmitTimers = new WeakMap();

const filterQuery = (form) => {
    const params = new URLSearchParams();
    for (const [key, value] of new FormData(form)) {
        if (typeof value === 'string' && value.trim() !== '') params.append(key, value.trim());
    }
    return params.toString();
};

const applyFilters = (form) => {
    clearTimeout(autoSubmitTimers.get(form));
    const query = filterQuery(form);
    if (query === form.dataset.autoSubmitInitial) return;

    const active = document.activeElement;
    try {
        if (active?.form === form && active.type === 'text') {
            sessionStorage.setItem(AUTO_SUBMIT_FOCUS_KEY, JSON.stringify({ path: location.pathname, name: active.name }));
        }
    } catch (e) { /* penyimpanan sesi tidak tersedia: fokus tidak dipulihkan */ }

    const url = new URL(form.action || location.href, location.href);
    url.search = query;
    location.assign(url.toString());
};

document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('form[data-auto-submit]').forEach((form) => {
        form.dataset.autoSubmitInitial = filterQuery(form);
    });

    try {
        const saved = JSON.parse(sessionStorage.getItem(AUTO_SUBMIT_FOCUS_KEY) || 'null');
        sessionStorage.removeItem(AUTO_SUBMIT_FOCUS_KEY);
        if (saved?.path === location.pathname) {
            const input = document.querySelector(`form[data-auto-submit] input[name="${CSS.escape(saved.name)}"]`);
            input?.focus();
            input?.setSelectionRange(input.value.length, input.value.length);
        }
    } catch (e) { /* abaikan */ }
});

document.addEventListener('change', (event) => {
    const form = event.target.closest?.('form[data-auto-submit]');
    if (form && event.target.matches('select, input[type=checkbox], input[type=radio]')) applyFilters(form);
});

document.addEventListener('input', (event) => {
    const form = event.target.closest?.('form[data-auto-submit]');
    if (! form || ! event.target.matches('input[type=text], input[type=search]')) return;
    clearTimeout(autoSubmitTimers.get(form));
    autoSubmitTimers.set(form, setTimeout(() => applyFilters(form), AUTO_SUBMIT_DELAY));
});

document.addEventListener('submit', (event) => {
    const form = event.target;
    if (! (form instanceof HTMLFormElement) || ! form.matches('[data-auto-submit]')) return;
    event.preventDefault();
    delete form.dataset.autoSubmitInitial;
    applyFilters(form);
});

/**
 * Pemuat daftar saran dari endpoint JSON (?q=kata kunci) untuk kolom yang menampilkan daftar sambil mengetik.
 * Permintaan ditunda 250 ms setelah ketikan terakhir; jawaban permintaan lama diabaikan bila sudah ada yang lebih baru.
 * results bernilai null sampai pertama kali dimuat.
 */
const suggestionLoader = (url) => ({
    results: null,
    loading: false,
    failed: false,
    timer: null,
    requestId: 0,

    queue(query) {
        clearTimeout(this.timer);
        this.timer = setTimeout(() => this.load(query), 250);
    },

    async load(query) {
        const id = ++this.requestId;
        this.loading = true;
        this.failed = false;

        try {
            const response = await fetch(url + '?q=' + encodeURIComponent(query.trim()), { headers: { Accept: 'application/json' } });
            if (! response.ok) throw new Error(response.statusText);
            const data = await response.json();
            if (id === this.requestId) this.results = data;
        } catch (e) {
            if (id === this.requestId) {
                this.failed = true;
                this.results ??= [];
            }
        } finally {
            if (id === this.requestId) this.loading = false;
        }
    },
});

/**
 * Saran reviewer di kolom cari undangan reviewer: daftar kandidat muncul saat kolom difokuskan dan
 * diperbarui sambil mengetik, tanpa menekan Cari. Tombol Cari tetap bekerja sebagai cadangan.
 * config: url (endpoint JSON kandidat), taken (ID yang sudah diundang di ronde ini), reinvite (ID yang bisa diundang ulang).
 */
Alpine.data('reviewerPicker', (config) => ({
    ...suggestionLoader(config.url),

    stateOf(id) {
        if (config.taken.includes(id)) return 'taken';
        return config.reinvite.includes(id) ? 'reinvite' : 'new';
    },
}));

/**
 * Daftar pengguna di bawah kolom email (form Tambah staf Admin Sistem): muncul saat kolom difokuskan,
 * tersaring sambil mengetik nama atau email, dan memilih satu nama mengisi kolom email.
 * config: url (endpoint JSON pengguna).
 */
Alpine.data('userSuggest', (config) => ({
    ...suggestionLoader(config.url),
    open: false,

    show(query) {
        this.open = true;
        this.queue(query);
    },

    pick(user) {
        const input = this.$root.querySelector('input[name=email]');
        input.value = user.email;
        this.open = false;
        clearTimeout(this.timer);
    },
}));

/**
 * Daftar seret-urutkan, meniru pola Arc Reorderable List. Pasang x-data="reorderList({ label })" pada wadah daftar;
 * tiap baris anak langsung diberi data-reorder-item (opsional data-reorder-title untuk pengumuman, data-move-url untuk
 * menyimpan ke server) dan memuat <x-reorder-handle>. Nomor urut di dalam baris ditandai data-reorder-number.
 *
 * - Seret pegangan: baris mengikuti penunjuk secara vertikal, baris lain bergeser memberi tempat, dilepas untuk menaruh.
 * - Keyboard (pegangan terfokus): panah atas/bawah memindah satu langkah; fokus tetap di pegangan baris yang dipindah.
 * - Baris dengan data-move-url: baris dipindah di DOM lalu posisi baru (1 = teratas) dikirim lewat POST { position };
 *   permintaan diantrekan berurutan. Bila gagal, halaman dimuat ulang agar urutan kembali sesuai server.
 * - Baris tanpa data-move-url (daftar x-for): event "reorder" { from, to } dikirim ke wadah; pemilik data yang memindah butir.
 * - Setiap perpindahan diumumkan lewat wilayah aria-live: "<judul>, posisi n dari m."
 */
Alpine.data('reorderList', (config = {}) => ({
    drag: null,
    saving: Promise.resolve(),
    live: null,
    root: null,

    init() {
        // Disimpan karena baris boleh punya x-data sendiri; di dalam baris itu $el menunjuk baris, bukan wadah daftar
        this.root = this.$el;
        this.live = document.createElement('p');
        this.live.className = 'sr-only';
        this.live.setAttribute('aria-live', 'polite');
        document.body.appendChild(this.live);
    },

    destroy() {
        this.live?.remove();
    },

    rows() {
        return [...this.root.children].filter((child) => child.hasAttribute('data-reorder-item'));
    },

    rowOf(handle) {
        return handle.closest('[data-reorder-item]');
    },

    grab(event) {
        if (event.button !== 0) return;
        event.preventDefault();

        const handle = event.currentTarget;
        const row = this.rowOf(handle);
        const rows = this.rows();
        const from = rows.indexOf(row);
        if (from === -1) return;

        const rects = rows.map((item) => item.getBoundingClientRect());
        const gap = rows.length > 1 ? Math.max(0, rects[1].top - rects[0].bottom) : 0;
        const move = (e) => this.follow(e);
        const release = () => this.release();

        handle.setPointerCapture(event.pointerId);
        handle.addEventListener('pointermove', move);
        handle.addEventListener('pointerup', release);
        handle.addEventListener('pointercancel', release);
        row.setAttribute('data-lifted', '');

        this.drag = { handle, row, rows, rects, from, to: from, startY: event.clientY, shift: rects[from].height + gap, move, release };
    },

    follow(event) {
        const d = this.drag;
        if (! d) return;

        const last = d.rects.length - 1;
        const offset = Math.min(Math.max(event.clientY - d.startY, d.rects[0].top - d.rects[d.from].top), d.rects[last].bottom - d.rects[d.from].bottom);
        const center = d.rects[d.from].top + d.rects[d.from].height / 2 + offset;

        let to = d.from;
        d.rects.forEach((rect, index) => {
            const middle = rect.top + rect.height / 2;
            if (index < d.from && center <= middle) to = Math.min(to, index);
            if (index > d.from && center >= middle) to = Math.max(to, index);
        });

        d.row.style.transform = `translateY(${offset}px)`;
        d.rows.forEach((item, index) => {
            if (item === d.row) return;
            if (index > d.from && index <= to) item.style.transform = `translateY(${-d.shift}px)`;
            else if (index < d.from && index >= to) item.style.transform = `translateY(${d.shift}px)`;
            else item.style.transform = '';
        });
        d.to = to;
    },

    release() {
        const d = this.drag;
        if (! d) return;
        this.drag = null;

        d.handle.removeEventListener('pointermove', d.move);
        d.handle.removeEventListener('pointerup', d.release);
        d.handle.removeEventListener('pointercancel', d.release);

        // Lepas geseran tanpa animasi supaya baris tidak "terbang" kembali sebelum dipindah di DOM
        d.rows.forEach((item) => { item.style.transition = 'none'; item.style.transform = ''; });
        d.row.offsetHeight;
        d.rows.forEach((item) => { item.style.transition = ''; });
        d.row.removeAttribute('data-lifted');

        if (d.to !== d.from) this.commit(d.row, d.from, d.to);
    },

    step(event, direction) {
        const row = this.rowOf(event.currentTarget);
        const rows = this.rows();
        const from = rows.indexOf(row);
        const to = from + direction;

        if (from === -1 || to < 0 || to >= rows.length) {
            this.announce(`${row.dataset.reorderTitle || 'Butir'} sudah di posisi ${direction < 0 ? 'teratas' : 'terbawah'}.`);
            return;
        }

        row.setAttribute('data-lifted', '');
        setTimeout(() => row.removeAttribute('data-lifted'), 260);
        this.commit(row, from, to);
    },

    commit(row, from, to) {
        const rows = this.rows();
        const title = row.dataset.reorderTitle || 'Butir';
        this.announce(`${title}, posisi ${to + 1} dari ${rows.length}.`);

        if (! row.dataset.moveUrl) {
            this.root.dispatchEvent(new CustomEvent('reorder', { detail: { from, to }, bubbles: true }));
            this.$nextTick(() => this.rows()[to]?.querySelector('[data-reorder-handle]')?.focus());
            return;
        }

        this.root.insertBefore(row, to > from ? rows[to].nextSibling : rows[to]);
        row.querySelector('[data-reorder-handle]')?.focus();
        this.renumber();
        this.save(row.dataset.moveUrl, to + 1);
    },

    renumber() {
        this.rows().forEach((row, index) => {
            row.querySelectorAll('[data-reorder-number]').forEach((number) => {
                if (number.closest('[data-reorder-item]') === row) number.textContent = String(index + 1);
            });
        });
    },

    save(url, position) {
        const token = document.querySelector('meta[name="csrf-token"]')?.content ?? '';

        this.saving = this.saving
            .then(() => fetch(url, {
                method: 'POST',
                headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token, 'X-Requested-With': 'XMLHttpRequest' },
                body: JSON.stringify({ position }),
            }))
            .then((response) => { if (! response.ok) throw new Error(String(response.status)); })
            .catch(() => {
                this.announce('Urutan gagal disimpan. Halaman dimuat ulang.');
                setTimeout(() => window.location.reload(), 1200);
            });
    },

    announce(message) {
        if (! this.live) return;
        this.live.textContent = '';
        setTimeout(() => { this.live.textContent = message; }, 50);
    },
}));

/**
 * Isian ikut dibawa: form di dalam [data-carry-form="id"] turut mengirim isian form ber-id itu (tanpa _token dan
 * _method), supaya server bisa menampilkannya lagi setelah halaman dimuat ulang. Dipakai form penulis di langkah
 * metadata wizard. Event formdata hanya terjadi saat form benar-benar dikirim.
 */
document.addEventListener('formdata', (event) => {
    const source = document.getElementById(event.target.closest?.('[data-carry-form]')?.dataset.carryForm);
    if (! source) return;

    for (const [name, value] of new FormData(source)) {
        if (! name.startsWith('_')) event.formData.append(name, value);
    }
});

/** Isian <form data-saved> berbeda dari nilai tersimpan (JSON di atributnya; daftar dikirim sebagai nama[]). */
const hasUnsavedInput = (form) => {
    const data = new FormData(form);
    const normalize = (value) => String(value ?? '').replace(/\r\n/g, '\n').trim();

    return Object.entries(JSON.parse(form.dataset.saved)).some(([name, saved]) => (Array.isArray(saved)
        ? normalize(data.getAll(`${name}[]`).join('\n')) !== normalize(saved.join('\n'))
        : normalize(data.get(name)) !== normalize(saved)));
};

/**
 * Bilah simpan yang hanya tampil bila isian <form x-ref="form" data-saved> berbeda dari nilai tersimpan (isian boleh di
 * luar form lewat atribut form="..."). Batal mengembalikan isian ke nilai tersimpan.
 */
Alpine.data('unsavedForm', () => ({
    dirty: false,

    init() {
        this.$nextTick(() => this.check());
    },

    check() {
        this.dirty = hasUnsavedInput(this.$refs.form);
    },

    reset() {
        Object.entries(JSON.parse(this.$refs.form.dataset.saved)).forEach(([name, value]) => {
            this.$refs.form.elements.namedItem(name).value = value ?? '';
        });
        this.check();
    },
}));

/**
 * Peringatan sebelum halaman ditinggalkan (pindah halaman, muat ulang, tutup tab, atau mengirim form lain) bila:
 * ada berkas terpilih yang belum diunggah (atribut data-upload-pending pada <x-file-upload submit>), atau isian
 * <form data-saved> belum disimpan. Tidak diperingatkan saat mengirim form itu sendiri, atau form yang membawa
 * isiannya (data-carry-form). Teks dialog ditentukan browser. Bila pengguna memilih tetap di halaman, event
 * leave-cancelled mematikan spinner tombol form lain yang batal terkirim.
 */
let submittingForm = null;

// Didaftarkan di window agar berjalan setelah penangan lain yang bisa membatalkan pengiriman (mis. data-confirm)
window.addEventListener('submit', (event) => {
    if (! event.defaultPrevented) submittingForm = event.target;
});

window.addEventListener('beforeunload', (event) => {
    const losesSelection = [...document.querySelectorAll('[data-upload-pending]')]
        .some((list) => ! submittingForm || list.closest('form') !== submittingForm);
    const carriedFormId = submittingForm?.closest('[data-carry-form]')?.dataset.carryForm;
    const losesInput = [...document.querySelectorAll('form[data-saved]')]
        .some((form) => form !== submittingForm && form.id !== carriedFormId && hasUnsavedInput(form));
    if (! losesSelection && ! losesInput) return;

    submittingForm = null;
    event.preventDefault();
    event.returnValue = '';
    setTimeout(() => window.dispatchEvent(new CustomEvent('leave-cancelled')), 0);
});

/**
 * Kolom unggah berkas (komponen Blade <x-file-upload>), terinspirasi blok File Upload dari Arc UI.
 * Zona seret-lepas berperan sebagai tombol (Enter atau Spasi membuka pemilih berkas), berkas terpilih tampil
 * sebagai daftar dengan tombol hapus, dan berkas yang melanggar jenis atau ukuran tetap tampil dengan pesan galat
 * tetapi tidak ikut terkirim. Input berkas asli tetap ada di dalam form, jadi pengiriman form biasa tidak berubah.
 * Pengumuman status lewat wilayah aria-live; setelah berkas dihapus, fokus pindah ke tombol hapus tetangga atau ke zona.
 * Berkas gambar tampil dengan pratinjau. Alamat pratinjau (blob) disimpan di Map yang sengaja tidak reaktif, supaya
 * membebaskannya di reset() tidak membuat x-effect pemanggil ikut bergantung pada daftar berkas.
 */
Alpine.data('fileUpload', (config, previews = new Map()) => ({
    accept: (config.accept || '').split(',').map((token) => token.trim().toLowerCase()).filter(Boolean),
    maxSize: config.maxSize || null,
    multiple: Boolean(config.multiple),
    submitMode: Boolean(config.submit),
    existing: config.existing || null,
    removed: false,
    lastKey: undefined,
    items: [],
    dragging: false,
    status: '',
    nextId: 1,

    formatSize(bytes) {
        if (bytes >= 1048576) return `${(bytes / 1048576).toFixed(1).replace('.', ',')} MB`;
        return `${Math.max(1, Math.round(bytes / 1024))} KB`;
    },

    matchesAccept(file) {
        if (! this.accept.length) return true;
        const name = file.name.toLowerCase();
        const type = (file.type || '').toLowerCase();

        return this.accept.some((token) => {
            if (token.startsWith('.')) return name.endsWith(token);
            if (token.endsWith('/*')) return type.startsWith(token.slice(0, -1));
            return type === token;
        });
    },

    problem(file) {
        if (! this.matchesAccept(file)) return 'Jenis berkas tidak diizinkan.';
        if (this.maxSize && file.size > this.maxSize) return `Ukuran melebihi ${this.formatSize(this.maxSize)}.`;
        return null;
    },

    /** Berkas lama diganti bila berkas baru yang lolos validasi dipilih (hanya untuk kolom satu berkas). */
    get replaced() {
        return ! this.multiple && this.items.some((item) => ! item.error);
    },

    /** Ada berkas valid yang sudah dipilih tetapi belum dikirim lewat tombol Unggah (hanya mode submit). */
    get pending() {
        return this.submitMode && this.items.some((item) => ! item.error);
    },

    /** Bersihkan pilihan bila kolom dipakai ulang untuk data lain (mis. panel samping yang berganti item). */
    reset(key) {
        if (key === this.lastKey) return;
        this.lastKey = key;
        this.releasePreviews();
        this.items = [];
        this.status = '';
        this.$refs.input.value = '';
    },

    createPreview(id, file) {
        if (! file.type.startsWith('image/')) return null;
        previews.set(id, URL.createObjectURL(file));
        return previews.get(id);
    },

    releasePreviews(ids = [...previews.keys()]) {
        ids.filter((id) => previews.has(id)).forEach((id) => {
            URL.revokeObjectURL(previews.get(id));
            previews.delete(id);
        });
    },

    destroy() {
        this.releasePreviews();
    },

    open() {
        if (this.$refs.input.disabled) return;
        this.$refs.input.click();
    },

    onPick(event) {
        this.add([...event.target.files]);
    },

    onDrop(event) {
        this.dragging = false;
        if (this.$refs.input.disabled) return;
        this.add([...event.dataTransfer.files]);
    },

    add(files) {
        if (! files.length) return;

        if (! this.multiple) this.releasePreviews();

        const incoming = (this.multiple ? files : files.slice(0, 1)).map((file) => {
            const id = this.nextId++;
            const error = this.problem(file);

            return { id, file, error, preview: error ? null : this.createPreview(id, file) };
        });

        this.items = this.multiple ? [...this.items, ...incoming] : incoming;
        this.sync();

        const rejected = incoming.filter((item) => item.error);
        const accepted = incoming.length - rejected.length;
        const parts = [];
        if (accepted) parts.push(accepted === 1 ? `Berkas ${incoming.find((item) => ! item.error).file.name} ditambahkan.` : `${accepted} berkas ditambahkan.`);
        if (accepted) parts.push(this.submitMode ? 'Belum diunggah, tekan tombol Unggah.' : 'Belum tersimpan, tekan tombol Simpan.');
        rejected.forEach((item) => parts.push(`Berkas ${item.file.name} ditolak: ${item.error}`));
        this.status = parts.join(' ');
    },

    /** Isi input berkas asli hanya dengan berkas yang lolos validasi. */
    sync() {
        const transfer = new DataTransfer();
        this.items.filter((item) => ! item.error).forEach((item) => transfer.items.add(item.file));
        this.$refs.input.files = transfer.files;
    },

    remove(index) {
        // Diambil sebelum splice: sesudah baris x-for hilang, $root dan $refs dari tombol di baris itu tidak terbaca lagi
        const root = this.$root;
        const zone = this.$refs.zone;
        const [removed] = this.items.splice(index, 1);
        this.releasePreviews([removed.id]);
        this.sync();
        this.status = this.submitMode ? `Pilihan berkas ${removed.file.name} dibatalkan.` : `Berkas ${removed.file.name} dihapus.`;

        this.$nextTick(() => {
            const buttons = root.querySelectorAll('[data-file-remove]');
            (buttons[Math.min(index, buttons.length - 1)] ?? zone).focus();
        });
    },
}));

/**
 * Popover bawaan browser (atribut popover) yang ditempatkan di dekat tombol pemicunya (x-ref="trigger" dan "panel").
 * Popover tampil di lapisan teratas sehingga tidak terpotong tabel atau kartu; posisinya dihitung di bawah tombol,
 * rata kanan, pindah ke atas bila ruang bawah tidak cukup, dan tetap di dalam layar.
 */
Alpine.data('anchoredPopover', () => ({
    place() {
        const { trigger, panel } = this.$refs;
        if (! panel.matches(':popover-open')) return;

        const gap = 8;
        const anchor = trigger.getBoundingClientRect();
        const left = Math.min(Math.max(gap, anchor.right - panel.offsetWidth), window.innerWidth - panel.offsetWidth - gap);
        const below = anchor.bottom + gap;
        const fitsBelow = below + panel.offsetHeight <= window.innerHeight - gap;

        panel.style.left = `${left}px`;
        panel.style.top = `${fitsBelow ? below : Math.max(gap, anchor.top - gap - panel.offsetHeight)}px`;
    },
}));

/** Batas gambar yang disisipkan lewat editor teks kaya; sama dengan aturan server (max:5120). */
const MAX_EDITOR_IMAGE_BYTES = 5 * 1024 * 1024;

/**
 * Editor teks kaya (Tiptap). Dimuat dinamis supaya halaman publik tidak ikut menanggung ukurannya.
 * Pemakaian lewat komponen Blade <x-rich-editor>.
 */
Alpine.data('richEditor', (config) => {
    // Instance Tiptap sengaja disimpan di luar state Alpine: bila dibungkus Proxy reaktif,
    // transaksi editor gagal ("mismatched transaction") dan tombol toolbar tidak berfungsi.
    let editor = null;

    return {
        html: config.value || '',
        tick: 0,
        uploading: false,
        error: '',

        async init() {
            const { createRichEditor } = await import('./rich-editor');
            editor = createRichEditor(this.$refs.surface, this.html, () => {
                this.html = editor.isEmpty ? '' : editor.getHTML();
                this.tick++;
            });
            editor.on('selectionUpdate', () => this.tick++);
            editor.on('transaction', () => this.tick++);
        },

        destroy() {
            editor?.destroy();
            editor = null;
        },

        is(name, attrs) {
            this.tick;
            return editor?.isActive(name, attrs) ?? false;
        },

        run(fn) {
            if (editor) fn(editor.chain().focus()).run();
        },

        setLink() {
            const previous = editor.getAttributes('link').href || '';
            const url = window.prompt('Alamat tautan (https://… atau mailto:…). Kosongkan untuk menghapus tautan.', previous);
            if (url === null) return;
            if (url.trim() === '') {
                this.run((c) => c.unsetLink());
                return;
            }
            this.run((c) => c.extendMarkRange('link').setLink({ href: url.trim() }));
        },

        async pickImage(event) {
            const file = event.target.files?.[0];
            event.target.value = '';
            if (! file) return;

            this.error = '';
            // Diperiksa di browser: permintaan di atas batas server ditolak nginx/Caddy tanpa pesan dari aplikasi
            if (file.size > MAX_EDITOR_IMAGE_BYTES) {
                this.error = 'Ukuran gambar maksimal 5 MB.';
                return;
            }

            this.uploading = true;
            const body = new FormData();
            body.append('image', file);
            body.append('_token', this.$el.closest('form').querySelector('input[name=_token]').value);

            try {
                const response = await fetch(config.uploadUrl, {
                    method: 'POST',
                    body,
                    headers: { Accept: 'application/json' },
                });
                if (response.status === 413) {
                    this.error = 'Ukuran gambar terlalu besar untuk server. Maksimal 5 MB.';
                    return;
                }
                const data = await response.json();
                if (! response.ok) {
                    this.error = data.errors?.image?.[0] || data.message || 'Gambar gagal diunggah.';
                } else {
                    this.run((c) => c.setImage({ src: data.url, alt: file.name.replace(/\.[^.]+$/, '') }));
                }
            } catch (e) {
                this.error = 'Gambar gagal diunggah. Periksa koneksi lalu coba lagi.';
            } finally {
                this.uploading = false;
            }
        },
    };
});

const prefersReducedMotion = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;

/**
 * Animasi muncul saat digulir: elemen ber-[data-reveal] memudar naik ketika masuk layar (sekali saja).
 * Kelas reveal-ready di <html> hanya dipasang bila JavaScript jalan dan gerak tidak dikurangi,
 * jadi tanpa itu semua isi langsung terlihat. Jeda bertahap lewat style="--reveal-delay: 120ms".
 * Pasang di pembungkus, bukan di elemen yang punya transisi hover sendiri (aturan transition-nya akan tertimpa).
 */
const revealTargets = document.querySelectorAll('[data-reveal]');

if (revealTargets.length && 'IntersectionObserver' in window && ! prefersReducedMotion()) {
    document.documentElement.classList.add('reveal-ready');

    const revealObserver = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
            if (entry.isIntersecting) {
                entry.target.classList.add('is-revealed');
                revealObserver.unobserve(entry.target);
            }
        });
    }, { rootMargin: '0px 0px -8% 0px', threshold: 0.12 });

    revealTargets.forEach((target) => revealObserver.observe(target));
}

Alpine.start();
