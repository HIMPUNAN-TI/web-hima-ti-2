<?php

namespace App\Services;

use App\Models\Payment;
use Barryvdh\DomPDF\Facade\Pdf;
use Symfony\Component\HttpFoundation\Response;

class ReceiptService
{
    /**
     * Generate raw binary PDF for payment receipt.
     */
    public static function generatePdf(Payment $payment): string
    {
        $pdf = self::buildPdf($payment);
        return $pdf->output();
    }

    /**
     * Download receipt PDF as HTTP response.
     */
    public static function downloadPdf(Payment $payment): Response
    {
        $pdf = self::buildPdf($payment);
        $filename = 'Kuitansi_' . ($payment->receipt_number ?: $payment->registration_code) . '.pdf';
        return $pdf->download($filename);
    }

    /**
     * Stream receipt PDF in browser.
     */
    public static function streamPdf(Payment $payment): Response
    {
        $pdf = self::buildPdf($payment);
        $filename = 'Kuitansi_' . ($payment->receipt_number ?: $payment->registration_code) . '.pdf';
        return $pdf->stream($filename);
    }

    /**
     * Build configured Dompdf instance.
     */
    protected static function buildPdf(Payment $payment)
    {
        $payment->loadMissing(['event', 'member', 'verifier']);

        $pdf = Pdf::loadView('pdf.receipt', [
            'payment' => $payment,
            'event' => $payment->event,
        ]);

        $pdf->setPaper('a4', 'portrait');
        $pdf->setOption([
            'isHtml5ParserEnabled' => true,
            'isRemoteEnabled' => true,
            'defaultFont' => 'Helvetica',
        ]);

        return $pdf;
    }
}
