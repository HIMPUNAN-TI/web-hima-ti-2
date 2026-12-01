<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Models\Event;
use App\Mail\PaymentApprovedMail;
use App\Mail\PaymentRejectedMail;
use App\Services\ExportService;
use App\Services\ReceiptService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;

class PaymentController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        if ($user->isPanitia()) {
            $eventIds = $user->assignedEventIds();
            $payments = Payment::with(['event', 'attendance'])
                ->whereIn('event_id', $eventIds)
                ->latest()
                ->get();
            $events = Event::whereIn('id', $eventIds)->orderBy('name')->get(['id', 'name']);
        } else {
            $payments = Payment::with(['event', 'attendance'])->latest()->get();
            $events = Event::orderBy('name')->get(['id', 'name']);
        }

        $statuses = [
            Payment::STATUS_UNPAID,
            Payment::STATUS_PENDING,
            Payment::STATUS_CHECKING,
            Payment::STATUS_VALID,
            Payment::STATUS_REGISTERED,
            Payment::STATUS_REJECTED,
            Payment::STATUS_EXPIRED,
        ];
        $viewData = [
            'title' => 'Payments & Laporan Peserta',
            'payments' => $payments,
            'events' => $events,
            'statuses' => $statuses,
        ];
        return view('admin.payments.index', $viewData);
    }

    public function show(Payment $payment)
    {
        $user = Auth::user();
        if (!$user->canAccessEvent($payment->event_id)) {
            abort(403, 'Anda tidak memiliki hak akses untuk melihat data pembayaran kegiatan ini.');
        }

        $payment->load(['event']);
        $declineReasons = Payment::getDeclineReasons();
        $viewData = [
            'title' => 'Payment Details',
            'payment' => $payment,
            'declineReasons' => $declineReasons,
        ];
        return view('admin.payments.show', $viewData);
    }

    public function update(Request $request, Payment $payment)
    {
        $user = Auth::user();
        if (!$user->canAccessEvent($payment->event_id, 'can_verify_payment')) {
            abort(403, 'Anda tidak memiliki izin untuk memverifikasi pembayaran pada kegiatan ini.');
        }
        $validated = $request->validate([
            'status' => ['required', 'string', 'in:' . implode(',', [
                Payment::STATUS_PENDING,
                Payment::STATUS_CHECKING,
                Payment::STATUS_VALID,
                Payment::STATUS_REJECTED
            ])],
            'decline_reason' => ['nullable', 'required_if:status,' . Payment::STATUS_REJECTED, 'string'],
            'custom_reason' => ['nullable', 'required_if:decline_reason,Lainnya', 'string'],
            'proof_of_payment' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:4096'],
        ]);

        try {
            DB::beginTransaction();

            $previousStatus = $payment->status;
            $payment->status = $validated['status'];

            if ($validated['status'] === Payment::STATUS_VALID) {
                // Requirement 5, 6 & 7: Pembayaran disetujui -> status valid, generate kuitansi, tiket QR, & tanggal verifikasi
                if (empty($payment->receipt_number)) {
                    $payment->receipt_number = Payment::generateReceiptNumber();
                }
                if (empty($payment->ticket_code)) {
                    $payment->ticket_code = Payment::generateTicketCode();
                }
                $payment->verified_at = now();
                $payment->verified_by = Auth::id();
                $payment->decline_reason = null;
            } elseif ($validated['status'] === Payment::STATUS_REJECTED) {
                // Requirement 5: Pembayaran ditolak -> simpan alasan penolakan
                $payment->decline_reason = $validated['decline_reason'] === 'Lainnya'
                    ? $validated['custom_reason']
                    : $validated['decline_reason'];
            } else {
                $payment->decline_reason = null;
            }

            // Handle proof of payment upload (opsional jika admin mengganti berkas)
            if ($request->hasFile('proof_of_payment')) {
                $destinationPath = public_path('image/proof_of_payments');
                if (!File::exists($destinationPath)) {
                    File::makeDirectory($destinationPath, 0755, true);
                }

                // Remove old file if exists
                if (!empty($payment->proof_of_payment)) {
                    $oldPath = $destinationPath . DIRECTORY_SEPARATOR . $payment->proof_of_payment;
                    if (File::exists($oldPath)) {
                        File::delete($oldPath);
                    }
                }

                $uploadedFile = $request->file('proof_of_payment');
                $filename = 'proof_' . $payment->id . '_' . time() . '.' . $uploadedFile->getClientOriginalExtension();
                $uploadedFile->move($destinationPath, $filename);
                $payment->proof_of_payment = $filename;
            }

            $payment->save();
            DB::commit();

            // Requirement 6: Kirim Konfirmasi & Kuitansi PDF melalui SMTP Mailer
            // "Kegagalan pengiriman email tidak membatalkan pembayaran yang sudah disetujui"
            if ($validated['status'] === Payment::STATUS_VALID && $previousStatus !== Payment::STATUS_VALID) {
                try {
                    $pdfContent = ReceiptService::generatePdf($payment);
                    Mail::to($payment->email)->send(new PaymentApprovedMail($payment, $pdfContent));
                    Log::info("Email konfirmasi & kuitansi terkirim ke: {$payment->email}");
                } catch (\Throwable $e) {
                    Log::warning("Gagal mengirim email konfirmasi kuitansi ke {$payment->email}: " . $e->getMessage());
                }
            } elseif ($validated['status'] === Payment::STATUS_REJECTED && $previousStatus !== Payment::STATUS_REJECTED) {
                try {
                    Mail::to($payment->email)->send(new PaymentRejectedMail($payment));
                    Log::info("Email penolakan pembayaran terkirim ke: {$payment->email}");
                } catch (\Throwable $e) {
                    Log::warning("Gagal mengirim email penolakan ke {$payment->email}: " . $e->getMessage());
                }
            }

            return redirect()->route('payments.index')
                ->with('success', 'Status pembayaran berhasil diperbarui' . ($validated['status'] === Payment::STATUS_VALID ? ' dan kuitansi resmi telah diterbitkan.' : '.'));
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()
                ->with('error', 'Terjadi kesalahan saat memperbarui status pembayaran: ' . $e->getMessage())
                ->withInput();
        }
    }

    public function destroy(Payment $payment)
    {
        try {
            DB::beginTransaction();
            // Delete file if exists
            if (!empty($payment->proof_of_payment)) {
                $path = public_path('image/proof_of_payments/' . $payment->proof_of_payment);
                if (File::exists($path)) {
                    File::delete($path);
                }
            }

            $payment->delete();
            DB::commit();

            return redirect()->route('payments.index')
                ->with('success', 'Pembayaran berhasil dihapus.');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()
                ->with('error', 'Terjadi kesalahan saat menghapus pembayaran.');
        }
    }

    /**
     * Unduh kuitansi resmi PDF oleh Admin (Requirement 6).
     */
    public function downloadReceipt(Payment $payment)
    {
        $user = Auth::user();
        if (!$user->canAccessEvent($payment->event_id)) {
            abort(403, 'Anda tidak memiliki hak akses untuk mengunduh kuitansi kegiatan ini.');
        }

        if ($payment->status !== Payment::STATUS_VALID) {
            return redirect()->back()->with('error', 'Kuitansi hanya dapat diunduh untuk pembayaran yang telah berstatus Valid / Lunas.');
        }

        if (empty($payment->receipt_number)) {
            $payment->update([
                'receipt_number' => Payment::generateReceiptNumber(),
                'verified_at' => $payment->verified_at ?? now(),
            ]);
        }

        return ReceiptService::downloadPdf($payment);
    }

    /**
     * Ekspor data peserta dan pembayaran ke CSV atau Excel (Requirement 8 & 9).
     */
    public function export(Request $request)
    {
        $user = Auth::user();
        $format = strtolower($request->query('format', 'csv'));
        $eventName = $request->query('event');
        $status = $request->query('status');

        $query = Payment::with(['event', 'attendance'])->latest();

        if ($user->isPanitia()) {
            $exportableEventIds = $user->assignedEventIds('can_export_report');
            if (empty($exportableEventIds)) {
                abort(403, 'Anda tidak memiliki izin untuk mengekspor laporan.');
            }
            $query->whereIn('event_id', $exportableEventIds);

            if (!empty($eventName)) {
                $targetEvent = Event::where('name', $eventName)->first();
                if (!$targetEvent || !in_array($targetEvent->id, $exportableEventIds, true)) {
                    abort(403, 'Anda tidak memiliki izin untuk mengekspor laporan kegiatan ini.');
                }
            }
        }

        if (!empty($eventName)) {
            $query->whereHas('event', function ($q) use ($eventName) {
                $q->where('name', $eventName);
            });
        }

        if (!empty($status)) {
            $query->where('status', $status);
        }

        $payments = $query->get();

        $headers = [
            'No',
            'Nomor Registrasi',
            'Nomor Kuitansi',
            'Kode Tiket',
            'Nama Peserta',
            'Email',
            'NIM',
            'No. HP',
            'Institusi',
            'Kegiatan',
            'Nominal (Rp)',
            'Status Pembayaran',
            'Alasan Penolakan',
            'Tanggal Daftar',
            'Tanggal Verifikasi',
            'Status Kehadiran',
        ];

        $rows = $payments->values()->map(function ($p, $index) {
            return [
                $index + 1,
                $p->registration_code ?? '-',
                $p->receipt_number ?? '-',
                $p->ticket_code ?? '-',
                $p->name,
                $p->email,
                $p->nim ?? '-',
                $p->telephone_number,
                $p->institution ?? '-',
                $p->event->name ?? '-',
                (int) ($p->event->price ?? 0),
                ucfirst($p->status),
                $p->decline_reason ?? '-',
                $p->created_at ? $p->created_at->format('Y-m-d H:i') : '-',
                $p->verified_at ? $p->verified_at->format('Y-m-d H:i') : '-',
                $p->attendance ? 'Hadir (' . $p->attendance->checked_in_at->format('H:i') . ')' : 'Belum Hadir',
            ];
        });

        $filename = 'laporan_peserta_pembayaran_' . date('Ymd_His');

        if ($format === 'excel' || $format === 'xls') {
            return ExportService::toExcel(
                $filename,
                'Laporan Peserta & Pembayaran — HIMAPRODI TI ITB STIKOM Bali',
                $headers,
                $rows
            );
        }

        return ExportService::toCsv($filename, $headers, $rows);
    }
}
