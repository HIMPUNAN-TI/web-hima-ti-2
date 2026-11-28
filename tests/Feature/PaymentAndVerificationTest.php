<?php

namespace Tests\Feature;

use App\Models\BankAccount;
use App\Models\Event;
use App\Models\Member;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PaymentAndVerificationTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $memberUser;
    protected Member $member;
    protected Event $event;
    protected BankAccount $bankAccount;

    protected function setUp(): void
    {
        parent::setUp();

        // 1. Setup Admin (Sudah ada dari migration ensure_admin_user_exists)
        $this->admin = User::firstOrCreate(
            ['email' => 'adminhima@gmail.com'],
            [
                'name' => 'Admin Hima',
                'password' => bcrypt('@hima1234'),
                'role' => 'admin',
                'email_verified_at' => now(),
            ]
        );

        // 2. Setup Member User & Profile
        $this->memberUser = User::firstOrCreate(
            ['email' => 'peserta@gmail.com'],
            [
                'name' => 'Peserta Uji',
                'password' => bcrypt('password123'),
                'role' => 'member',
                'email_verified_at' => now(),
            ]
        );

        $this->member = Member::firstOrCreate(
            ['user_id' => $this->memberUser->id],
            [
                'name' => 'Peserta Uji',
                'email' => 'peserta@gmail.com',
                'nim' => '2208561001',
                'telephone_number' => '081234567890',
                'institution' => 'Universitas Udayana',
            ]
        );

        // 3. Setup Bank Account (Sudah ada BRI dari migration, ambil atau buat)
        $this->bankAccount = BankAccount::firstOrCreate(
            ['account_number' => '036801090268503'],
            [
                'bank_name' => 'Bank BRI',
                'account_name' => 'Ida Ayu Ika Pramesti Kesuma',
                'instructions' => 'Transfer sesuai nominal.',
                'is_active' => true,
            ]
        );

        // 4. Setup Paid Event
        $this->event = Event::create([
            'name' => 'Workshop Fullstack Web 2026',
            'price' => 50000,
            'quota' => 50,
            'date' => now()->addDays(10)->format('Y-m-d'),
            'regist_start_date' => now()->subDays(2)->format('Y-m-d'),
            'regist_end_date' => now()->addDays(5)->format('Y-m-d'),
            'location' => 'Gedung TI Lt. 3',
            'maps' => 'https://maps.google.com',
            'description' => 'Workshop pengembangan web modern.',
        ]);
    }

    /**
     * Test alur pendaftaran event berbayar menghasilkan status "menunggu pembayaran"
     */
    public function test_member_can_register_for_paid_event_and_gets_unpaid_status(): void
    {
        $response = $this->actingAs($this->memberUser)
            ->post(route('landing.events.register.submit', $this->event->id), [
                'event_id' => $this->event->id,
                'member_id' => $this->member->id,
                'name' => 'Peserta Uji',
                'email' => 'peserta@gmail.com',
                'institution' => 'Universitas Udayana',
                'nim' => '2208561001',
                'phone' => '081234567890',
            ]);

        $payment = Payment::where('member_id', $this->member->id)
            ->where('event_id', $this->event->id)
            ->first();

        $this->assertNotNull($payment);
        $this->assertEquals(Payment::STATUS_UNPAID, $payment->status);
        $this->assertNotNull($payment->registration_code);
        $this->assertNotNull($payment->payment_due_at);

        $response->assertRedirect(route('landing.payments.pay', $payment->registration_code));
    }

    /**
     * Test halaman instruksi pembayaran menampilkan nominal, rekening tujuan, dan batas waktu
     */
    public function test_payment_page_displays_details_and_bank_accounts(): void
    {
        $payment = Payment::create([
            'registration_code' => Payment::generateRegistrationCode($this->event->id),
            'event_id' => $this->event->id,
            'member_id' => $this->member->id,
            'name' => 'Peserta Uji',
            'email' => 'peserta@gmail.com',
            'institution' => 'Universitas Udayana',
            'telephone_number' => '081234567890',
            'status' => Payment::STATUS_UNPAID,
            'payment_due_at' => now()->addDay(),
        ]);

        $response = $this->actingAs($this->memberUser)
            ->get(route('landing.payments.pay', $payment->registration_code));

        $response->assertStatus(200);
        $response->assertSee('Bank BRI');
        $response->assertSee('036801090268503');
        $response->assertSee('Ida Ayu Ika Pramesti Kesuma');
        $response->assertSee('50.000');
        $response->assertSee($payment->registration_code);
    }

    /**
     * Test validasi upload bukti bayar: file > 2MB ditolak, file valid diterima dan status menjadi "menunggu verifikasi"
     */
    public function test_proof_upload_validation_and_status_transition(): void
    {
        Storage::fake('public');

        $payment = Payment::create([
            'registration_code' => Payment::generateRegistrationCode($this->event->id),
            'event_id' => $this->event->id,
            'member_id' => $this->member->id,
            'name' => 'Peserta Uji',
            'email' => 'peserta@gmail.com',
            'institution' => 'Universitas Udayana',
            'telephone_number' => '081234567890',
            'status' => Payment::STATUS_UNPAID,
            'payment_due_at' => now()->addDay(),
        ]);

        // 1. File melebihi 2MB (2500 KB) harus ditolak
        $oversizedFile = UploadedFile::fake()->create('large_receipt.jpg', 2500);
        $failResponse = $this->actingAs($this->memberUser)
            ->post(route('landing.payments.submit', $payment->registration_code), [
                'proof_of_payment' => $oversizedFile,
            ]);
        $failResponse->assertSessionHasErrors(['proof_of_payment']);

        // 2. File valid (500 KB) harus berhasil diunggah
        $validFile = UploadedFile::fake()->image('receipt.jpg', 800, 600)->size(500);
        $successResponse = $this->actingAs($this->memberUser)
            ->post(route('landing.payments.submit', $payment->registration_code), [
                'proof_of_payment' => $validFile,
            ]);

        $successResponse->assertRedirect(route('landing.payments.pay', $payment->registration_code));

        $payment->refresh();
        $this->assertEquals(Payment::STATUS_PENDING, $payment->status);
        $this->assertNotNull($payment->proof_of_payment);
    }

    /**
     * Test admin dapat mengelola rekening pembayaran (Requirement 4)
     */
    public function test_admin_can_manage_bank_accounts(): void
    {
        // 1. Admin creates bank account
        $response = $this->actingAs($this->admin)
            ->post(route('bank-accounts.store'), [
                'bank_name' => 'Bank BCA',
                'account_number' => '1234567890',
                'account_name' => 'Hima Prodi TI',
                'is_active' => 1,
            ]);

        $response->assertRedirect(route('bank-accounts.index'));
        $this->assertDatabaseHas('bank_accounts', [
            'bank_name' => 'Bank BCA',
            'account_number' => '1234567890',
        ]);

        // 2. Non-admin (member) cannot access admin bank accounts (redirected by RoleMiddleware)
        $forbiddenResponse = $this->actingAs($this->memberUser)
            ->get(route('bank-accounts.index'));
        $forbiddenResponse->assertRedirect('/dashboard');
    }

    /**
     * Test verifikasi pembayaran oleh admin (Requirement 5 & 6):
     * Admin menyetujui -> status "valid", nomor kuitansi otomatis dibuat, dan email konfirmasi dikirim.
     * Admin menolak -> status "ditolak" dengan alasan, dan email penolakan dikirim.
     */
    public function test_admin_can_verify_or_reject_payment_and_send_notifications(): void
    {
        \Illuminate\Support\Facades\Mail::fake();

        $payment = Payment::create([
            'registration_code' => Payment::generateRegistrationCode($this->event->id),
            'event_id' => $this->event->id,
            'member_id' => $this->member->id,
            'name' => 'Peserta Uji',
            'email' => 'peserta@gmail.com',
            'institution' => 'Universitas Udayana',
            'telephone_number' => '081234567890',
            'status' => Payment::STATUS_PENDING,
            'proof_of_payment' => 'dummy_proof.jpg',
            'payment_due_at' => now()->addDay(),
        ]);

        // 1. Admin menyetujui pembayaran
        $approveResponse = $this->actingAs($this->admin)
            ->put(route('payments.update', $payment->id), [
                'status' => Payment::STATUS_VALID,
            ]);

        $payment->refresh();
        $this->assertEquals(Payment::STATUS_VALID, $payment->status);
        $this->assertNotNull($payment->receipt_number);
        $this->assertStringStartsWith('KWT-', $payment->receipt_number);
        $this->assertNotNull($payment->verified_at);

        // Pastikan email konfirmasi kuitansi terkirim
        \Illuminate\Support\Facades\Mail::assertSent(\App\Mail\PaymentApprovedMail::class, function ($mail) use ($payment) {
            return $mail->payment->id === $payment->id && !empty($mail->attachments());
        });

        // 2. Admin menolak pembayaran dengan alasan
        $rejectResponse = $this->actingAs($this->admin)
            ->put(route('payments.update', $payment->id), [
                'status' => Payment::STATUS_REJECTED,
                'decline_reason' => 'Dana yang diterima kurang atau tidak sesuai',
            ]);

        $payment->refresh();
        $this->assertEquals(Payment::STATUS_REJECTED, $payment->status);
        $this->assertEquals('Dana yang diterima kurang atau tidak sesuai', $payment->decline_reason);

        // Pastikan email penolakan terkirim
        \Illuminate\Support\Facades\Mail::assertSent(\App\Mail\PaymentRejectedMail::class, function ($mail) use ($payment) {
            return $mail->payment->id === $payment->id;
        });
    }

    /**
     * Test peserta dan admin dapat mengunduh kuitansi resmi PDF (Requirement 6)
     */
    public function test_member_and_admin_can_download_receipt_pdf(): void
    {
        $payment = Payment::create([
            'registration_code' => Payment::generateRegistrationCode($this->event->id),
            'receipt_number' => 'KWT-20261128-TEST',
            'event_id' => $this->event->id,
            'member_id' => $this->member->id,
            'name' => 'Peserta Uji',
            'email' => 'peserta@gmail.com',
            'institution' => 'Universitas Udayana',
            'telephone_number' => '081234567890',
            'status' => Payment::STATUS_VALID,
            'proof_of_payment' => 'dummy_proof.jpg',
            'verified_at' => now(),
        ]);

        // 1. Peserta mengunduh kuitansinya sendiri
        $memberDownload = $this->actingAs($this->memberUser)
            ->get(route('landing.payments.receipt', $payment->registration_code));

        $memberDownload->assertStatus(200);
        $this->assertStringContainsString('application/pdf', $memberDownload->headers->get('content-type'));

        // 2. Admin mengunduh kuitansi peserta
        $adminDownload = $this->actingAs($this->admin)
            ->get(route('payments.receipt', $payment->id));

        $adminDownload->assertStatus(200);
        $this->assertStringContainsString('application/pdf', $adminDownload->headers->get('content-type'));

        // 3. User lain tidak berhak mengunduh kuitansi milik peserta lain (Requirement 9)
        $otherUser = User::create([
            'name' => 'Orang Lain',
            'email' => 'other@gmail.com',
            'password' => bcrypt('password'),
            'role' => 'member',
            'email_verified_at' => now(),
        ]);
        Member::create([
            'user_id' => $otherUser->id,
            'name' => 'Orang Lain',
            'email' => 'other@gmail.com',
            'telephone_number' => '0899999999',
            'institution' => 'Unud',
        ]);

        $unauthorizedDownload = $this->actingAs($otherUser)
            ->get(route('landing.payments.receipt', $payment->registration_code));

        $unauthorizedDownload->assertStatus(403);
    }

    /**
     * Test peserta dapat mengunggah ulang bukti pembayaran jika ditolak (Requirement 5)
     */
    public function test_member_can_reupload_proof_after_rejection(): void
    {
        $payment = Payment::create([
            'registration_code' => Payment::generateRegistrationCode($this->event->id),
            'event_id' => $this->event->id,
            'member_id' => $this->member->id,
            'name' => 'Peserta Uji',
            'email' => 'peserta@gmail.com',
            'institution' => 'Universitas Udayana',
            'telephone_number' => '081234567890',
            'status' => Payment::STATUS_REJECTED,
            'decline_reason' => 'Foto bukti buram',
            'proof_of_payment' => 'old_blur.jpg',
            'payment_due_at' => now()->addDay(),
        ]);

        $newValidFile = UploadedFile::fake()->image('new_clear_receipt.jpg', 800, 600)->size(400);

        $reuploadResponse = $this->actingAs($this->memberUser)
            ->post(route('landing.payments.submit', $payment->registration_code), [
                'proof_of_payment' => $newValidFile,
            ]);

        $reuploadResponse->assertRedirect(route('landing.payments.pay', $payment->registration_code));

        $payment->refresh();
        $this->assertEquals(Payment::STATUS_PENDING, $payment->status);
        $this->assertNull($payment->decline_reason);
    }
}
