<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\File;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class CloudflareR2Service
{
    /**
     * Check if Cloudflare R2 is configured in the environment.
     */
    public static function isConfigured(): bool
    {
        $key = config('filesystems.disks.r2.key');
        $secret = config('filesystems.disks.r2.secret');
        $bucket = config('filesystems.disks.r2.bucket');
        $endpoint = config('filesystems.disks.r2.endpoint');

        return !empty($key) && !empty($secret) && !empty($bucket) && !empty($endpoint);
    }

    /**
     * Upload proof of payment file.
     * Stored in Cloudflare R2 if configured, otherwise falls back to local storage.
     *
     * @param UploadedFile $file
     * @param string $registrationCode
     * @param string|null $oldFilename
     * @return string Stored file name or relative path
     */
    public static function uploadProofOfPayment(UploadedFile $file, string $registrationCode, ?string $oldFilename = null): string
    {
        $extension = $file->getClientOriginalExtension() ?: 'png';
        $filename = 'proof_' . str_replace(['-', ' '], '_', strtolower($registrationCode)) . '_' . time() . '.' . $extension;

        if (self::isConfigured()) {
            try {
                // Delete previous file from R2 if exists
                if ($oldFilename && Storage::disk('r2')->exists('proof_of_payments/' . $oldFilename)) {
                    Storage::disk('r2')->delete('proof_of_payments/' . $oldFilename);
                }

                // Store privately in R2
                $path = Storage::disk('r2')->putFileAs(
                    'proof_of_payments',
                    $file,
                    $filename,
                    'private'
                );

                Log::info("Bukti pembayaran tersimpan di Cloudflare R2: {$path}");
                return $filename;
            } catch (\Throwable $e) {
                Log::error("Gagal mengunggah bukti bayar ke Cloudflare R2: " . $e->getMessage() . ". Beralih ke penyimpanan lokal.");
            }
        }

        // Fallback: Local storage (public/image/proof_of_payments)
        $destinationPath = public_path('image/proof_of_payments');
        if (!File::exists($destinationPath)) {
            File::makeDirectory($destinationPath, 0755, true);
        }

        if ($oldFilename && File::exists($destinationPath . DIRECTORY_SEPARATOR . $oldFilename)) {
            try {
                File::delete($destinationPath . DIRECTORY_SEPARATOR . $oldFilename);
            } catch (\Throwable $e) {
                Log::warning("Gagal menghapus bukti pembayaran lama: " . $e->getMessage());
            }
        }

        $file->move($destinationPath, $filename);
        return $filename;
    }

    /**
     * Get temporary URL or response for viewing private proof of payment.
     *
     * @param string $filename
     * @return \Symfony\Component\HttpFoundation\Response|string
     */
    public static function viewProof(string $filename)
    {
        $r2Path = 'proof_of_payments/' . $filename;

        if (self::isConfigured()) {
            try {
                if (Storage::disk('r2')->exists($r2Path)) {
                    // Try generating a temporary presigned URL valid for 15 minutes
                    try {
                        return Storage::disk('r2')->temporaryUrl($r2Path, now()->addMinutes(15));
                    } catch (\Throwable $e) {
                        // If temporaryUrl is not supported by driver configuration, stream directly
                        return Storage::disk('r2')->response($r2Path);
                    }
                }
            } catch (\Throwable $e) {
                Log::warning("Gagal mengakses file di R2: " . $e->getMessage());
            }
        }

        // Local storage fallback
        $localPath = public_path('image/proof_of_payments' . DIRECTORY_SEPARATOR . $filename);
        if (File::exists($localPath)) {
            return response()->file($localPath);
        }

        // Check in storage/app/proof_of_payments
        $storagePath = storage_path('app' . DIRECTORY_SEPARATOR . 'proof_of_payments' . DIRECTORY_SEPARATOR . $filename);
        if (File::exists($storagePath)) {
            return response()->file($storagePath);
        }

        abort(404, 'File bukti pembayaran tidak ditemukan.');
    }
}
