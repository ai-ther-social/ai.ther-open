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

class RefundRequestUpdatedMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public RefundRequest $refundRequest) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: __('billing.refunds.mail.updated_subject', [
                'protocol' => $this->refundRequest->protocol,
                'status' => $this->refundRequest->status->label(),
            ], $this->locale),
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.refund-request-updated',
            with: [
                'title' => __('billing.refunds.mail.updated_title', [
                    'status' => $this->refundRequest->status->label(),
                ], $this->locale),
                'previewText' => __('billing.refunds.mail.updated_preview', [
                    'protocol' => $this->refundRequest->protocol,
                    'status' => $this->refundRequest->status->label(),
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
