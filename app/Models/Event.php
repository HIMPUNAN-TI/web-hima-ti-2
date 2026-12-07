<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Event extends Model
{
    use HasFactory;

    protected $table = 'events';

    protected $fillable = [
        'name',
        'price',
        'quota',
        'date',
        'regist_start_date',
        'regist_end_date',
        'location',
        'maps',
        'description',
        'poster',
        'certificate',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'regist_start_date' => 'date',
            'regist_end_date' => 'date',
            'price' => 'decimal:2',
            'quota' => 'integer',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function payments()
    {
        return $this->hasMany(Payment::class, 'event_id');
    }

    public function panitia()
    {
        return $this->belongsToMany(User::class, 'event_panitia', 'event_id', 'user_id')
            ->withPivot(['can_verify_payment', 'can_manage_attendance', 'can_export_report'])
            ->withTimestamps();
    }

    /**
     * Menghitung total pendaftar aktif (bukan ditolak atau kedaluwarsa)
     */
    public function getRegisteredCountAttribute(): int
    {
        return $this->payments()
            ->whereNotIn('status', [Payment::STATUS_REJECTED, Payment::STATUS_EXPIRED])
            ->count();
    }

    /**
     * Sisa kuota peserta
     */
    public function getRemainingQuotaAttribute(): ?int
    {
        if (is_null($this->quota)) {
            return null;
        }

        return max(0, $this->quota - $this->registered_count);
    }

    /**
     * Memeriksa apakah kuota kegiatan sudah penuh
     */
    public function isFull(): bool
    {
        return !is_null($this->quota) && $this->registered_count >= $this->quota;
    }

    /**
     * Memeriksa apakah batas pendaftaran telah berakhir
     */
    public function isDeadlinePassed(): bool
    {
        if (!$this->regist_end_date) {
            return false;
        }

        return \Carbon\Carbon::parse($this->regist_end_date)->endOfDay()->isPast();
    }

    /**
     * Memeriksa apakah kegiatan gratis
     */
    public function isFree(): bool
    {
        return floatval($this->price) <= 0;
    }

    public function getPosterUrlAttribute()
    {
        return \App\Services\CloudflareR2Service::getPublicAssetUrl(
            $this->poster,
            'events/posters',
            'image/events/posters'
        );
    }

    public function getCertificateUrlAttribute()
    {
        return \App\Services\CloudflareR2Service::getPublicAssetUrl(
            $this->certificate,
            'events/certificates',
            'image/events/certificates'
        );
    }
}
