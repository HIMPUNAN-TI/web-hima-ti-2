<?php

namespace App\Mail;

use App\Models\Payment;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class PaymentApprovedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Payment $payment,
        public ?string $pdfContent = null
    ) {
    }

    public function envelope(): Envelope
    {
        $eventName = $this->payment->event->name ?? 'Kegiatan';
        return new Envelope(
            subject: "Pembayaran Terverifikasi & Kuitansi Resmi: {$eventName} - HIMAPRODI TI",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.payment_approved',
            with: [
                'payment' => $this->payment,
                'event' => $this->payment->event,
            ],
        );
    }

    public function attachments(): array
    {
        $attachments = [];

        if (!empty($this->pdfContent)) {
            $filename = 'Kuitansi_' . ($this->payment->receipt_number ?: $this->payment->registration_code) . '.pdf';
            $attachments[] = Attachment::fromData(fn () => $this->pdfContent, $filename)
                ->withMime('application/pdf');
        }

        return $attachments;
    }
}
