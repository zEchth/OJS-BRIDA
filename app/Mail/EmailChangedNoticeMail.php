<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Pemberitahuan ke alamat lama setelah email akun berhasil diganti, agar pemilik tahu bila bukan dirinya yang mengganti. */
class EmailChangedNoticeMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public string $recipientName, public string $newEmail)
    {
        $this->afterCommit();
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Email akun OJS BRIDA Anda telah diganti');
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.email-changed-notice');
    }
}
