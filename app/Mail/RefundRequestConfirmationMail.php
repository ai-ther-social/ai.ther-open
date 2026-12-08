<?php

declare(strict_types=1);

namespace App\Mail;

use App\Models\RefundRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class RefundRequestConfirmationMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public RefundRequest $refundRequest) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: __('billing.refunds.mail.confirmation_subject', [
                'protocol' => $this->refundRequest->protocol,
            ], $this->locale),
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.refund-request-confirmation',
            with: [
                'title' => __('billing.refunds.mail.confirmation_title', [], $this->locale),
                'previewText' => __('billing.refunds.mail.confirmation_preview', [
                    'protocol' => $this->refundRequest->protocol,
                ], $this->locale),
                'refundRequest' => $this->refundRequest,
                'locale' => $this->locale,
            ],
        );
    }

    /**
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        return [];
    }
}
