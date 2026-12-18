<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('team_join_requests', function (Blueprint $table) {
            // комментарий капитана при отклонении (comment — это комментарий автора заявки)
            $table->string('decision_comment', 500)->nullable()->after('comment');
        });
    }

    public function down(): void
    {
        Schema::table('team_join_requests', function (Blueprint $table) {
            $table->dropColumn('decision_comment');
        });
    }
};