<?php

namespace App\Mail;

use App\Models\MailTemplate;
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

    /**
     * @param string[] $codes
     * @param array|null $texts Teksten voor het voorbeeld in het beheer; normaal de opgeslagen teksten
     */
    public function __construct(
        public string $name,
        public array $codes,
        public int $maxUses,
        protected ?array $texts = null,
    ) {
        $this->texts ??= MailTemplate::texts('code-assigned');
    }

    private function variables(): array
    {
        $count = count($this->codes);

        return [
            'naam' => $this->name,
            'aantal_codes' => $count === 1 ? '1 persoonlijke code' : "{$count} persoonlijke codes",
            'producten' => $this->maxUses === 1 ? '1 product' : "{$this->maxUses} producten",
        ];
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: MailTemplate::replaceVariables($this->texts['subject'], $this->variables()));
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.code-assigned',
            text: 'emails.code-assigned-text',
            with: [
                'shopUrl' => MailTemplate::shopUrl(),
                'top' => MailTemplate::html($this->texts['body_top'], $this->variables()),
                'bottom' => MailTemplate::html($this->texts['body_bottom'], $this->variables()),
                'topText' => MailTemplate::plain($this->texts['body_top'], $this->variables()),
                'bottomText' => MailTemplate::plain($this->texts['body_bottom'], $this->variables()),
            ],
        );
    }
}
