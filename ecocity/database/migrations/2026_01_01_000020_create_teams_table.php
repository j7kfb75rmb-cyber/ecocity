<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('teams', function (Blueprint $table) {
            $table->id();
            $table->string('name', 50);
            // название в нижнем регистре и со схлопнутыми пробелами (заполняет приложение)
            $table->string('name_normalized', 50);
            $table->text('description')->nullable();
            // ровно один капитан: капитан — это один столбец, а не строки в таблице
            $table->foreignId('captain_id')->constrained('users')->restrictOnDelete()->cascadeOnUpdate();
            $table->dateTime('disbanded_at')->nullable();
            $table->timestamps();

            // Уникальность среди нерасформированных: у расформированных ключ = NULL,
            // а NULL в UNIQUE-индексе MySQL не конфликтуют.
            $table->string('active_name_key', 50)->nullable()
                ->virtualAs('IF(disbanded_at IS NULL, name_normalized, NULL)');
            $table->unique('active_name_key');

            $table->index('name');
            $table->index('disbanded_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('teams');
    }
};
