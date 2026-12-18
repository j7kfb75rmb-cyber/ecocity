<?php

namespace App\Models;

use App\Enums\UserRole;
use App\Support\Phone;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use Notifiable;

    // role, is_blocked, must_change_password никогда не заполняются из запроса
    protected $fillable = ['name', 'email', 'phone', 'password'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'role' => UserRole::class,
            'is_blocked' => 'boolean',
            'must_change_password' => 'boolean',
            'blocked_at' => 'datetime',
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === UserRole::Admin;
    }

    /** Текущее (активное) членство в команде */
    public function membership(): HasOne
    {
        return $this->hasOne(TeamMembership::class)->whereNull('left_at');
    }

    public function volunteerApplication(): HasOne
    {
        return $this->hasOne(VolunteerApplication::class)->latestOfMany();
    }

    public function getPhoneFormattedAttribute(): string
    {
        return Phone::format($this->phone);
    }
}