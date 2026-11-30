<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * One row per person in the line on a given day: their number and where they are.
     * Booked patients get a row when staff check them in; walk-ins get one when staff add them.
     */
    public function up(): void
    {
        Schema::create('queue_entries', function (Blueprint $table) {
            $table->id();
            $table->date('queue_date');

            // 1, 2, 3 ... restarting every day. The unique index stops two people
            // from ever getting the same number, even if two staff press at once.
            $table->unsignedSmallInteger('number');
            $table->unique(['queue_date', 'number']);

            // Booked patients link to their booking (once only) and their account.
            // Walk-ins have neither: just a name.
            $table->foreignId('appointment_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name', 100);
            $table->string('reason', 255)->nullable();

            // waiting, serving, done, skipped
            $table->string('status', 20)->default('waiting');
            $table->timestamp('called_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            // Set when a skipped patient is recalled: they go to the front of the line.
            $table->timestamp('recalled_at')->nullable();

            $table->timestamps();

            $table->index(['queue_date', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('queue_entries');
    }
};
