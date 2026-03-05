<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TelegramUser extends Model
{
    protected $fillable = [
        'telegram_id',
        'first_name',
        'last_name',
        'username',
        'phone_number',
        'currency',
        'state',
        'is_approved',
        'is_active',
        'has_full_access',
        'view_mode'
    ];

    protected $casts = [
        'state' => 'array',
        'is_active' => 'boolean',
        'has_full_access' => 'boolean',
    ];

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    public function reports(): HasMany
    {
        return $this->hasMany(Report::class);
    }

    public function categories(): HasMany
    {
        return $this->hasMany(Category::class, 'telegram_user_id');
    }

    /**
     * Dapatkan nama lengkap user
     */
    public function getFullNameAttribute(): string
    {
        return trim("{$this->first_name} {$this->last_name}");
    }

    public function isAdmin(): bool
    {
        return in_array($this->role, ['admin', 'superadmin']);
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === 'superadmin';
    }

    public function hasFullAccessPermission(): bool
    {
        return $this->isSuperAdmin() || $this->has_full_access;
    }

    public function canSeeAllTransactions(): bool
    {
        return $this->hasFullAccessPermission() && $this->view_mode === 'all';
    }
}
