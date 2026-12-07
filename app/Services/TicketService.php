<?php

namespace App\Services;

use App\Models\Payment;
use Barryvdh\DomPDF\Facade\Pdf;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use Symfony\Component\HttpFoundation\Response;

class TicketService
{
    /**
     * Ensure registered participant has a unique ticket code.
     */
    public static function ensureTicketCode(Payment $payment): string
    {
        if (empty($payment->ticket_code)) {
            $payment->update([
                'ticket_code' => Payment::generateTicketCode(),
            ]);
        }

        return $payment->ticket_code;
    }

    /**
     * Generate SVG QR Code as base64 data URI.
     */
    public static function generateQrDataUri(string $ticketCode): string
    {
        return (new QRCode())->render($ticketCode);
    }

    /**
     * Download ticket PDF for participant.
     */
    public static function downloadTicketPdf(Payment $payment): Response
    {
        $payment->loadMissing(['event', 'member']);
        $ticketCode = self::ensureTicketCode($payment);
        $qrDataUri = self::generateQrDataUri($ticketCode);

        $pdf = Pdf::loadView('pdf.ticket', [
            'payment' => $payment,
            'event' => $payment->event,
            'ticketCode' => $ticketCode,
            'qrDataUri' => $qrDataUri,
        ]);

        $pdf->setPaper('a4', 'portrait');
        $pdf->setOption([
            'isHtml5ParserEnabled' => true,
            'isRemoteEnabled' => true,
            'defaultFont' => 'Helvetica',
        ]);

        $content = $pdf->output();
        CloudflareR2Service::uploadPrivateBinary($content, 'tickets', $ticketCode . '.pdf');

        $filename = 'Tiket_' . $ticketCode . '.pdf';
        return response($content, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ]);
    }
}
