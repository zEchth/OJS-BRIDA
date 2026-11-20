{{-- reviewer/partials/attachments-panel.blade.php -- Lampiran review (unggah dan hapus). Dipasang di atas kartu kirim/ubah review. --}}
        <x-panel class="mb-stack" icon="paperclip" title="Lampiran review" :subtitle="$review->status === 'completed' ? 'Menambah atau menghapus lampiran menyimpan versi baru review. Minimal satu lampiran harus tetap ada.' : 'Wajib minimal satu berkas sebelum review dapat dikirim. Maksimal '.$attachmentMax.' berkas.'">
            @include('reviewer.partials.attachments-list')
        </x-panel>
