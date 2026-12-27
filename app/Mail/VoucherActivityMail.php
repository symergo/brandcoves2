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
 * One thing that happened to a voucher, to an address that asked for it
 * (App\Services\Vouchers\VoucherNotifier). One line, one button, and the
 * one-click "no more mail about this voucher" in the footer and the headers.
 * Never the promise itself: the mail is a nudge to open the page.
 */
class VoucherActivityMail extends Mailable
{
    use Queueable;
    use SerializesModels;

    /**
     * @param  array<string, string>  $params
     * @param  array<string, string>  $ticket  what VoucherNotifier::ticket() draws
     */
    public function __construct(
        public readonly string $subjectLine,
        public readonly string $event,
        public readonly array $params,
        public readonly string $pageUrl,
        public readonly string $stopUrl,
        public readonly string $language,
        public readonly ?string $claimUrl = null,
        public readonly bool $claimReceiver = false,
        public readonly array $ticket = [],
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->subjectLine);
    }

    /** RFC 8058 one-click unsubscribe, as the reminder mails do it. */
    public function headers(): Headers
    {
        return new Headers(text: [
            'List-Unsubscribe' => "<{$this->stopUrl}>",
            'List-Unsubscribe-Post' => 'List-Unsubscribe=One-Click',
        ]);
    }

    public function content(): Content
    {
        return new Content(view: 'mail.voucher-activity', text: 'mail.voucher-activity-text', with: [
            'language' => $this->language,
            'heading' => $this->subjectLine,
            'event' => $this->event,
            'params' => $this->params,
            'pageUrl' => $this->pageUrl,
            'stopUrl' => $this->stopUrl,
            'claimUrl' => $this->claimUrl,
            'claimReceiver' => $this->claimReceiver,
            'ticket' => $this->ticket,
        ]);
    }
}
