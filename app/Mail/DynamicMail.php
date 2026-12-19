<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class DynamicMail extends Mailable
{
    use Queueable, SerializesModels;

    public string $mailSubject;

    public string $mailHtml;

    public ?string $fromEmail;

    public ?string $fromDisplayName;

    public ?string $replyToEmail;

    public ?string $replyToDisplayName;

    /**
     * @var list<string>
     */
    public array $mailAttachments;

    /**
     * @param  list<string>  $attachments
     */
    public function __construct(
        string $subject,
        string $html,
        ?string $fromEmail = null,
        ?string $fromDisplayName = null,
        ?string $replyToEmail = null,
        ?string $replyToDisplayName = null,
        array $attachments = []
    ) {
        $this->mailSubject = $subject;
        $this->mailHtml = $html;
        $this->fromEmail = $fromEmail;
        $this->fromDisplayName = $fromDisplayName;
        $this->replyToEmail = $replyToEmail;
        $this->replyToDisplayName = $replyToDisplayName;
        $this->mailAttachments = $attachments;
    }

    public function envelope(): Envelope
    {
        $from = isset($this->fromEmail) && $this->fromEmail !== ''
            ? new Address($this->fromEmail, $this->fromDisplayName ?? '')
            : null;

        $replyTo = isset($this->replyToEmail) && $this->replyToEmail !== ''
            ? [new Address($this->replyToEmail, $this->replyToDisplayName ?? '')]
            : [];

        return new Envelope(
            from: $from,
            replyTo: $replyTo,
            subject: $this->mailSubject,
        );
    }

    public function content(): Content
    {
        return new Content(
            htmlString: $this->mailHtml,
        );
    }

    /**
     * @return list<Attachment>
     */
    public function attachments(): array
    {
        $items = [];

        foreach ($this->mailAttachments as $path) {
            if (is_string($path) && $path !== '' && is_file($path)) {
                $items[] = Attachment::fromPath($path);
            }
        }

        return $items;
    }
}
