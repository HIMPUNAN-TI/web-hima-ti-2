<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Event;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AttendanceController extends Controller
{
    /**
     * Daftar kegiatan untuk pengelolaan absensi.
     */
    public function index()
    {
        $user = Auth::user();
        $eventsQuery = Event::orderByDesc('id');

        if ($user->isPanitia()) {
            $eventsQuery->whereIn('id', $user->assignedEventIds('can_manage_attendance'));
        }

        $events = $eventsQuery->get()->map(function ($event) {
            $event->total_registered = Payment::where('event_id', $event->id)
                ->whereIn('status', [Payment::STATUS_VALID, Payment::STATUS_REGISTERED])
                ->count();
            $event->total_attended = Attendance::where('event_id', $event->id)->count();
            return $event;
        });

        return view('admin.attendances.index', [
            'title' => 'Absensi & Kehadiran',
            'events' => $events,
        ]);
    }

    /**
     * Halaman Pemindai QR Code (Scanner) untuk kegiatan tertentu.
     */
    public function scan(Event $event)
    {
        if (!Auth::user()->canAccessEvent($event->id, 'can_manage_attendance')) {
            abort(403, 'Anda tidak memiliki izin untuk mencatat kehadiran pada kegiatan ini.');
        }
        $totalRegistered = Payment::where('event_id', $event->id)
            ->whereIn('status', [Payment::STATUS_VALID, Payment::STATUS_REGISTERED])
            ->count();

        $totalAttended = Attendance::where('event_id', $event->id)->count();

        $recentAttendances = Attendance::with(['payment'])
            ->where('event_id', $event->id)
            ->orderByDesc('checked_in_at')
            ->take(10)
            ->get();

        return view('admin.attendances.scan', [
            'title' => 'Scan QR Kehadiran - ' . $event->name,
            'event' => $event,
            'totalRegistered' => $totalRegistered,
            'totalAttended' => $totalAttended,
            'recentAttendances' => $recentAttendances,
        ]);
    }

    /**
     * Proses validasi QR Code & catat kehadiran peserta (JSON API).
     */
    public function checkIn(Request $request, Event $event)
    {
        if (!Auth::user()->canAccessEvent($event->id, 'can_manage_attendance')) {
            return response()->json([
                'success' => false,
                'status' => 'forbidden',
                'message' => 'Anda tidak memiliki izin untuk mencatat kehadiran pada kegiatan ini.',
            ], 403);
        }

        $request->validate([
            'code' => 'required|string|max:100',
        ]);

        $code = trim($request->code);

        // Cari tiket berdasarkan ticket_code atau registration_code
        $payment = Payment::with('event')
            ->where('ticket_code', $code)
            ->orWhere('registration_code', $code)
            ->first();

        // 1. Periksa apakah tiket valid / ditemukan
        if (!$payment) {
            return response()->json([
                'success' => false,
                'status' => 'invalid',
                'message' => "Tiket dengan kode '{$code}' tidak ditemukan di sistem.",
            ], 404);
        }

        // 2. Periksa kesesuaian tiket dengan kegiatan yang sedang dipindai
        if ((int) $payment->event_id !== (int) $event->id) {
            $registeredEventName = $payment->event->name ?? 'Kegiatan Lain';
            return response()->json([
                'success' => false,
                'status' => 'wrong_event',
                'message' => "Tiket tidak sesuai dengan kegiatan ini! Tiket milik {$payment->name} terdaftar untuk: {$registeredEventName}.",
            ], 422);
        }

        // 3. Periksa status pendaftaran peserta (wajib Terdaftar / Valid)
        if (!$payment->isRegistered()) {
            return response()->json([
                'success' => false,
                'status' => 'unpaid',
                'message' => "Tiket belum aktif/sah! Status peserta {$payment->name} saat ini: " . strtoupper($payment->status) . ".",
            ], 422);
        }

        // 4. Mencegah pencatatan kehadiran ganda
        $existingAttendance = Attendance::where('payment_id', $payment->id)->first();
        if ($existingAttendance) {
            return response()->json([
                'success' => false,
                'status' => 'duplicate',
                'message' => "Kehadiran Ganda Ditolak! {$payment->name} sudah tercatat hadir sebelumnya pada " . $existingAttendance->checked_in_at->format('H:i:s, d M Y') . ".",
                'participant' => [
                    'name' => $payment->name,
                    'nim' => $payment->nim ?? '-',
                    'institution' => $payment->institution,
                    'ticket_code' => $payment->ticket_code,
                    'checked_in_at' => $existingAttendance->checked_in_at->format('H:i:s'),
                ],
            ], 409);
        }

        // Pastikan tiket memiliki ticket_code
        if (empty($payment->ticket_code)) {
            $payment->update(['ticket_code' => Payment::generateTicketCode()]);
        }

        // 5. Catat kehadiran baru
        $attendance = Attendance::create([
            'event_id' => $event->id,
            'payment_id' => $payment->id,
            'ticket_code' => $payment->ticket_code,
            'scanned_by' => Auth::id(),
            'checked_in_at' => now(),
        ]);

        $totalAttended = Attendance::where('event_id', $event->id)->count();

        return response()->json([
            'success' => true,
            'status' => 'checked_in',
            'message' => "Kehadiran berhasil dicatat untuk {$payment->name}!",
            'total_attended' => $totalAttended,
            'participant' => [
                'name' => $payment->name,
                'nim' => $payment->nim ?? '-',
                'institution' => $payment->institution,
                'ticket_code' => $payment->ticket_code,
                'checked_in_at' => $attendance->checked_in_at->format('H:i:s'),
            ],
        ], 200);
    }

    /**
     * Halaman daftar kehadiran peserta untuk suatu kegiatan.
     */
    public function list(Event $event)
    {
        if (!Auth::user()->canAccessEvent($event->id, 'can_manage_attendance')) {
            abort(403, 'Anda tidak memiliki izin untuk melihat daftar hadir kegiatan ini.');
        }

        $participants = Payment::with(['attendance.scanner'])
            ->where('event_id', $event->id)
            ->whereIn('status', [Payment::STATUS_VALID, Payment::STATUS_REGISTERED])
            ->orderBy('name')
            ->get();

        $totalRegistered = $participants->count();
        $totalAttended = $participants->filter(fn ($p) => $p->attendance !== null)->count();

        return view('admin.attendances.list', [
            'title' => 'Daftar Hadir - ' . $event->name,
            'event' => $event,
            'participants' => $participants,
            'totalRegistered' => $totalRegistered,
            'totalAttended' => $totalAttended,
        ]);
    }

    /**
     * Ekspor daftar kehadiran peserta kegiatan ke CSV atau Excel (Requirement 8).
     */
    public function export(Request $request, Event $event)
    {
        if (!Auth::user()->canAccessEvent($event->id, 'can_export_report')) {
            abort(403, 'Anda tidak memiliki izin untuk mengekspor daftar hadir kegiatan ini.');
        }

        $format = strtolower($request->query('format', 'csv'));

        $participants = Payment::with(['attendance'])
            ->where('event_id', $event->id)
            ->whereIn('status', [Payment::STATUS_VALID, Payment::STATUS_REGISTERED])
            ->orderBy('name')
            ->get();

        $headers = [
            'No',
            'Kode Tiket',
            'Nomor Registrasi',
            'Nama Peserta',
            'NIM',
            'Institusi',
            'Email',
            'No. HP',
            'Status Kehadiran',
            'Waktu Check-In',
        ];

        $rows = $participants->values()->map(function ($p, $index) {
            return [
                $index + 1,
                $p->ticket_code ?? '-',
                $p->registration_code ?? '-',
                $p->name,
                $p->nim ?? '-',
                $p->institution ?? '-',
                $p->email,
                $p->telephone_number,
                $p->attendance ? 'Hadir' : 'Belum Hadir',
                $p->attendance ? $p->attendance->checked_in_at->format('Y-m-d H:i:s') : '-',
            ];
        });

        $slug = \Illuminate\Support\Str::slug($event->name, '_');
        $filename = "daftar_hadir_{$slug}_" . date('Ymd_His');

        if ($format === 'excel' || $format === 'xls') {
            return \App\Services\ExportService::toExcel(
                $filename,
                "Daftar Hadir: {$event->name}",
                $headers,
                $rows
            );
        }

        return \App\Services\ExportService::toCsv($filename, $headers, $rows);
    }
}
