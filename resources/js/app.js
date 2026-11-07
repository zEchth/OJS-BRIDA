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

Alpine.start();
