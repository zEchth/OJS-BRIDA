<?php

namespace App\Mail;

use App\Models\UserNotification;
use App\Support\NotificationLink;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Email untuk sebuah notifikasi in-app. Isinya sama dengan notifikasinya (judul, pesan, tautan bila
 * penerima masih berhak membukanya), sehingga email tidak pernah memuat lebih banyak daripada notifikasi.
 * Diantrekan setelah transaksi yang membuat notifikasinya berhasil.
 */
class NotificationMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public UserNotification $notification)
    {
        $this->afterCommit();
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->notification->title);
    }

    public function content(): Content
    {
        $user = $this->notification->user;

        return new Content(
            markdown: 'mail.notification',
            with: [
                'recipient' => $user->name,
                'title'     => $this->notification->title,
                'body'      => $this->notification->message,
                'url'       => NotificationLink::for($this->notification, $user),
            ],
        );
    }
}
