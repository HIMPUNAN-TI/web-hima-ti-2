<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Event;
use App\Models\Member;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TicketAndAttendanceTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $memberUser;
    protected Member $member;
    protected Event $freeEvent;
    protected Event $paidEvent;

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
            'name' => 'Peserta Tiket',
            'email' => 'peserta.tiket@gmail.com',
            'password' => bcrypt('password123'),
            'role' => 'member',
            'email_verified_at' => now(),
        ]);

        $this->member = Member::create([
            'user_id' => $this->memberUser->id,
            'name' => 'Peserta Tiket',
            'email' => 'peserta.tiket@gmail.com',
            'nim' => '220040001',
            'telephone_number' => '081234567890',
            'institution' => 'ITB STIKOM Bali',
        ]);

        $this->freeEvent = Event::create([
            'name' => 'Tech Talk Gratis 2026',
            'price' => 0,
            'quota' => 100,
            'date' => now()->addDays(5)->format('Y-m-d'),
            'regist_start_date' => now()->subDays(1)->format('Y-m-d'),
            'regist_end_date' => now()->addDays(4)->format('Y-m-d'),
            'location' => 'Aula ITB STIKOM Bali',
            'maps' => 'https://maps.google.com',
            'description' => 'Tech Talk gratis.',
        ]);

        $this->paidEvent = Event::create([
            'name' => 'Seminar Nasional AI 2026',
            'price' => 75000,
            'quota' => 100,
            'date' => now()->addDays(10)->format('Y-m-d'),
            'regist_start_date' => now()->subDays(1)->format('Y-m-d'),
            'regist_end_date' => now()->addDays(8)->format('Y-m-d'),
            'location' => 'Auditorium ITB STIKOM Bali',
            'maps' => 'https://maps.google.com',
            'description' => 'Seminar berbayar.',
        ]);
    }

    /**
     * Test peserta kegiatan gratis langsung memperoleh tiket QR unik.
     */
    public function test_free_event_registration_immediately_issues_unique_qr_ticket(): void
    {
        $response = $this->actingAs($this->memberUser)
            ->post(route('landing.events.register.submit', $this->freeEvent->id), [
                'event_id' => $this->freeEvent->id,
                'member_id' => $this->member->id,
                'name' => 'Peserta Tiket',
                'email' => 'peserta.tiket@gmail.com',
                'institution' => 'ITB STIKOM Bali',
                'nim' => '220040001',
                'phone' => '081234567890',
            ]);

        $payment = Payment::where('member_id', $this->member->id)
            ->where('event_id', $this->freeEvent->id)
            ->first();

        $this->assertNotNull($payment);
        $this->assertEquals(Payment::STATUS_REGISTERED, $payment->status);
        $this->assertNotNull($payment->ticket_code);
        $this->assertStringStartsWith('TKT-', $payment->ticket_code);

        // Buka halaman tiket QR
        $ticketResponse = $this->actingAs($this->memberUser)
            ->get(route('landing.payments.ticket', $payment->registration_code));
        $ticketResponse->assertStatus(200);
        $ticketResponse->assertSee($payment->ticket_code);
        $ticketResponse->assertSee('data:image/svg+xml;base64');

        // Unduh Tiket PDF
        $pdfResponse = $this->actingAs($this->memberUser)
            ->get(route('landing.payments.ticket.download', $payment->registration_code));
        $pdfResponse->assertStatus(200);
        $this->assertStringContainsString('application/pdf', $pdfResponse->headers->get('content-type'));
    }

    /**
     * Test peserta yang belum bayar tidak bisa melihat atau mengunduh tiket.
     */
    public function test_unpaid_participant_cannot_access_ticket(): void
    {
        $payment = Payment::create([
            'registration_code' => Payment::generateRegistrationCode($this->paidEvent->id),
            'event_id' => $this->paidEvent->id,
            'member_id' => $this->member->id,
            'name' => 'Peserta Tiket',
            'email' => 'peserta.tiket@gmail.com',
            'institution' => 'ITB STIKOM Bali',
            'telephone_number' => '081234567890',
            'status' => Payment::STATUS_UNPAID,
        ]);

        $response = $this->actingAs($this->memberUser)
            ->get(route('landing.payments.ticket', $payment->registration_code));

        $response->assertRedirect(route('landing.profile.my-events'));
    }

    /**
     * Test panitia memindai QR Code untuk mencatat kehadiran, memeriksa validitas,
     * kesesuaian event, dan mencegah kehadiran ganda.
     */
    public function test_admin_qr_scan_validates_event_status_and_prevents_duplicates(): void
    {
        // Buat tiket sah untuk freeEvent
        $validTicket = Payment::create([
            'registration_code' => Payment::generateRegistrationCode($this->freeEvent->id),
            'ticket_code' => Payment::generateTicketCode(),
            'event_id' => $this->freeEvent->id,
            'member_id' => $this->member->id,
            'name' => 'Peserta Tiket',
            'email' => 'peserta.tiket@gmail.com',
            'institution' => 'ITB STIKOM Bali',
            'telephone_number' => '081234567890',
            'status' => Payment::STATUS_REGISTERED,
        ]);

        // Buat tiket belum lunas untuk freeEvent
        $unpaidPayment = Payment::create([
            'registration_code' => Payment::generateRegistrationCode($this->freeEvent->id),
            'ticket_code' => 'TKT-UNPAID1',
            'event_id' => $this->freeEvent->id,
            'member_id' => $this->member->id,
            'name' => 'Belum Lunas',
            'email' => 'unpaid@gmail.com',
            'institution' => 'ITB STIKOM Bali',
            'telephone_number' => '0811111111',
            'status' => Payment::STATUS_UNPAID,
        ]);

        // 1. Scan kode tidak dikenal -> 404 invalid
        $invalidScan = $this->actingAs($this->admin)
            ->postJson(route('attendances.check-in', $this->freeEvent->id), [
                'code' => 'TKT-TIDAKADA',
            ]);
        $invalidScan->assertStatus(404)->assertJson(['status' => 'invalid']);

        // 2. Scan tiket untuk event yang salah (scan tiket freeEvent di halaman paidEvent) -> 422 wrong_event
        $wrongEventScan = $this->actingAs($this->admin)
            ->postJson(route('attendances.check-in', $this->paidEvent->id), [
                'code' => $validTicket->ticket_code,
            ]);
        $wrongEventScan->assertStatus(422)->assertJson(['status' => 'wrong_event']);

        // 3. Scan tiket berstatus belum lunas -> 422 unpaid
        $unpaidScan = $this->actingAs($this->admin)
            ->postJson(route('attendances.check-in', $this->freeEvent->id), [
                'code' => $unpaidPayment->ticket_code,
            ]);
        $unpaidScan->assertStatus(422)->assertJson(['status' => 'unpaid']);

        // 4. Scan tiket yang sah -> 200 checked_in
        $validScan = $this->actingAs($this->admin)
            ->postJson(route('attendances.check-in', $this->freeEvent->id), [
                'code' => $validTicket->ticket_code,
            ]);
        $validScan->assertStatus(200)
            ->assertJson([
                'success' => true,
                'status' => 'checked_in',
            ]);

        $this->assertDatabaseHas('attendances', [
            'event_id' => $this->freeEvent->id,
            'payment_id' => $validTicket->id,
            'ticket_code' => $validTicket->ticket_code,
        ]);

        // 5. Scan ulang tiket yang sama -> 409 duplicate (mencegah kehadiran ganda!)
        $duplicateScan = $this->actingAs($this->admin)
            ->postJson(route('attendances.check-in', $this->freeEvent->id), [
                'code' => $validTicket->ticket_code,
            ]);
        $duplicateScan->assertStatus(409)
            ->assertJson([
                'success' => false,
                'status' => 'duplicate',
            ]);

        $this->assertEquals(1, Attendance::where('payment_id', $validTicket->id)->count());
    }
}
