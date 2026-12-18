<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('team_memberships', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->constrained()->restrictOnDelete()->cascadeOnUpdate();
            $table->foreignId('user_id')->constrained()->restrictOnDelete()->cascadeOnUpdate();
            $table->dateTime('joined_at');
            $table->dateTime('left_at')->nullable();
            $table->string('end_reason', 32)->nullable();
            $table->timestamps();

            // Не более одного активного членства у пользователя
            $table->unsignedBigInteger('active_user_id')->nullable()
                ->virtualAs('IF(left_at IS NULL, user_id, NULL)');
            $table->unique('active_user_id');

            $table->index(['team_id', 'left_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('team_memberships');
    }
};
