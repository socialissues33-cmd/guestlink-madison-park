<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, HasRoles;

    protected $fillable = [
        'name',
        'username',
        'email',
        'password',
        'department',
        'is_active',
        'theme_preference',
        'bot_auto_reply_enabled',
        'sidebar_collapsed',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at'      => 'datetime',
            'password'               => 'hashed',
            'is_active'              => 'boolean',
            'bot_auto_reply_enabled' => 'boolean',
            'sidebar_collapsed'      => 'boolean',
        ];
    }

    /**
     * Determine whether the Madi AI Live Chat auto-reply bot should default to ON
     * for incoming guest requests & messages, based on Front Desk / Admin configuration.
     */
    public static function isBotAutoReplyDefaultEnabled(): bool
    {
        $cached = \Illuminate\Support\Facades\Cache::get('guestlink_hotel_bot_auto_reply');
        if (is_bool($cached)) {
            return $cached;
        }

        return !static::where('is_active', true)
            ->where('bot_auto_reply_enabled', false)
            ->whereHas('roles', function ($q) {
                $q->whereIn('name', ['front_desk', 'admin', 'owner']);
            })
            ->exists();
    }

    public function hasFrontOfficeAccess(): bool
    {
        return !$this->roles()->exists() || $this->hasAnyRole(['admin', 'owner', 'front_desk']);
    }

    public function isRestaurantOnly(): bool
    {
        return $this->roles()->exists()
            && $this->hasRole('restaurant')
            && !$this->hasAnyRole(['admin', 'owner', 'front_desk', 'maintenance', 'maintenance_supervisor', 'housekeeping']);
    }

    public function isMaintenanceOnly(): bool
    {
        return $this->roles()->exists()
            && $this->hasAnyRole(['maintenance', 'maintenance_supervisor'])
            && !$this->hasAnyRole(['admin', 'owner', 'front_desk', 'housekeeping', 'restaurant']);
    }

    public function isHousekeepingOnly(): bool
    {
        return $this->roles()->exists()
            && $this->hasRole('housekeeping')
            && !$this->hasAnyRole(['admin', 'owner', 'front_desk', 'maintenance', 'maintenance_supervisor', 'restaurant']);
    }

    public function isScopedNonFrontOffice(): bool
    {
        return $this->roles()->exists()
            && !$this->hasAnyRole(['admin', 'owner', 'front_desk'])
            && $this->hasAnyRole(['maintenance', 'maintenance_supervisor', 'housekeeping']);
    }

    public function canAccessServiceRequest(ServiceRequest $sr): bool
    {
        if ($this->hasFrontOfficeAccess()) {
            return true;
        }
        if ($this->isRestaurantOnly()) {
            return false;
        }
        if ((int) $sr->assigned_to === (int) $this->id) {
            return true;
        }
        $dept = (string) ($sr->department ?? '');
        if ($this->hasAnyRole(['maintenance', 'maintenance_supervisor'])) {
            if ($sr->type === 'maintenance' || in_array($dept, ['Maintenance', 'Engineering'], true)) {
                return true;
            }
        }
        if ($this->hasRole('housekeeping') && $dept === 'Housekeeping') {
            return true;
        }

        return false;
    }
}
