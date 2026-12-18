<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Состав регистрации (снимок) + отметка присутствия
        Schema::create('event_registration_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('registration_id')->constrained('event_registrations')->cascadeOnDelete()->cascadeOnUpdate();
            $table->foreignId('user_id')->constrained()->restrictOnDelete()->cascadeOnUpdate();
            $table->boolean('attended')->nullable();      // NULL = не отмечено
            $table->dateTime('attendance_marked_at')->nullable();
            $table->timestamps();

            $table->unique(['registration_id', 'user_id']);
            $table->index('user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('event_registration_members');
    }
};
