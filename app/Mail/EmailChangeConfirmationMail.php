<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\URL;

/**
 * Link konfirmasi untuk email baru, dikirim ke alamat baru. Link dibuat saat email diantrekan dan disimpan
 * sebagai string, sehingga isinya selalu cocok dengan alamat tujuan walau email tertunda diganti lagi sebelum
 * worker mengirimnya. Hash alamat di link membuat link lama tidak berlaku setelah email tertunda diganti.
 */
class EmailChangeConfirmationMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public const EXPIRES_IN_MINUTES = 60;

    public function __construct(public string $recipientName, public string $newEmail, public string $confirmUrl)
    {
        $this->afterCommit();
    }

    public static function for(User $user): self
    {
        return new self($user->name, (string) $user->pending_email, self::urlFor((string) $user->pending_email));
    }

    /** Link bertanda tangan relatif yang digabung APP_URL, sehingga host-nya tidak mengikuti header Host permintaan. */
    public static function urlFor(string $email, int $minutes = self::EXPIRES_IN_MINUTES): string
    {
        $path = URL::temporarySignedRoute(
            'settings.email.confirm',
            now()->addMinutes($minutes),
            ['hash' => self::hashFor($email)],
            absolute: false,
        );

        return rtrim((string) config('app.url'), '/').$path;
    }

    public static function hashFor(string $email): string
    {
        return sha1(mb_strtolower($email));
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Konfirmasi email baru akun OJS BRIDA');
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.email-change-confirmation', with: [
            'expiresInMinutes' => self::EXPIRES_IN_MINUTES,
        ]);
    }
}
