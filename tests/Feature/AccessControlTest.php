<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\Member;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccessControlTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $panitia;
    protected User $memberA;
    protected User $memberB;
    protected Event $eventAssigned;
    protected Event $eventUnassigned;
    protected Payment $paymentAssigned;
    protected Payment $paymentUnassigned;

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

        $this->panitia = User::create([
            'name' => 'Panitia Event A',
            'email' => 'panitia@stikom-bali.ac.id',
            'password' => bcrypt('password123'),
            'role' => 'panitia',
            'email_verified_at' => now(),
        ]);

        $this->memberA = User::create([
            'name' => 'Peserta A',
            'email' => 'peserta.a@gmail.com',
            'password' => bcrypt('password123'),
            'role' => 'member',
            'email_verified_at' => now(),
        ]);
        $memberProfileA = Member::create([
            'user_id' => $this->memberA->id,
            'name' => 'Peserta A',
            'email' => 'peserta.a@gmail.com',
            'nim' => '220040001',
            'telephone_number' => '081234567890',
            'institution' => 'ITB STIKOM Bali',
        ]);

        $this->memberB = User::create([
            'name' => 'Peserta B',
            'email' => 'peserta.b@gmail.com',
            'password' => bcrypt('password123'),
            'role' => 'member',
            'email_verified_at' => now(),
        ]);
        Member::create([
            'user_id' => $this->memberB->id,
            'name' => 'Peserta B',
            'email' => 'peserta.b@gmail.com',
            'nim' => '220040002',
            'telephone_number' => '081234567891',
            'institution' => 'ITB STIKOM Bali',
        ]);

        $this->eventAssigned = Event::create([
            'name' => 'Event Ditugaskan',
            'price' => 50000,
            'quota' => 50,
            'date' => now()->addDays(5)->format('Y-m-d'),
            'regist_start_date' => now()->subDay()->format('Y-m-d'),
            'regist_end_date' => now()->addDays(4)->format('Y-m-d'),
            'location' => 'Aula ITB STIKOM Bali',
            'maps' => 'https://maps.google.com',
            'description' => 'Event A.',
        ]);

        $this->eventUnassigned = Event::create([
            'name' => 'Event Tidak Ditugaskan',
            'price' => 75000,
            'quota' => 50,
            'date' => now()->addDays(6)->format('Y-m-d'),
            'regist_start_date' => now()->subDay()->format('Y-m-d'),
            'regist_end_date' => now()->addDays(5)->format('Y-m-d'),
            'location' => 'Lab ITB STIKOM Bali',
            'maps' => 'https://maps.google.com',
            'description' => 'Event B.',
        ]);

        // Tugaskan Panitia HANYA ke eventAssigned dengan izin lengkap
        $this->panitia->assignedEvents()->attach($this->eventAssigned->id, [
            'can_verify_payment' => true,
            'can_manage_attendance' => true,
            'can_export_report' => true,
        ]);

        $this->paymentAssigned = Payment::create([
            'registration_code' => 'REG-A-001',
            'receipt_number' => 'KWT-A-001',
            'ticket_code' => 'TKT-A001',
            'event_id' => $this->eventAssigned->id,
            'member_id' => $memberProfileA->id,
            'name' => 'Peserta A',
            'email' => 'peserta.a@gmail.com',
            'institution' => 'ITB STIKOM Bali',
            'telephone_number' => '081234567890',
            'status' => Payment::STATUS_VALID,
        ]);

        $this->paymentUnassigned = Payment::create([
            'registration_code' => 'REG-B-001',
            'receipt_number' => 'KWT-B-001',
            'ticket_code' => 'TKT-B001',
            'event_id' => $this->eventUnassigned->id,
            'member_id' => $memberProfileA->id,
            'name' => 'Peserta A',
            'email' => 'peserta.a@gmail.com',
            'institution' => 'ITB STIKOM Bali',
            'telephone_number' => '081234567890',
            'status' => Payment::STATUS_PENDING,
        ]);
    }

    /**
     * Admin dapat membuat user panitia & mengatur hak akses per kegiatan.
     */
    public function test_admin_can_assign_panitia_role_and_event_permissions(): void
    {
        $response = $this->actingAs($this->admin)
            ->post(route('users.store'), [
                'name' => 'Panitia Baru',
                'email' => 'panitia.baru@stikom-bali.ac.id',
                'password' => 'password123',
                'role' => 'panitia',
                'panitia_events' => [
                    $this->eventAssigned->id => [
                        'assigned' => '1',
                        'can_verify_payment' => '1',
                        'can_manage_attendance' => '1',
                    ],
                ],
            ]);

        $response->assertRedirect(route('users.index'));
        $newPanitia = User::where('email', 'panitia.baru@stikom-bali.ac.id')->first();
        $this->assertNotNull($newPanitia);
        $this->assertTrue($newPanitia->isPanitia());
        $this->assertTrue($newPanitia->canAccessEvent($this->eventAssigned->id, 'can_verify_payment'));
        $this->assertFalse($newPanitia->canAccessEvent($this->eventAssigned->id, 'can_export_report'));
        $this->assertFalse($newPanitia->canAccessEvent($this->eventUnassigned->id));
    }

    /**
     * Panitia tetap bisa mengakses halaman profil & event pribadinya tanpa terkena 403,
     * namun tetap ditolak mengakses menu khusus Admin.
     */
    public function test_panitia_cannot_access_admin_only_routes(): void
    {
        $this->actingAs($this->panitia)->get(route('landing.profile.edit'))->assertStatus(200);
        $this->actingAs($this->panitia)->get(route('landing.profile.my-events'))->assertStatus(200);

        $this->actingAs($this->panitia)->get(route('users.index'))->assertStatus(403);
        $this->actingAs($this->panitia)->get(route('events.index'))->assertStatus(403);
        $this->actingAs($this->panitia)->get(route('bank-accounts.index'))->assertStatus(403);
    }

    /**
     * Panitia hanya dapat mengelola pembayaran, absensi, dan ekspor pada kegiatan yang ditugaskan.
     */
    public function test_panitia_access_is_scoped_to_assigned_events(): void
    {
        // 1. Pembayaran event ditugaskan: DIIZINKAN
        $this->actingAs($this->panitia)->get(route('payments.show', $this->paymentAssigned->id))->assertStatus(200);
        // 2. Pembayaran event TIDAK ditugaskan: DITOLAK (403)
        $this->actingAs($this->panitia)->get(route('payments.show', $this->paymentUnassigned->id))->assertStatus(403);
        $this->actingAs($this->panitia)->put(route('payments.update', $this->paymentUnassigned->id), [
            'status' => Payment::STATUS_VALID,
        ])->assertStatus(403);

        // 3. Absensi event ditugaskan: DIIZINKAN
        $this->actingAs($this->panitia)->get(route('attendances.scan', $this->eventAssigned->id))->assertStatus(200);
        // 4. Absensi event TIDAK ditugaskan: DITOLAK (403)
        $this->actingAs($this->panitia)->get(route('attendances.scan', $this->eventUnassigned->id))->assertStatus(403);

        // 5. Ekspor laporan event ditugaskan: DIIZINKAN, tapi event tidak ditugaskan: DITOLAK (403)
        $this->actingAs($this->panitia)->get(route('attendances.export', ['event' => $this->eventAssigned->id, 'format' => 'csv']))->assertStatus(200);
        $this->actingAs($this->panitia)->get(route('attendances.export', ['event' => $this->eventUnassigned->id, 'format' => 'csv']))->assertStatus(403);
        $this->actingAs($this->panitia)->get(route('payments.export', ['event' => $this->eventUnassigned->name]))->assertStatus(403);
    }

    /**
     * Peserta tidak dapat mengakses tiket, kuitansi, atau data milik peserta lain.
     */
    public function test_member_cannot_access_other_members_ticket_or_receipt(): void
    {
        // Member A boleh akses miliknya sendiri
        $this->actingAs($this->memberA)->get(route('landing.payments.ticket', $this->paymentAssigned->registration_code))->assertStatus(200);
        $this->actingAs($this->memberA)->get(route('landing.payments.receipt', $this->paymentAssigned->registration_code))->assertStatus(200);

        // Member B ditolak akses milik Member A (403)
        $this->actingAs($this->memberB)->get(route('landing.payments.ticket', $this->paymentAssigned->registration_code))->assertStatus(403);
        $this->actingAs($this->memberB)->get(route('landing.payments.receipt', $this->paymentAssigned->registration_code))->assertStatus(403);
    }
}
