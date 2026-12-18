<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Team extends Model
{
    // captain_id и disbanded_at задаются только сервисами
    protected $fillable = ['name', 'name_normalized', 'description'];

    protected function casts(): array
    {
        return ['disbanded_at' => 'datetime'];
    }

    /** Нижний регистр + схлопнутые пробелы: «Зелёный  патруль » = «зелёный патруль». */
    public static function normalizeName(string $name): string
    {
        return mb_strtolower(trim(preg_replace('/\s+/u', ' ', $name)));
    }

    public function isDisbanded(): bool
    {
        return $this->disbanded_at !== null;
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->whereNull('disbanded_at');
    }

    public function captain(): BelongsTo
    {
        return $this->belongsTo(User::class, 'captain_id');
    }

    public function memberships(): HasMany
    {
        return $this->hasMany(TeamMembership::class);
    }

    public function activeMemberships(): HasMany
    {
        return $this->hasMany(TeamMembership::class)->whereNull('left_at');
    }

    public function registrations(): HasMany
    {
        return $this->hasMany(EventRegistration::class);
    }

    public function joinRequests(): HasMany
    {
        return $this->hasMany(TeamJoinRequest::class);
    }

    public function invites(): HasMany
    {
        return $this->hasMany(TeamInvite::class);
    }
}