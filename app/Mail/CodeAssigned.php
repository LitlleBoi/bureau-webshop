<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Mail aan de klant: er is een (of meer) persoonlijke code voor je aangemaakt.
 */
class CodeAssigned extends Mailable
{
    use Queueable, SerializesModels;

    /** @param string[] $codes */
    public function __construct(
        public string $name,
        public array $codes,
        public int $maxUses,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: (count($this->codes) === 1 ? 'Je persoonlijke code' : 'Je persoonlijke codes') . ' — Het BUREAU');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.code-assigned');
    }
}
