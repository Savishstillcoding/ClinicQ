<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('appointments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();

            // Date and time of the check-up, in clinic time (Asia/Manila).
            $table->dateTime('starts_at');

            // What the patient wrote: "fever since Monday", "BP check". Optional.
            $table->string('reason', 255)->nullable();

            // booked, cancelled (Milestone 2 adds checked_in, serving, done, skipped).
            $table->string('status', 20)->default('booked');
            $table->timestamp('cancelled_at')->nullable();

            // The slot lock. 1 while the booking holds its time, NULL once it is cancelled.
            // The unique index below means two rows can never both hold the same time:
            // if two patients press "Book" at the same second, the database rejects the
            // second one. NULLs never clash in a unique index, so cancelled rows free the slot.
            $table->boolean('holds_slot')->nullable()->default(true);
            $table->unique(['starts_at', 'holds_slot']);

            $table->timestamps();

            $table->index(['user_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('appointments');
    }
};
