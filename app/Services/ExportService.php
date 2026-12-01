<?php

namespace App\Services;

use Symfony\Component\HttpFoundation\StreamedResponse;
use Illuminate\Http\Response;

class ExportService
{
    /**
     * Stream a UTF-8 BOM CSV file download.
     */
    public static function toCsv(string $filename, array $headers, iterable $rows): StreamedResponse
    {
        $safeFilename = preg_replace('/[^A-Za-z0-9_\-\.]/', '_', $filename);
        if (!str_ends_with(strtolower($safeFilename), '.csv')) {
            $safeFilename .= '.csv';
        }

        return response()->streamDownload(function () use ($headers, $rows) {
            $handle = fopen('php://output', 'w');
            // UTF-8 BOM agar Microsoft Excel langsung membaca karakter UTF-8 dengan benar
            fprintf($handle, chr(0xEF) . chr(0xBB) . chr(0xBF));
            fputcsv($handle, $headers);

            foreach ($rows as $row) {
                fputcsv($handle, $row);
            }

            fclose($handle);
        }, $safeFilename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Cache-Control' => 'no-store, no-cache',
        ]);
    }

    /**
     * Download an Excel-compatible (.xls) spreadsheet.
     */
    public static function toExcel(string $filename, string $sheetTitle, array $headers, iterable $rows): Response
    {
        $safeFilename = preg_replace('/[^A-Za-z0-9_\-\.]/', '_', $filename);
        if (!str_ends_with(strtolower($safeFilename), '.xls')) {
            $safeFilename .= '.xls';
        }

        $html = '<!DOCTYPE html><html><head><meta charset="UTF-8"><style>';
        $html .= 'table { border-collapse: collapse; font-family: Arial, sans-serif; font-size: 12px; }';
        $html .= 'th { background-color: #1e3a8a; color: #ffffff; font-weight: bold; border: 1px solid #cbd5e1; padding: 8px 10px; text-align: left; }';
        $html .= 'td { border: 1px solid #cbd5e1; padding: 6px 10px; vertical-align: middle; }';
        $html .= 'tr:nth-child(even) td { background-color: #f8fafc; }';
        $html .= '</style></head><body>';
        $html .= '<h3>' . e($sheetTitle) . '</h3>';
        $html .= '<table><thead><tr>';

        foreach ($headers as $header) {
            $html .= '<th>' . e($header) . '</th>';
        }
        $html .= '</tr></thead><tbody>';

        foreach ($rows as $row) {
            $html .= '<tr>';
            foreach ($row as $cell) {
                $html .= '<td>' . e((string) ($cell ?? '-')) . '</td>';
            }
            $html .= '</tr>';
        }

        $html .= '</tbody></table></body></html>';

        return response($html, 200, [
            'Content-Type' => 'application/vnd.ms-excel; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $safeFilename . '"',
            'Cache-Control' => 'no-store, no-cache',
        ]);
    }
}
