<?php

namespace App\Providers;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Mail\Markdown;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Teks dari pengguna (nama, judul naskah) yang disisipkan ke email Markdown tampil sebagai teks biasa:
        // karakter \ [ ] < > di-escape sebelum CommonMark, sehingga tidak menjadi tautan atau gambar (temuan audit F08)
        Markdown::withSecuredEncoding();

        // Membuat draft dan mengunggah berkas naskah: per akun (atau IP), untuk membatasi penimbunan berkas (temuan audit F06)
        RateLimiter::for('author-uploads', fn (Request $request) => Limit::perMinute(20)->by($request->user()?->id ?: $request->ip()));

        // Tautan verifikasi: tanda tangan relatif + APP_URL, bukan host dari permintaan pendaftaran
        VerifyEmail::createUrlUsing(function (object $notifiable): string {
            $path = URL::temporarySignedRoute(
                'verification.verify',
                now()->addMinutes((int) config('auth.verification.expire', 60)),
                [
                    'id'   => $notifiable->getKey(),
                    'hash' => sha1($notifiable->getEmailForVerification()),
                ],
                absolute: false,
            );

            return rtrim((string) config('app.url'), '/').$path;
        });

        VerifyEmail::toMailUsing(function (object $notifiable, string $url) {
            $minutes = (int) config('auth.verification.expire', 60);

            return (new MailMessage)
                ->subject('Verifikasi Email Akun OJS BRIDA')
                ->greeting('Halo, '.$notifiable->name.'!')
                ->line('Terima kasih telah mendaftar di OJS BRIDA. Klik tombol di bawah untuk memverifikasi alamat email Anda.')
                ->action('Verifikasi Email', $url)
                ->line("Tautan ini berlaku selama {$minutes} menit dan hanya bisa dipakai saat Anda masuk dengan akun tersebut.")
                ->line('Jika Anda tidak merasa mendaftar, abaikan email ini.')
                ->salutation('Salam, Tim OJS BRIDA');
        });

        ResetPassword::toMailUsing(function (object $notifiable, string $token) {
            // Tautan berisi token rahasia: selalu pakai APP_URL, bukan host dari permintaan "lupa password"
            $url = rtrim((string) config('app.url'), '/').route('password.reset', [
                'token' => $token,
                'email' => $notifiable->getEmailForPasswordReset(),
            ], false);

            $minutes = config('auth.passwords.'.config('auth.defaults.passwords').'.expire');

            return (new MailMessage)
                ->subject('Atur Ulang Password OJS BRIDA')
                ->greeting('Halo, '.$notifiable->name.'!')
                ->line('Kami menerima permintaan untuk mengatur ulang password akun OJS BRIDA Anda.')
                ->action('Atur Ulang Password', $url)
                ->line("Tautan ini berlaku selama {$minutes} menit.")
                ->line('Jika Anda tidak meminta pengaturan ulang password, abaikan email ini. Password Anda tidak akan berubah.')
                ->salutation('Salam, Tim OJS BRIDA');
        });
    }
}
