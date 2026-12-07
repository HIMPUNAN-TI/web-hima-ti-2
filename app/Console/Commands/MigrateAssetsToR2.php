<?php

namespace App\Console\Commands;

use App\Services\CloudflareR2Service;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

class MigrateAssetsToR2 extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'r2:migrate-assets {--keep-local : Simpan file lokal setelah berhasil diunggah ke R2}';

    /**
     * The console command description.
     */
    protected $description = 'Memindahkan seluruh aset lama (poster, sertifikat, QRIS, bukti bayar, kuitansi, tiket) dari disk lokal ke Cloudflare R2';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        if (!CloudflareR2Service::isConfigured()) {
            $this->error('Cloudflare R2 belum dikonfigurasi di .env!');
            return self::FAILURE;
        }

        $keepLocal = (bool) $this->option('keep-local');
        $disk = Storage::disk('r2');

        $mappings = [
            // Public assets (disajikan via CDN R2)
            [
                'label' => 'Poster Event',
                'local_dir' => public_path('image/events/posters'),
                'r2_prefix' => 'public/events/posters',
                'visibility' => 'public',
            ],
            [
                'label' => 'Sertifikat Event',
                'local_dir' => public_path('image/events/certificates'),
                'r2_prefix' => 'public/events/certificates',
                'visibility' => 'public',
            ],
            [
                'label' => 'QRIS Rekening Bank',
                'local_dir' => public_path('images/bank_qr'),
                'r2_prefix' => 'public/bank_qr',
                'visibility' => 'public',
            ],
            [
                'label' => 'Aset Publik Landing (Banner, Galeri, Logo)',
                'local_dir' => public_path('image/landing'),
                'r2_prefix' => 'public/landing',
                'visibility' => 'public',
                'recursive' => true,
            ],
            // Private files (diakses via presigned temporary URL)
            [
                'label' => 'Bukti Pembayaran',
                'local_dir' => public_path('image/proof_of_payments'),
                'r2_prefix' => 'proof_of_payments',
                'visibility' => 'private',
            ],
            [
                'label' => 'Kuitansi PDF Privat',
                'local_dir' => storage_path('app/private/receipts'),
                'r2_prefix' => 'receipts',
                'visibility' => 'private',
            ],
            [
                'label' => 'Tiket PDF Privat',
                'local_dir' => storage_path('app/private/tickets'),
                'r2_prefix' => 'tickets',
                'visibility' => 'private',
            ],
        ];

        $totalUploaded = 0;
        $totalFailed = 0;

        foreach ($mappings as $map) {
            $dir = $map['local_dir'];
            if (!File::isDirectory($dir)) {
                $this->line("- [{$map['label']}] Folder tidak ada, dilewati.");
                continue;
            }

            $files = !empty($map['recursive']) ? File::allFiles($dir) : File::files($dir);
            if (empty($files)) {
                $this->line("- [{$map['label']}] Kosong, tidak ada file.");
                continue;
            }

            $this->info("Memproses [{$map['label']}] (" . count($files) . " file)...");

            foreach ($files as $file) {
                $filename = $file->getFilename();
                if (str_starts_with($filename, '.') || str_ends_with(strtolower($filename), '.md')) {
                    continue;
                }

                $relative = !empty($map['recursive'])
                    ? str_replace('\\', '/', $file->getRelativePathname())
                    : $filename;
                $r2Path = $map['r2_prefix'] . '/' . ltrim($relative, '/');

                try {
                    $stream = fopen($file->getRealPath(), 'r');
                    $disk->put($r2Path, $stream, $map['visibility']);
                    if (is_resource($stream)) {
                        fclose($stream);
                    }

                    if ($disk->exists($r2Path)) {
                        $totalUploaded++;
                        if (!$keepLocal) {
                            File::delete($file->getRealPath());
                        }
                        $this->line("  ✓ {$filename} -> R2:{$r2Path}");
                    } else {
                        $totalFailed++;
                        $this->warn("  ✗ Gagal verifikasi upload: {$filename}");
                    }
                } catch (\Throwable $e) {
                    $totalFailed++;
                    $this->error("  ✗ Error {$filename}: " . $e->getMessage());
                }
            }
        }

        $this->newLine();
        $this->info("Selesai! Berhasil dipindahkan: {$totalUploaded} file. Gagal: {$totalFailed} file.");

        return $totalFailed > 0 ? self::FAILURE : self::SUCCESS;
    }
}
