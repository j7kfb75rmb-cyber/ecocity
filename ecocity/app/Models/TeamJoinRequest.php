<?php

namespace App\Models;

use App\Enums\JoinRequestStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TeamJoinRequest extends Model
{
    // status, decided_at, decided_by, decision_comment — только через сервис
    protected $fillable = ['team_id', 'user_id', 'comment'];

    protected function casts(): array
    {
        return ['status' => JoinRequestStatus::class, 'decided_at' => 'datetime'];
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}