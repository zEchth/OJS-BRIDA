<x-mail::message>
# Halo, {{ $recipientName }}!

Anda meminta mengganti email akun OJS BRIDA menjadi **{{ $newEmail }}**. Buka tautan di bawah untuk mengonfirmasi. Sampai dikonfirmasi, Anda tetap masuk dan menerima email di alamat lama.

<x-mail::button :url="$confirmUrl">
Konfirmasi email baru
</x-mail::button>

Tautan ini berlaku {{ $expiresInMinutes }} menit. Bila Anda tidak meminta perubahan ini, abaikan email ini; email akun tidak akan berubah.

Salam,<br>
Tim OJS BRIDA
</x-mail::message>
