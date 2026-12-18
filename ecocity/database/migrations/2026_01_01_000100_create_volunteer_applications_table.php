<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('volunteer_applications', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('email');
            $table->string('phone', 12);
            $table->string('participation_format', 16);
            $table->string('team_name', 50)->nullable();
            $table->foreignId('direction_id')->constrained('activity_directions')->restrictOnDelete()->cascadeOnUpdate();
            $table->json('convenient_times');
            $table->text('comment')->nullable();
            $table->string('status', 16)->default('pending');
            $table->string('reject_reason', 1000)->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete()->cascadeOnUpdate();
            $table->dateTime('reviewed_at')->nullable();
            // пользователь, созданный из заявки
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete()->cascadeOnUpdate();
            $table->string('ip_address', 45)->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at']);
            $table->index('email');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('volunteer_applications');
    }
};
