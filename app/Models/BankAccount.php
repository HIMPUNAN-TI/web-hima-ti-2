<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BankAccount extends Model
{
    use HasFactory;

    protected $table = 'bank_accounts';

    protected $fillable = [
        'bank_name',
        'account_number',
        'account_name',
        'qr_code_image',
        'instructions',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    /**
     * Scope for active bank accounts.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Get QR Code image URL (Cloudflare R2 CDN or local fallback).
     */
    public function getQrCodeUrlAttribute(): ?string
    {
        return \App\Services\CloudflareR2Service::getPublicAssetUrl(
            $this->qr_code_image,
            'bank_qr',
            'images/bank_qr'
        );
    }
}
