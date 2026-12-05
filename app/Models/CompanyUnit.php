<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CompanyUnit extends Model
{
    protected $fillable = [
        'code',
        'name',
        'phone',
        'email',
        'address',
        'logo_path',
        'whatsapp_notification_phone',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'bool',
    ];

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function getLogoUrlAttribute(): ?string
    {
        if (! $this->logo_path) {
            return null;
        }

        $logoPath = match ($this->logo_path) {
            'da.jpeg' => 'dk-trans.png',
            'ja.jpeg' => 'ja-trans.png',
            default => $this->logo_path,
        };

        return str_starts_with($logoPath, 'company-units/')
            ? asset('storage/' . $logoPath)
            : asset($logoPath);
    }
}
