<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class NotifikasiMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $subjek,
        public array $baris,
        public ?array $aksi = null,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: '[ThesisCheck] ' . $this->subjek);
    }

    public function content(): Content
    {
        return new Content(view: 'emails.notifikasi');
    }
}
