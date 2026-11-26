<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Email alert untuk admin: ringkasan satu galat serius. Teks biasa, tanpa stack trace. */
class LaporanGalat extends Mailable
{
    /** @param array<string, mixed> $konteks */
    public function __construct(
        public readonly string $pesan,
        public readonly array $konteks,
        public readonly int $jumlah24Jam,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: '[Kriyuk] Terjadi error: '.mb_strimwidth($this->pesan, 0, 80, '...'));
    }

    public function content(): Content
    {
        return new Content(text: 'emails.alert-galat');
    }
}
