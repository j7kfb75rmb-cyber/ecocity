<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TeamInvite extends Model
{
    protected $fillable = ['team_id', 'created_by', 'token_hash', 'expires_at', 'max_uses'];

    protected $hidden = ['token_hash'];

    protected function casts(): array
    {
        return ['expires_at' => 'datetime', 'revoked_at' => 'datetime'];
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    public function isActive(): bool
    {
        return $this->revoked_at === null
            && $this->expires_at->isFuture()
            && $this->uses_count < $this->max_uses;
    }

    public function statusLabel(): string
    {
        return match (true) {
            $this->revoked_at !== null => 'Отозвано',
            $this->expires_at->isPast() => 'Срок истёк',
            $this->uses_count >= $this->max_uses => 'Исчерпано',
            default => 'Действует',
        };
    }
}