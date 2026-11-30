{{-- auth/privacy-consent.blade.php
     Persetujuan Kebijakan Privasi untuk pengguna yang sudah login (akun lama, atau kebijakan diperbarui dengan
     permintaan persetujuan ulang). Menolak berarti keluar; akun tidak dapat dipakai tanpa persetujuan.
     Kartu setinggi layar (fit): hanya kotak isi kebijakan yang digulir, halamannya tidak. --}}
<x-layouts.auth title="Kebijakan Privasi" fit>
    <x-auth-card width="2xl" fit title="Kebijakan Privasi"
                 :subtitle="$reaccepting
                     ? 'Kebijakan Privasi telah diperbarui. Baca dan setujui versi terbaru untuk melanjutkan.'
                     : 'Sebelum melanjutkan, baca dan setujui cara kami memproses data pribadi Anda.'">
        <p class="text-center text-xs text-muted">Berlaku sejak {{ \App\Support\Wita::date($policy->effective_at, 'j F Y') }}</p>

        <div class="rich-content mt-3 min-h-0 overflow-y-auto rounded-lg border border-line-strong bg-cream/40 p-5 text-sm" tabindex="0" aria-label="Isi Kebijakan Privasi">
            {!! $html !!}
        </div>

        <form method="POST" action="{{ route('privacy.consent.store') }}" class="mt-4 space-y-3">
            @csrf
            <x-checkbox name="privacy" value="1" label="Saya telah membaca dan menyetujui Kebijakan Privasi ini." />
            @error('privacy')
                <p class="text-xs font-medium text-bad">{{ $message }}</p>
            @enderror
            <div class="flex flex-col-reverse items-center gap-3 sm:flex-row sm:justify-between">
                <button type="submit" form="privacy-logout" class="text-sm font-semibold text-ink-soft hover:text-ink">Tidak setuju, keluar</button>
                <x-button type="submit" variant="maroon" size="lg" class="w-full sm:w-auto">Setuju dan lanjutkan</x-button>
            </div>
        </form>

        <form id="privacy-logout" method="POST" action="{{ route('logout') }}" class="hidden">
            @csrf
        </form>
    </x-auth-card>
</x-layouts.auth>
