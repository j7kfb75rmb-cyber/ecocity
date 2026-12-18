<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('team_invites', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->constrained()->cascadeOnDelete()->cascadeOnUpdate();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete()->cascadeOnUpdate();
            $table->char('token_hash', 64)->unique(); // SHA-256, сам токен не хранится
            $table->dateTime('expires_at');
            $table->unsignedSmallInteger('max_uses');
            $table->unsignedSmallInteger('uses_count')->default(0);
            $table->dateTime('revoked_at')->nullable();
            $table->timestamps();

            $table->index(['team_id', 'revoked_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('team_invites');
    }
};
