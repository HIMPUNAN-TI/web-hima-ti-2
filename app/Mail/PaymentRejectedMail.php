<?php

namespace App\Mail;

use App\Models\Payment;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class PaymentRejectedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Payment $payment
    ) {
    }

    public function envelope(): Envelope
    {
        $eventName = $this->payment->event->name ?? 'Kegiatan';
        return new Envelope(
            subject: "Pemberitahuan Status Pembayaran: {$eventName} - HIMAPRODI TI",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.payment_rejected',
            with: [
                'payment' => $this->payment,
                'event' => $this->payment->event,
            ],
        );
    }
}
