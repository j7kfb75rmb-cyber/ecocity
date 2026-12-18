<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('event_registrations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained()->restrictOnDelete()->cascadeOnUpdate();
            $table->foreignId('team_id')->constrained()->restrictOnDelete()->cascadeOnUpdate();
            $table->string('status', 24);
            // учитываемый размер команды (для листа ожидания и подсчёта мест)
            $table->unsignedSmallInteger('team_size');
            $table->dateTime('waitlisted_at')->nullable(); // момент постановки в очередь (FIFO)
            $table->dateTime('confirmed_at')->nullable();
            $table->dateTime('cancelled_at')->nullable();
            $table->string('cancel_reason', 1000)->nullable();
            $table->foreignId('registered_by')->nullable()->constrained('users')->nullOnDelete()->cascadeOnUpdate();
            $table->timestamps();

            // Одна действующая регистрация команды на мероприятие
            $table->unsignedTinyInteger('active_flag')->nullable()
                ->virtualAs("IF(status IN ('confirmed','waitlisted'), 1, NULL)");
            $table->unique(['event_id', 'team_id', 'active_flag'], 'uq_event_team_active');

            $table->index(['event_id', 'status']);
            $table->index(['team_id', 'status']);
            $table->index(['event_id', 'status', 'waitlisted_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('event_registrations');
    }
};
