<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Support\Collection;

class MoldReminderMail extends Mailable
{
    use Queueable;

    /**
     * @param Collection $molds         Mold yang Warning / Expired
     * @param string     $recipientName Nama penerima (dari reminder_emails.name)
    */
    public function __construct(public Collection $molds, public string $recipientName)
    {
    }

    public function envelope(): Envelope
    {
        $expired = $this->molds->where('status', 'expired')->count();

        $subject = 'Reminder LotDate Mold: ' . $this->molds->count() . ' mold perlu diganti';
        if ($expired > 0) {
            $subject .= " ({$expired} sudah expired)";
        }

        return new Envelope(subject: $subject);
    }

    public function content(): Content
    {
        return new Content(view: 'emails.mold-reminder');
    }
}