<?php

namespace App\Mail;

use App\Models\MailTemplate;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Collection;

/**
 * Mail aan de klant: bevestiging dat de bestelling geplaatst is.
 */
class OrderPlaced extends Mailable
{
    use Queueable, SerializesModels;

    /** @param array|null $texts Teksten voor het voorbeeld in het beheer; normaal de opgeslagen teksten */
    public function __construct(
        public string $name,
        public Collection $claims,
        protected ?array $texts = null,
    ) {
        $this->texts ??= MailTemplate::texts('order-placed');
    }

    private function variables(): array
    {
        return [
            'naam' => $this->name,
            'bestelling_id' => $this->claims->first()->orderId(),
        ];
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: MailTemplate::replaceVariables($this->texts['subject'], $this->variables()));
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.order-placed',
            text: 'emails.order-placed-text',
            with: [
                'top' => MailTemplate::html($this->texts['body_top'], $this->variables()),
                'bottom' => MailTemplate::html($this->texts['body_bottom'], $this->variables()),
                'topText' => MailTemplate::plain($this->texts['body_top'], $this->variables()),
                'bottomText' => MailTemplate::plain($this->texts['body_bottom'], $this->variables()),
            ],
        );
    }
}
