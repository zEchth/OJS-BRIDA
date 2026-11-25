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
 * Kolom unggah berkas (komponen Blade <x-file-upload>), terinspirasi blok File Upload dari Arc UI.
 * Zona seret-lepas berperan sebagai tombol (Enter atau Spasi membuka pemilih berkas), berkas terpilih tampil
 * sebagai daftar dengan tombol hapus, dan berkas yang melanggar jenis atau ukuran tetap tampil dengan pesan galat
 * tetapi tidak ikut terkirim. Input berkas asli tetap ada di dalam form, jadi pengiriman form biasa tidak berubah.
 * Pengumuman status lewat wilayah aria-live; setelah berkas dihapus, fokus pindah ke tombol hapus tetangga atau ke zona.
 */
Alpine.data('fileUpload', (config) => ({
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

    /** Bersihkan pilihan bila kolom dipakai ulang untuk data lain (mis. panel samping yang berganti item). */
    reset(key) {
        if (key === this.lastKey) return;
        this.lastKey = key;
        this.items = [];
        this.status = '';
        this.$refs.input.value = '';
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

        const incoming = (this.multiple ? files : files.slice(0, 1)).map((file) => ({
            id: this.nextId++,
            file,
            error: this.problem(file),
        }));

        this.items = this.multiple ? [...this.items, ...incoming] : incoming;
        this.sync();

        const rejected = incoming.filter((item) => item.error);
        const accepted = incoming.length - rejected.length;
        const parts = [];
        if (accepted) parts.push(accepted === 1 ? `Berkas ${incoming.find((item) => ! item.error).file.name} ditambahkan.` : `${accepted} berkas ditambahkan.`);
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
        const [removed] = this.items.splice(index, 1);
        this.sync();
        this.status = this.submitMode ? `Pilihan berkas ${removed.file.name} dibatalkan.` : `Berkas ${removed.file.name} dihapus.`;

        this.$nextTick(() => {
            const buttons = this.$root.querySelectorAll('[data-file-remove]');
            (buttons[Math.min(index, buttons.length - 1)] ?? this.$refs.zone).focus();
        });
    },
}));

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
