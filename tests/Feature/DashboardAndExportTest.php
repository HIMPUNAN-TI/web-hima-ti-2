<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Event;
use App\Models\Member;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardAndExportTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $memberUser;
    protected Member $member;
    protected Event $event;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::firstOrCreate(
            ['email' => 'adminhima@gmail.com'],
            [
                'name' => 'Admin Hima',
                'password' => bcrypt('@hima1234'),
                'role' => 'admin',
                'email_verified_at' => now(),
            ]
        );

        $this->memberUser = User::create([
            'name' => 'Peserta Laporan',
            'email' => 'laporan@gmail.com',
            'password' => bcrypt('password123'),
            'role' => 'member',
            'email_verified_at' => now(),
        ]);

        $this->member = Member::create([
            'user_id' => $this->memberUser->id,
            'name' => 'Peserta Laporan',
            'email' => 'laporan@gmail.com',
            'nim' => '220040099',
            'telephone_number' => '081234567890',
            'institution' => 'ITB STIKOM Bali',
        ]);

        $this->event = Event::create([
            'name' => 'Seminar Nasional Cloud 2026',
            'price' => 100000,
            'quota' => 50,
            'date' => now()->addDays(10)->format('Y-m-d'),
            'regist_start_date' => now()->subDays(1)->format('Y-m-d'),
            'regist_end_date' => now()->addDays(8)->format('Y-m-d'),
            'location' => 'Aula ITB STIKOM Bali',
            'maps' => 'https://maps.google.com',
            'description' => 'Seminar Cloud.',
        ]);
    }

    /**
     * Test dashboard peserta menampilkan kegiatan, status, alasan penolakan, kuitansi, dan tiket.
     */
    public function test_participant_dashboard_displays_full_status_receipt_and_ticket(): void
    {
        // 1. Pembayaran valid (memiliki kuitansi & tiket)
        $validPayment = Payment::create([
            'registration_code' => 'REG-001-VALID1',
            'receipt_number' => 'KWT-20261201-ABCD',
            'ticket_code' => 'TKT-VALID123',
            'event_id' => $this->event->id,
            'member_id' => $this->member->id,
            'name' => 'Peserta Laporan',
            'email' => 'laporan@gmail.com',
            'nim' => '220040099',
            'institution' => 'ITB STIKOM Bali',
            'telephone_number' => '081234567890',
            'status' => Payment::STATUS_VALID,
            'verified_at' => now(),
        ]);

        // 2. Pembayaran ditolak (memiliki alasan penolakan)
        $rejectedEvent = Event::create([
            'name' => 'Workshop UI/UX 2026',
            'price' => 50000,
            'quota' => 50,
            'date' => now()->addDays(12)->format('Y-m-d'),
            'regist_start_date' => now()->subDays(1)->format('Y-m-d'),
            'regist_end_date' => now()->addDays(9)->format('Y-m-d'),
            'location' => 'Lab ITB STIKOM Bali',
            'maps' => 'https://maps.google.com',
            'description' => 'Workshop UI/UX.',
        ]);

        Payment::create([
            'registration_code' => 'REG-002-REJ001',
            'event_id' => $rejectedEvent->id,
            'member_id' => $this->member->id,
            'name' => 'Peserta Laporan',
            'email' => 'laporan@gmail.com',
            'nim' => '220040099',
            'institution' => 'ITB STIKOM Bali',
            'telephone_number' => '081234567890',
            'status' => Payment::STATUS_REJECTED,
            'decline_reason' => 'Nominal transfer kurang Rp 10.000',
        ]);

        $response = $this->actingAs($this->memberUser)
            ->get(route('landing.profile.my-events'));

        $response->assertStatus(200);
        $response->assertSee('Seminar Nasional Cloud 2026');
        $response->assertSee('Workshop UI/UX 2026');
        $response->assertSee('Nominal transfer kurang Rp 10.000');
        $response->assertSee('Lihat Tiket (QR)');
        $response->assertSee('Unduh Kuitansi');
    }

    /**
     * Test dashboard admin dan halaman daftar pembayaran dapat diakses admin.
     */
    public function test_admin_dashboard_and_payments_index_load_successfully(): void
    {
        Payment::create([
            'registration_code' => 'REG-001-ADMIN1',
            'event_id' => $this->event->id,
            'member_id' => $this->member->id,
            'name' => 'Peserta Laporan',
            'email' => 'laporan@gmail.com',
            'institution' => 'ITB STIKOM Bali',
            'telephone_number' => '081234567890',
            'status' => Payment::STATUS_VALID,
        ]);

        $dashResponse = $this->actingAs($this->admin)->get(route('admin.dashboard.index'));
        $dashResponse->assertStatus(200);
        $dashResponse->assertSee('100.000');

        $payResponse = $this->actingAs($this->admin)->get(route('payments.index'));
        $payResponse->assertStatus(200);
        $payResponse->assertSee('REG-001-ADMIN1');
        $payResponse->assertSee('Ekspor CSV');
        $payResponse->assertSee('Ekspor Excel');
    }

    /**
     * Test ekspor CSV dan Excel untuk data peserta & pembayaran (termasuk filter).
     */
    public function test_admin_can_export_payments_to_csv_and_excel(): void
    {
        Payment::create([
            'registration_code' => 'REG-001-EXP001',
            'receipt_number' => 'KWT-20261201-EXP1',
            'ticket_code' => 'TKT-EXP001',
            'event_id' => $this->event->id,
            'member_id' => $this->member->id,
            'name' => 'Budi Santoso',
            'email' => 'budi@stikom-bali.ac.id',
            'nim' => '220040111',
            'institution' => 'ITB STIKOM Bali',
            'telephone_number' => '08123456789',
            'status' => Payment::STATUS_VALID,
        ]);

        // 1. Export CSV
        $csvResponse = $this->actingAs($this->admin)
            ->get(route('payments.export', ['format' => 'csv']));
        $csvResponse->assertStatus(200);
        $this->assertStringContainsString('text/csv', $csvResponse->headers->get('content-type'));
        $csvContent = $csvResponse->streamedContent();
        $this->assertStringContainsString('REG-001-EXP001', $csvContent);
        $this->assertStringContainsString('Budi Santoso', $csvContent);

        // 2. Export Excel (.xls)
        $excelResponse = $this->actingAs($this->admin)
            ->get(route('payments.export', ['format' => 'excel', 'status' => Payment::STATUS_VALID]));
        $excelResponse->assertStatus(200);
        $this->assertStringContainsString('application/vnd.ms-excel', $excelResponse->headers->get('content-type'));
        $excelResponse->assertSee('Budi Santoso');
        $excelResponse->assertSee('KWT-20261201-EXP1');

        // 3. Member biasa ditolak mengakses ekspor admin
        $forbiddenResponse = $this->actingAs($this->memberUser)
            ->get(route('payments.export', ['format' => 'csv']));
        $forbiddenResponse->assertRedirect('/dashboard');
    }

    /**
     * Test ekspor CSV dan Excel daftar hadir kegiatan.
     */
    public function test_admin_can_export_event_attendance_to_csv_and_excel(): void
    {
        $payment = Payment::create([
            'registration_code' => 'REG-001-ATT001',
            'ticket_code' => 'TKT-ATT001',
            'event_id' => $this->event->id,
            'member_id' => $this->member->id,
            'name' => 'Siti Aminah',
            'email' => 'siti@stikom-bali.ac.id',
            'nim' => '220040222',
            'institution' => 'ITB STIKOM Bali',
            'telephone_number' => '08129999999',
            'status' => Payment::STATUS_VALID,
        ]);

        Attendance::create([
            'event_id' => $this->event->id,
            'payment_id' => $payment->id,
            'ticket_code' => 'TKT-ATT001',
            'scanned_by' => $this->admin->id,
            'checked_in_at' => now(),
        ]);

        $csvRes = $this->actingAs($this->admin)
            ->get(route('attendances.export', ['event' => $this->event->id, 'format' => 'csv']));
        $csvRes->assertStatus(200);
        $this->assertStringContainsString('Siti Aminah', $csvRes->streamedContent());
        $this->assertStringContainsString('Hadir', $csvRes->streamedContent());

        $xlsRes = $this->actingAs($this->admin)
            ->get(route('attendances.export', ['event' => $this->event->id, 'format' => 'excel']));
        $xlsRes->assertStatus(200);
        $xlsRes->assertSee('Siti Aminah');
        $xlsRes->assertSee('TKT-ATT001');
    }
}
