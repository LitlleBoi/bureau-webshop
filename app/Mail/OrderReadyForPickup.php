<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Collection;

/**
 * Mail aan de klant: de bestelling ligt klaar om opgehaald te worden.
 */
class OrderReadyForPickup extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $name,
        public Collection $claims,
        public string $location,
        public ?string $hours = null,
        public ?string $note = null,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Je bestelling ligt klaar om op te halen — Het BUREAU');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.order-ready');
    }
}
