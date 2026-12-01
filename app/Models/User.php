<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable implements MustVerifyEmail
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'google_id',
        'microsoft_id',
        'avatar',
        'password',
        'role',
        'email_verified_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function member()
    {
        return $this->hasOne(Member::class, 'user_id');
    }

    public function assignedEvents()
    {
        return $this->belongsToMany(Event::class, 'event_panitia', 'user_id', 'event_id')
            ->withPivot(['can_verify_payment', 'can_manage_attendance', 'can_export_report'])
            ->withTimestamps();
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isPanitia(): bool
    {
        return $this->role === 'panitia';
    }

    public function isMember(): bool
    {
        return $this->role === 'member';
    }

    public function isStaff(): bool
    {
        return in_array($this->role, ['admin', 'panitia']);
    }

    /**
     * Ambil daftar ID kegiatan yang diizinkan untuk user ini.
     */
    public function assignedEventIds(?string $permission = null): array
    {
        if ($this->isAdmin()) {
            return Event::pluck('id')->all();
        }

        if (!$this->isPanitia()) {
            return [];
        }

        $query = $this->assignedEvents();
        if ($permission !== null) {
            $query->wherePivot($permission, true);
        }

        return $query->pluck('events.id')->all();
    }

    /**
     * Periksa apakah user memiliki hak akses terhadap suatu kegiatan (dan izin spesifik jika ada).
     */
    public function canAccessEvent(int $eventId, ?string $permission = null): bool
    {
        if ($this->isAdmin()) {
            return true;
        }

        if (!$this->isPanitia()) {
            return false;
        }

        $query = $this->assignedEvents()->where('events.id', $eventId);
        if ($permission !== null) {
            $query->wherePivot($permission, true);
        }

        return $query->exists();
    }
}
