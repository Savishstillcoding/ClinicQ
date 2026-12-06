<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Telegram notifications.
 *
 * users.telegram_link_code: the one-time code in the "Connect Telegram" link.
 * notification_log: one row per message sent. The unique `key` (for example
 * "reminder:12:2026-12-15") is what makes each message go out only once,
 * even if the daily trigger runs twice.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('telegram_link_code', 32)->nullable()->unique()->after('telegram_chat_id');
            $table->timestamp('telegram_link_expires_at')->nullable()->after('telegram_link_code');
        });

        Schema::create('notification_log', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('appointment_id')->nullable()->constrained()->nullOnDelete();
            $table->string('kind', 30);
            $table->string('key', 100)->unique();
            $table->timestamp('sent_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_log');

        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['telegram_link_code']);
            $table->dropColumn(['telegram_link_code', 'telegram_link_expires_at']);
        });
    }
};
