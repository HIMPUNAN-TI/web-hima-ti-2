<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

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
     * Check if a public CDN URL (r2.dev or custom domain) is configured for R2.
     */
    public static function hasPublicUrl(): bool
    {
        return !empty(config('filesystems.disks.r2.url'));
    }

    /**
     * Upload a public asset (e.g. event poster, certificate, bank QRIS) to R2 or local fallback.
     */
    public static function uploadPublicAsset(
        UploadedFile $file,
        string $r2Folder,
        string $localPublicDir,
        string $prefix,
        ?string $oldFilename = null
    ): string {
        $extension = $file->getClientOriginalExtension() ?: 'png';
        $safeBase = Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME));
        $filename = time() . '_' . $prefix . '_' . ($safeBase ?: 'file') . '.' . $extension;

        if (self::isConfigured()) {
            try {
                if ($oldFilename) {
                    self::deletePublicAsset($oldFilename, $r2Folder, $localPublicDir);
                }

                $path = Storage::disk('r2')->putFileAs(
                    'public/' . trim($r2Folder, '/'),
                    $file,
                    $filename,
                    'public'
                );

                Log::info("Aset publik tersimpan di Cloudflare R2: {$path}");
                return $filename;
            } catch (\Throwable $e) {
                Log::error("Gagal mengunggah aset publik ke Cloudflare R2: " . $e->getMessage() . ". Beralih ke lokal.");
            }
        }

        // Local fallback
        $destinationPath = public_path($localPublicDir);
        if (!File::exists($destinationPath)) {
            File::makeDirectory($destinationPath, 0755, true);
        }

        if ($oldFilename && File::exists($destinationPath . DIRECTORY_SEPARATOR . $oldFilename)) {
            try {
                File::delete($destinationPath . DIRECTORY_SEPARATOR . $oldFilename);
            } catch (\Throwable $e) {
                Log::warning("Gagal menghapus aset lokal lama: " . $e->getMessage());
            }
        }

        $file->move($destinationPath, $filename);
        return $filename;
    }

    /**
     * Resolve URL for a public asset (CDN R2 URL or local asset fallback).
     */
    public static function getPublicAssetUrl(?string $filename, string $r2Folder, string $localPublicDir): ?string
    {
        if (empty($filename)) {
            return null;
        }

        if (Str::startsWith($filename, ['http://', 'https://'])) {
            return $filename;
        }

        // Jika file legacy masih berada di folder public lokal, gunakan lokal agar tidak broken
        if (File::exists(public_path(trim($localPublicDir, '/') . '/' . $filename))) {
            return asset(trim($localPublicDir, '/') . '/' . $filename);
        }

        if (self::isConfigured() && self::hasPublicUrl()) {
            $cdnBase = rtrim((string) config('filesystems.disks.r2.url'), '/');
            return $cdnBase . '/public/' . trim($r2Folder, '/') . '/' . $filename;
        }

        return asset(trim($localPublicDir, '/') . '/' . $filename);
    }

    /**
     * Resolve URL for static landing assets (e.g. 'dash5.png', 'logo/hima.png').
     */
    public static function landingAsset(string $relativePath): string
    {
        $relativePath = ltrim($relativePath, '/');
        if (File::exists(public_path('image/landing/' . $relativePath))) {
            return asset('image/landing/' . $relativePath);
        }

        if (self::isConfigured() && self::hasPublicUrl()) {
            $cdnBase = rtrim((string) config('filesystems.disks.r2.url'), '/');
            return $cdnBase . '/public/landing/' . $relativePath;
        }

        return asset('image/landing/' . $relativePath);
    }

    /**
     * Delete a public asset from R2 and/or local disk.
     */
    public static function deletePublicAsset(?string $filename, string $r2Folder, string $localPublicDir): void
    {
        if (empty($filename)) {
            return;
        }

        if (self::isConfigured()) {
            try {
                $r2Path = 'public/' . trim($r2Folder, '/') . '/' . $filename;
                if (Storage::disk('r2')->exists($r2Path)) {
                    Storage::disk('r2')->delete($r2Path);
                }
            } catch (\Throwable $e) {
                Log::warning("Gagal menghapus aset R2 ({$filename}): " . $e->getMessage());
            }
        }

        $localPath = public_path(trim($localPublicDir, '/') . DIRECTORY_SEPARATOR . $filename);
        if (File::exists($localPath)) {
            try {
                File::delete($localPath);
            } catch (\Throwable $e) {
                Log::warning("Gagal menghapus aset lokal ({$filename}): " . $e->getMessage());
            }
        }
    }

    /**
     * Store private binary content (e.g. Receipt PDF, Ticket PDF) in Cloudflare R2 or local private storage.
     */
    public static function uploadPrivateBinary(string $content, string $r2Folder, string $filename): void
    {
        $r2Path = trim($r2Folder, '/') . '/' . $filename;

        if (self::isConfigured()) {
            try {
                Storage::disk('r2')->put($r2Path, $content, 'private');
                Log::info("Berkas privat tersimpan di Cloudflare R2: {$r2Path}");
                return;
            } catch (\Throwable $e) {
                Log::error("Gagal menyimpan berkas privat ke Cloudflare R2: " . $e->getMessage());
            }
        }

        $localDir = storage_path('app/private/' . trim($r2Folder, '/'));
        if (!File::exists($localDir)) {
            File::makeDirectory($localDir, 0755, true);
        }
        File::put($localDir . DIRECTORY_SEPARATOR . $filename, $content);
    }

    /**
     * Upload proof of payment file privately to Cloudflare R2 (or local fallback).
     */
    public static function uploadProofOfPayment(UploadedFile $file, string $registrationCode, ?string $oldFilename = null): string
    {
        $extension = $file->getClientOriginalExtension() ?: 'png';
        $randomToken = strtolower(Str::random(10));
        $filename = 'proof_' . str_replace(['-', ' '], '_', strtolower($registrationCode)) . '_' . time() . '_' . $randomToken . '.' . $extension;

        if (self::isConfigured()) {
            try {
                if ($oldFilename && Storage::disk('r2')->exists('proof_of_payments/' . $oldFilename)) {
                    Storage::disk('r2')->delete('proof_of_payments/' . $oldFilename);
                }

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
     */
    public static function viewProof(string $filename)
    {
        $r2Path = 'proof_of_payments/' . $filename;

        if (self::isConfigured()) {
            try {
                if (Storage::disk('r2')->exists($r2Path)) {
                    try {
                        return Storage::disk('r2')->temporaryUrl($r2Path, now()->addMinutes(15));
                    } catch (\Throwable $e) {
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

        $storagePath = storage_path('app' . DIRECTORY_SEPARATOR . 'proof_of_payments' . DIRECTORY_SEPARATOR . $filename);
        if (File::exists($storagePath)) {
            return response()->file($storagePath);
        }

        abort(404, 'File bukti pembayaran tidak ditemukan.');
    }
}
