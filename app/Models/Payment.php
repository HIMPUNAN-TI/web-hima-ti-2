<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    use HasFactory;

    protected $fillable = [
        'registration_code',
        'receipt_number',
        'ticket_code',
        'event_id',
        'member_id',
        'name',
        'email',
        'nim',
        'telephone_number',
        'institution',
        'status',
        'verified_at',
        'verified_by',
        'decline_reason',
        'proof_of_payment',
        'payment_due_at',
    ];

    protected function casts(): array
    {
        return [
            'verified_at' => 'datetime',
            'payment_due_at' => 'datetime',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    const STATUS_UNPAID = 'menunggu pembayaran';
    const STATUS_PENDING = 'menunggu verifikasi';
    const STATUS_CHECKING = 'proses cek';
    const STATUS_VALID = 'valid';
    const STATUS_REGISTERED = 'terdaftar';
    const STATUS_REJECTED = 'ditolak';
    const STATUS_EXPIRED = 'kedaluwarsa';

    /**
     * Generate nomor unik pendaftaran kegiatan
     */
    public static function generateRegistrationCode($eventId): string
    {
        do {
            $code = 'REG-' . str_pad((string)$eventId, 3, '0', STR_PAD_LEFT) . '-' . strtoupper(\Illuminate\Support\Str::random(6));
        } while (self::where('registration_code', $code)->exists());

        return $code;
    }

    /**
     * Generate nomor kuitansi resmi (Requirement 6)
     * Format: KWT-YYYYMMDD-XXXX
     */
    public static function generateReceiptNumber(): string
    {
        $datePrefix = date('Ymd');
        do {
            $receiptNum = 'KWT-' . $datePrefix . '-' . strtoupper(\Illuminate\Support\Str::random(4));
        } while (self::where('receipt_number', $receiptNum)->exists());

        return $receiptNum;
    }

    /**
     * Generate nomor tiket unik peserta (Requirement 7)
     * Format: TKT-XXXXXXXX
     */
    public static function generateTicketCode(): string
    {
        do {
            $ticketCode = 'TKT-' . strtoupper(\Illuminate\Support\Str::random(8));
        } while (self::where('ticket_code', $ticketCode)->exists());

        return $ticketCode;
    }

    /**
     * Apakah peserta berstatus terdaftar / lunas.
     */
    public function isRegistered(): bool
    {
        return in_array($this->status, [self::STATUS_VALID, self::STATUS_REGISTERED]);
    }

    public function attendance()
    {
        return $this->hasOne(Attendance::class);
    }

    public function verifier()
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public static function getDeclineReasons()
    {
        return [
            'Dana Belum diterima oleh pihak kami',
            'Data yang anda inputkan salah',
            'Bukti Terima tidak ada / belum diupload',
            'Dana yang diterima kurang atau tidak sesuai',
            'Lainnya'
        ];
    }

    public function member()
    {
        return $this->belongsTo(Member::class);
    }

    public function event()
    {
        return $this->belongsTo(Event::class);
    }

    /**
     * Batas waktu pembayaran (effective payment due date).
     * Mengutamakan payment_due_at, atau batas akhir registrasi event (23:59:59).
     */
    public function getEffectiveDueDateAttribute(): ?\Carbon\Carbon
    {
        if ($this->payment_due_at) {
            return $this->payment_due_at;
        }

        if ($this->event && $this->event->regist_end_date) {
            return \Carbon\Carbon::parse($this->event->regist_end_date)->endOfDay();
        }

        return null;
    }

    /**
     * Periksa apakah batas waktu pembayaran sudah lewat.
     */
    public function isPaymentExpired(): bool
    {
        $dueDate = $this->effective_due_date;
        if (!$dueDate) {
            return false;
        }

        return now()->greaterThan($dueDate);
    }

    /**
     * Get URL for proof of payment file.
     */
    public function getProofOfPaymentUrlAttribute(): ?string
    {
        if (empty($this->proof_of_payment)) {
            return null;
        }

        if (\Illuminate\Support\Str::startsWith($this->proof_of_payment, ['http://', 'https://'])) {
            return $this->proof_of_payment;
        }

        return route('landing.payments.proof', $this->registration_code);
    }
}
