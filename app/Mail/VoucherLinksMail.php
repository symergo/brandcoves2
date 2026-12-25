<?php

declare(strict_types=1);

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * A giver's two voucher links, sent to their own address on request, so they
 * can find the voucher again on another device. docs/features/vouchers.md.
 */
class VoucherLinksMail extends Mailable
{
    use Queueable;
    use SerializesModels;

    public function __construct(
        public readonly string $toName,
        public readonly string $giverUrl,
        public readonly string $receiverUrl,
        public readonly string $language,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: (string) __('site.vouchers.mail.subject', ['name' => $this->toName], $this->language));
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.voucher-links', with: [
            'language' => $this->language,
            'toName' => $this->toName,
            'giverUrl' => $this->giverUrl,
            'receiverUrl' => $this->receiverUrl,
        ]);
    }
}
