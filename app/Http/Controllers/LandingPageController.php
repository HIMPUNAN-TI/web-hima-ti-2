<?php

namespace App\Http\Controllers;

use App\Models\Contact;
use App\Models\Event;
use App\Models\Payment;
use App\Models\BankAccount;
use App\Services\CloudflareR2Service;
use App\Services\ReceiptService;
use App\Services\TicketService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LandingPageController extends Controller
{
    public function index()
    {
        // Get highlighted event (most recent or featured)
        $highlightedEvent = Event::latest()->first();
        
        // Get other events (excluding highlighted)
        $events = Event::where('id', '!=', $highlightedEvent?->id)
                      ->latest()
                      ->take(8) // For 3x3 grid (9 total - 1 highlighted = 8)
                      ->get();

        return view('landing.home.index', compact('highlightedEvent', 'events'));
    }

    public function about()
    {
        $title = 'Tentang Kami';

        return view('landing.about.index', compact('title'));
    }

    public function events()
    {
        // Get highlighted event (most recent or featured)
        $highlightedEvent = Event::latest()->first();
        
        // Get other events (excluding highlighted)
        $events = Event::where('id', '!=', $highlightedEvent?->id)
                      ->latest()
                      ->take(8) // For 3x3 grid (9 total - 1 highlighted = 8)
                      ->get();

        $title = 'Events';

        return view('landing.events.index', compact('highlightedEvent', 'events', 'title'));
    }

    public function eventDetail($id)
    {
        $event = Event::find($id);

        if ($event === null) {
            return redirect()->route('landing.events.index')->with('error', 'Event not found.');
        }

        $title = $event->name;

        // Cek apakah user yang sedang login sudah pernah mendaftar pada event ini
        $userRegistration = null;
        if (Auth::check() && Auth::user()->member) {
            $userRegistration = Payment::where('event_id', $id)
                ->where('member_id', Auth::user()->member->id)
                ->first();
        }

        return view('landing.events.detail', compact('event', 'title', 'userRegistration'));
    }

    public function eventRegister($id)
    {
        $event = Event::find($id);

        if ($event === null) {
            return redirect()->route('landing.events.index')->with('error', 'Event not found.');
        }

        $user = Auth::user();
        $member = $user?->member;

        // Requirement 2: Data peserta (Nama, No. HP, Institusi) wajib lengkap sebelum mendaftar kegiatan
        if (!$member || empty($user->name) || empty($member->telephone_number) || empty($member->institution)) {
            session(['redirect_after_profile' => route('landing.events.register', $id)]);
            return redirect()->route('landing.profile.edit')
                ->with('warning', 'Data profil Anda belum lengkap. Silakan lengkapi nama, nomor HP, dan asal institusi Anda terlebih dahulu sebelum mendaftar kegiatan.');
        }

        // Requirement 3: Periksa batas tenggat pendaftaran
        if ($event->isDeadlinePassed()) {
            return redirect()->route('landing.events.detail', $id)
                ->with('error', 'Batas waktu pendaftaran untuk kegiatan ini telah berakhir pada ' . \Carbon\Carbon::parse($event->regist_end_date)->format('d F Y') . '.');
        }

        // Requirement 3: Periksa kuota kegiatan
        if ($event->isFull()) {
            return redirect()->route('landing.events.detail', $id)
                ->with('error', 'Mohon maaf, kuota pendaftaran untuk kegiatan ini telah penuh.');
        }

        // Requirement 3: Periksa pendaftaran ganda (mencegah mendaftar lebih dari sekali)
        $existingRegistration = Payment::where('event_id', $id)
            ->where('member_id', $member->id)
            ->first();

        if ($existingRegistration) {
            return redirect()->route('landing.profile.my-events')
                ->with('warning', 'Anda sudah pernah mendaftar kegiatan ini dengan status: ' . ucfirst($existingRegistration->status) . ' (Nomor Registrasi: ' . ($existingRegistration->registration_code ?? '-') . ').');
        }

        $title = $event->name;

        return view('landing.events.register', compact('event', 'title', 'user', 'member'));
    }

    public function submitEventRegistration(Request $request, $id)
    {
        $event = Event::find($id);

        if (!$event) {
            return redirect()->route('landing.events.index')->with('error', 'Event not found.');
        }

        $user = Auth::user();
        $member = $user?->member;

        // Requirement 2: Pengecekan kelengkapan profil peserta
        if (!$member || empty($user->name) || empty($member->telephone_number) || empty($member->institution)) {
            session(['redirect_after_profile' => route('landing.events.register', $id)]);
            return redirect()->route('landing.profile.edit')
                ->with('warning', 'Data profil Anda belum lengkap. Silakan lengkapi nama, nomor HP, dan asal institusi Anda terlebih dahulu sebelum mendaftar kegiatan.');
        }

        // Requirement 3: Periksa batas tenggat pendaftaran di sisi server
        if ($event->isDeadlinePassed()) {
            return redirect()->route('landing.events.detail', $id)
                ->with('error', 'Batas waktu pendaftaran untuk kegiatan ini telah berakhir.');
        }

        // Requirement 3: Periksa kuota kegiatan di sisi server
        if ($event->isFull()) {
            return redirect()->route('landing.events.detail', $id)
                ->with('error', 'Mohon maaf, kuota pendaftaran untuk kegiatan ini telah penuh.');
        }

        // Requirement 3: Periksa pendaftaran ganda di sisi server
        $existingRegistration = Payment::where('event_id', $id)
            ->where('member_id', $member->id)
            ->first();

        if ($existingRegistration) {
            return redirect()->route('landing.profile.my-events')
                ->with('warning', 'Anda sudah terdaftar pada kegiatan ini.');
        }

        $request->validate([
            'event_id' => 'required|exists:events,id',
            'member_id' => 'required|exists:members,id',
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'institution' => 'required|string|max:255',
            'nim' => 'nullable|string|max:50',
            'phone' => 'required|string|max:20',
            'payment_proof' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:2048',
        ]);

        // Sinkronisasi data member jika ada pembaruan di form
        if ($member) {
            $member->update([
                'telephone_number' => $request->phone,
                'institution' => $request->institution,
                'nim' => $request->filled('nim') ? $request->nim : $member->nim,
            ]);
        }

        // Requirement 3: Generate nomor unik pendaftaran
        $registrationCode = Payment::generateRegistrationCode($event->id);

        // Handle payment proof upload jika disertakan (Requirement 4: Cloudflare R2 / local fallback)
        $paymentProofName = null;
        if ($request->hasFile('payment_proof')) {
            $paymentProofName = CloudflareR2Service::uploadProofOfPayment(
                $request->file('payment_proof'),
                $registrationCode
            );
        }

        // Hitung batas waktu pembayaran (payment_due_at)
        $paymentDueAt = null;
        if (!$event->isFree()) {
            $registEnd = \Carbon\Carbon::parse($event->regist_end_date)->endOfDay();
            $twentyFourHoursLater = now()->addHours(24);
            $paymentDueAt = $twentyFourHoursLater->lessThan($registEnd) ? $twentyFourHoursLater : $registEnd;
        }

        // Requirement 3 & 4 & 7: Tentukan status pendaftaran dan tiket (untuk kegiatan gratis langsung terbit tiket)
        $ticketCode = null;
        if ($event->isFree()) {
            $status = Payment::STATUS_REGISTERED;
            $ticketCode = Payment::generateTicketCode();
            $successMsg = "Pendaftaran berhasil! Anda telah resmi terdaftar pada kegiatan gratis ini. Tiket QR Anda sudah tersedia (No. Registrasi: $registrationCode).";
        } else {
            $status = $paymentProofName ? Payment::STATUS_PENDING : Payment::STATUS_UNPAID;
            $successMsg = $paymentProofName 
                ? "Pendaftaran berhasil dengan nomor $registrationCode! Bukti pembayaran telah diterima dan sedang menunggu verifikasi panitia."
                : "Pendaftaran berhasil dengan nomor unik $registrationCode! Silakan lakukan pembayaran sebelum batas waktu berakhir.";
        }

        Payment::create([
            'registration_code' => $registrationCode,
            'ticket_code' => $ticketCode,
            'event_id' => $event->id,
            'member_id' => $member->id,
            'name' => $request->name,
            'email' => $request->email,
            'institution' => $request->institution,
            'nim' => $request->filled('nim') ? $request->nim : null,
            'telephone_number' => $request->phone,
            'status' => $status,
            'proof_of_payment' => $paymentProofName,
            'payment_due_at' => $paymentDueAt,
        ]);

        if (!$event->isFree() && !$paymentProofName) {
            return redirect()->route('landing.payments.pay', $registrationCode)->with('success', $successMsg);
        }

        return redirect()->route('landing.profile.my-events')->with('success', $successMsg);
    }

    public function myEvents()
    {
        $title = 'Event Saya';
        
        $user = Auth::user();
        
        if (!$user->member) {
            return redirect()->route('landing.index')->with('error', 'Data member tidak ditemukan.');
        }
        
        $memberId = $user->member->id;
        $userNim = $user->member->nim;
        
        // Prioritize member_id, fallback to nim if member_id not found
        $registrations = Payment::with('event')
                                ->where('member_id', $memberId)
                                ->orWhere(function($query) use ($userNim) {
                                    $query->where('nim', $userNim)
                                          ->whereNull('member_id');
                                })
                                ->orderBy('created_at', 'desc')
                                ->get();

        // Otomatis tandai kedaluwarsa jika belum mengirim bukti hingga batas pembayaran lewat
        foreach ($registrations as $reg) {
            if ($reg->status === Payment::STATUS_UNPAID && $reg->isPaymentExpired()) {
                $reg->update(['status' => Payment::STATUS_EXPIRED]);
            }
        }
    
        return view('landing.profile.my-events', compact('registrations', 'title'));
    }

    public function contact()
    {
        $title = 'Kontak';

        return view('landing.contact.index', compact('title'));
    }

    public function submitContact(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'subject' => 'required|string|max:255',
            'message' => 'required|string',
        ]);

        Contact::create([
            'name' => $request->name,
            'email' => $request->email,
            'subject' => $request->subject,
            'message' => $request->message,
        ]);

        return redirect()->route('landing.contact.index')->with('success', 'Pesan Anda berhasil dikirim! Kami akan menghubungi Anda segera.');
    }

    /**
     * Halaman instruksi dan formulir pembayaran peserta (Requirement 4).
     */
    public function paymentPage($code)
    {
        $payment = Payment::with('event')->where('registration_code', $code)->firstOrFail();

        $user = Auth::user();
        if ($user->role !== 'admin' && $payment->member_id !== $user->member?->id) {
            abort(403, 'Anda tidak memiliki hak akses untuk pendaftaran ini.');
        }

        // Jika kegiatan gratis, arahkan ke daftar event saya
        if ($payment->event?->isFree()) {
            return redirect()->route('landing.profile.my-events')
                ->with('info', 'Kegiatan ini gratis dan tidak memerlukan pembayaran.');
        }

        // Jika sudah kedaluwarsa dan status masih menunggu pembayaran, update ke kedaluwarsa
        if ($payment->status === Payment::STATUS_UNPAID && $payment->isPaymentExpired()) {
            $payment->update(['status' => Payment::STATUS_EXPIRED]);
        }

        $bankAccounts = BankAccount::active()->get();
        $title = 'Instruksi Pembayaran - ' . ($payment->event->name ?? 'Kegiatan');

        return view('landing.payments.pay', compact('payment', 'bankAccounts', 'title'));
    }

    /**
     * Unggah bukti transfer pembayaran oleh peserta (Requirement 4).
     */
    public function submitPaymentProof(Request $request, $code)
    {
        $payment = Payment::with('event')->where('registration_code', $code)->firstOrFail();

        $user = Auth::user();
        if ($user->role !== 'admin' && $payment->member_id !== $user->member?->id) {
            abort(403, 'Anda tidak memiliki hak akses untuk pendaftaran ini.');
        }

        // Periksa batas waktu pembayaran
        if ($payment->isPaymentExpired()) {
            return redirect()->back()->with('error', 'Batas waktu pembayaran untuk kegiatan ini telah berakhir.');
        }

        if (in_array($payment->status, [Payment::STATUS_VALID, Payment::STATUS_REGISTERED])) {
            return redirect()->back()->with('info', 'Pendaftaran Anda sudah dinyatakan valid dan terdaftar.');
        }

        $request->validate([
            'proof_of_payment' => 'required|file|mimes:jpg,jpeg,png,pdf|max:2048',
        ], [
            'proof_of_payment.required' => 'File bukti pembayaran wajib diunggah.',
            'proof_of_payment.file' => 'File bukti pembayaran tidak valid.',
            'proof_of_payment.mimes' => 'Format bukti pembayaran harus berupa JPG, PNG, atau PDF.',
            'proof_of_payment.max' => 'Ukuran file bukti pembayaran maksimal adalah 2 MB.',
        ]);

        $uploadedFilename = CloudflareR2Service::uploadProofOfPayment(
            $request->file('proof_of_payment'),
            $payment->registration_code,
            $payment->proof_of_payment
        );

        $payment->update([
            'proof_of_payment' => $uploadedFilename,
            'status' => Payment::STATUS_PENDING, // 'menunggu verifikasi'
            'decline_reason' => null,
        ]);

        return redirect()->route('landing.payments.pay', $payment->registration_code)
            ->with('success', 'Bukti pembayaran berhasil diunggah! Status pembayaran Anda kini Menunggu Verifikasi oleh panitia.');
    }

    /**
     * Tampilkan atau unduh bukti pembayaran secara privat dengan otorisasi (Requirement 4 & 10).
     */
    public function viewProofOfPayment($code)
    {
        $payment = Payment::where('registration_code', $code)->firstOrFail();

        $user = Auth::user();
        if (!$user) {
            return redirect()->route('login');
        }

        if (!$user->canAccessEvent($payment->event_id) && $payment->member_id !== $user->member?->id) {
            abort(403, 'Anda tidak memiliki izin untuk melihat berkas bukti pembayaran ini.');
        }

        if (empty($payment->proof_of_payment)) {
            abort(404, 'Bukti pembayaran belum diunggah.');
        }

        $result = CloudflareR2Service::viewProof($payment->proof_of_payment);

        if (is_string($result)) {
            return redirect()->away($result);
        }

        return $result;
    }

    /**
     * Unduh kuitansi resmi PDF oleh Peserta (Requirement 6).
     */
    public function downloadReceipt($code)
    {
        $payment = Payment::with('event')->where('registration_code', $code)->firstOrFail();

        $user = Auth::user();
        if (!$user) {
            return redirect()->route('login');
        }

        if (!$user->canAccessEvent($payment->event_id) && $payment->member_id !== $user->member?->id) {
            abort(403, 'Anda tidak memiliki hak akses untuk mengunduh kuitansi ini.');
        }

        if (!in_array($payment->status, [Payment::STATUS_VALID, Payment::STATUS_REGISTERED])) {
            return redirect()->back()->with('error', 'Kuitansi hanya tersedia untuk pembayaran yang telah berstatus Valid / Lunas.');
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
     * Halaman E-Tiket QR Code Peserta (Requirement 7).
     */
    public function showTicket($code)
    {
        $payment = Payment::with(['event', 'attendance'])->where('registration_code', $code)->firstOrFail();

        $user = Auth::user();
        if (!$user) {
            return redirect()->route('login');
        }

        if (!$user->canAccessEvent($payment->event_id) && $payment->member_id !== $user->member?->id) {
            abort(403, 'Anda tidak memiliki hak akses untuk melihat tiket ini.');
        }

        if (!$payment->isRegistered()) {
            return redirect()->route('landing.profile.my-events')
                ->with('error', 'Tiket QR hanya tersedia bagi peserta yang telah berstatus Terdaftar / Lunas.');
        }

        $ticketCode = TicketService::ensureTicketCode($payment);
        $qrDataUri = TicketService::generateQrDataUri($ticketCode);
        $title = 'E-Tiket - ' . ($payment->event->name ?? 'Kegiatan');

        return view('landing.payments.ticket', compact('payment', 'ticketCode', 'qrDataUri', 'title'));
    }

    /**
     * Unduh E-Tiket QR Code dalam format PDF (Requirement 7).
     */
    public function downloadTicket($code)
    {
        $payment = Payment::with('event')->where('registration_code', $code)->firstOrFail();

        $user = Auth::user();
        if (!$user) {
            return redirect()->route('login');
        }

        if (!$user->canAccessEvent($payment->event_id) && $payment->member_id !== $user->member?->id) {
            abort(403, 'Anda tidak memiliki hak akses untuk mengunduh tiket ini.');
        }

        if (!$payment->isRegistered()) {
            return redirect()->back()->with('error', 'Tiket PDF hanya tersedia bagi peserta yang telah berstatus Terdaftar / Lunas.');
        }

        return TicketService::downloadTicketPdf($payment);
    }
}