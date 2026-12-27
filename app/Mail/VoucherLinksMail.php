<?php

declare(strict_types=1);

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Headers;
use Illuminate\Queue\SerializesModels;

/**
 * A giver's two voucher links, sent to their own address on request, so they
 * can find the voucher again on another device. Since 2026-12-26 it is also
 * the first mail of the updates they asked for, with the one-click way out.
 * docs/features/vouchers.md.
 */
class VoucherLinksMail extends Mailable
{
    use Queueable;
    use SerializesModels;

    /** @param array<string, string> $ticket what VoucherNotifier::ticket() draws */
    public function __construct(
        public readonly string $toName,
        public readonly string $giverUrl,
        public readonly string $receiverUrl,
        public readonly string $language,
        public readonly ?string $stopUrl = null,
        public readonly ?string $claimUrl = null,
        public readonly array $ticket = [],
    ) {}

    public function headers(): Headers
    {
        if ($this->stopUrl === null) {
            return new Headers;
        }

        return new Headers(text: [
            'List-Unsubscribe' => "<{$this->stopUrl}>",
            'List-Unsubscribe-Post' => 'List-Unsubscribe=One-Click',
        ]);
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: (string) __('site.vouchers.mail.subject', ['name' => $this->toName], $this->language));
    }

    public function content(): Content
    {
        return new Content(view: 'mail.voucher-links', text: 'mail.voucher-links-text', with: [
            'language' => $this->language,
            'toName' => $this->toName,
            'giverUrl' => $this->giverUrl,
            'receiverUrl' => $this->receiverUrl,
            'stopUrl' => $this->stopUrl,
            'claimUrl' => $this->claimUrl,
            'ticket' => $this->ticket,
        ]);
    }
}
