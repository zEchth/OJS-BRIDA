{{-- components/confirm-dialog.blade.php
     Dialog konfirmasi tunggal untuk seluruh halaman (menggantikan window.confirm). Dipasang sekali di layout app.
     Dipicu oleh atribut data-confirm pada <form> atau tombol submit; logikanya ada di resources/js/app.js.
     Aksesibel: role="alertdialog", fokus awal di Batal, Tab terkurung, Esc dan klik latar menutup. --}}
<div x-data="confirmDialog()" x-init="window.__confirmDialogReady = true"
     x-on:confirm-request.window="show($event.detail)"
     x-on:keydown.escape.window="close()"
     x-show="isOpen" x-cloak
     class="fixed inset-0 z-[80] flex items-end justify-center p-4 sm:items-center"
     role="alertdialog" aria-modal="true" aria-labelledby="confirm-title" aria-describedby="confirm-message">

    <div class="absolute inset-0 bg-ink/50 backdrop-blur-sm" x-show="isOpen" x-transition.opacity.duration.150ms @click="close()" aria-hidden="true"></div>

    <div x-ref="panel" x-show="isOpen" @keydown.tab="trap($event)"
         x-transition:enter="transition duration-200 ease-out motion-reduce:transition-none"
         x-transition:enter-start="translate-y-2 scale-95 opacity-0"
         x-transition:enter-end="translate-y-0 scale-100 opacity-100"
         x-transition:leave="transition duration-100 ease-in motion-reduce:transition-none"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="relative w-full max-w-md rounded-xl border border-line-strong bg-white p-6 shadow-pop">
        <div class="flex items-start gap-4">
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full"
                  :class="tone === 'danger' ? 'bg-bad-soft text-bad' : 'bg-gold-soft text-gold-dark'" aria-hidden="true">
                <x-icon name="alert-triangle" class="h-5 w-5" />
            </span>
            <div class="min-w-0">
                <h2 id="confirm-title" class="text-base font-bold tracking-tight text-ink" x-text="title"></h2>
                <p id="confirm-message" class="mt-1.5 text-sm leading-relaxed text-ink-soft" x-text="message"></p>
            </div>
        </div>

        <div class="mt-6 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
            <x-button type="button" variant="outline" x-ref="cancel" @click="close()">Batal</x-button>
            <x-button type="button" variant="danger" x-show="tone === 'danger'" @click="accept()" :spin="false"><span x-text="okLabel"></span></x-button>
            <x-button type="button" variant="gold" x-show="tone !== 'danger'" @click="accept()" :spin="false"><span x-text="okLabel"></span></x-button>
        </div>
    </div>
</div>
