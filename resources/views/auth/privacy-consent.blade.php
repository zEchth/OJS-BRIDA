{{-- auth/privacy-consent.blade.php
     Persetujuan Kebijakan Privasi untuk pengguna yang sudah login (akun lama, atau kebijakan diperbarui dengan
     permintaan persetujuan ulang). Menolak berarti keluar; akun tidak dapat dipakai tanpa persetujuan. --}}
<x-layouts.auth title="Kebijakan Privasi">
    <x-auth-card class="max-w-2xl" title="Kebijakan Privasi"
                 :subtitle="$reaccepting
                     ? 'Kebijakan Privasi telah diperbarui. Baca dan setujui versi terbaru untuk melanjutkan.'
                     : 'Sebelum melanjutkan, baca dan setujui cara kami memproses data pribadi Anda.'">
        <p class="text-center text-xs text-muted">Berlaku sejak {{ \App\Support\Wita::date($policy->effective_at, 'j F Y') }}</p>

        <div class="rich-content mt-4 max-h-96 overflow-y-auto rounded-lg border border-line-strong bg-cream/40 p-5 text-sm" tabindex="0" aria-label="Isi Kebijakan Privasi">
            {!! $html !!}
        </div>

        <form method="POST" action="{{ route('privacy.consent.store') }}" class="mt-5 space-y-4">
            @csrf
            <x-checkbox name="privacy" value="1" label="Saya telah membaca dan menyetujui Kebijakan Privasi ini." />
            @error('privacy')
                <p class="text-xs font-medium text-bad">{{ $message }}</p>
            @enderror
            <x-button type="submit" size="lg" class="w-full">Setuju dan lanjutkan</x-button>
        </form>

        <form method="POST" action="{{ route('logout') }}" class="mt-3 text-center">
            @csrf
            <button type="submit" class="text-sm font-semibold text-ink-soft hover:text-ink">Tidak setuju, keluar</button>
        </form>
    </x-auth-card>
</x-layouts.auth>
