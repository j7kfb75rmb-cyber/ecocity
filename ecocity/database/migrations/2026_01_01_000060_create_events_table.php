<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('events', function (Blueprint $table) {
            $table->id();
            $table->string('title', 150);
            $table->foreignId('direction_id')->constrained('activity_directions')->restrictOnDelete()->cascadeOnUpdate();
            $table->text('description');
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->string('address', 255);
            $table->unsignedInteger('max_participants');
            $table->dateTime('registration_starts_at');
            $table->dateTime('registration_ends_at');
            $table->string('status', 24)->default('draft');
            $table->string('cancel_reason', 1000)->nullable();
            $table->string('image_path')->nullable();
            $table->string('thumb_path')->nullable();
            // оптимистическая блокировка
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();

            $table->index('status');
            $table->index('starts_at');
            $table->index(['status', 'starts_at']);
            $table->index('registration_ends_at');
        });

        DB::statement('ALTER TABLE events ADD CONSTRAINT chk_events_max_participants CHECK (max_participants > 0)');
        DB::statement('ALTER TABLE events ADD CONSTRAINT chk_events_period CHECK (ends_at > starts_at)');
        DB::statement('ALTER TABLE events ADD CONSTRAINT chk_events_registration_period CHECK (registration_ends_at >= registration_starts_at)');
    }

    public function down(): void
    {
        Schema::dropIfExists('events');
    }
};
