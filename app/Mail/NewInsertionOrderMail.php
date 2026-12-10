<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class NewInsertionOrderMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public array $payload,
        public ?string $attachmentPath = null,
        public ?string $attachmentData = null,
        public ?string $attachmentName = null,
        public ?string $attachmentMime = null,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->payload['subjectLine'],
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.new-insertion-order',
            with: $this->payload,
        );
    }

    public function attachments(): array
    {
        if ($this->attachmentPath and is_file($this->attachmentPath)) {
            $att = Attachment::fromPath($this->attachmentPath);
            if ($this->attachmentName) {
                $att = $att->as($this->attachmentName);
            }
            if ($this->attachmentMime) {
                $att = $att->withMime($this->attachmentMime);
            }

            return [$att];
        }

        if ($this->attachmentData !== null and $this->attachmentName) {
            return [
                Attachment::fromData(
                    fn () => $this->attachmentData,
                    $this->attachmentName
                )->withMime($this->attachmentMime ?: 'application/pdf'),
            ];
        }

        return [];
    }
}
