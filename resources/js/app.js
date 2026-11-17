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

Alpine.start();
