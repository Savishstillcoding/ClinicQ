<?php

namespace App\Models;

use App\Enums\AppointmentStatus;
use Database\Factories\AppointmentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

// user_id, status and holds_slot are NOT fillable: the patient comes from the
// logged-in user, and status only changes through cancel() (and Milestone 2's queue).
#[Fillable(['starts_at', 'reason'])]
class Appointment extends Model
{
    /** @use HasFactory<AppointmentFactory> */
    use HasFactory;

    protected $attributes = [
        'status' => 'booked',
        'holds_slot' => true,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'status' => AppointmentStatus::class,
            'holds_slot' => 'boolean',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Booked and waiting for the day: not cancelled, not yet checked in. */
    public function scopeBooked(Builder $query): void
    {
        $query->where('status', AppointmentStatus::Booked);
    }

    /**
     * Booked, for today or later. Today's booking stays "upcoming" all day,
     * so a patient who arrives late still sees it and can still be checked in.
     */
    public function scopeUpcoming(Builder $query): void
    {
        $query->booked()->where('starts_at', '>=', today());
    }

    /** The queue number this booking got at check-in, if any. */
    public function queueEntry(): HasOne
    {
        return $this->hasOne(QueueEntry::class);
    }

    /**
     * Still "booked" after its day has passed: the patient never came.
     * Worked out from the date, so nothing has to run overnight to mark it.
     * (Today's booking is not missed yet: a late patient can still be checked in.)
     */
    public function isMissed(): bool
    {
        return $this->status === AppointmentStatus::Booked && $this->starts_at->lt(today());
    }

    /** What to show people: "Missed" for a past booking nobody came to, otherwise the status. */
    public function statusLabel(): string
    {
        return $this->isMissed() ? 'Missed' : $this->status->label();
    }

    public function isCancellable(): bool
    {
        return $this->status === AppointmentStatus::Booked && $this->starts_at->isFuture();
    }

    /** Cancel and give the time back so someone else can book it. */
    public function cancel(): void
    {
        $this->forceFill([
            'status' => AppointmentStatus::Cancelled,
            'cancelled_at' => now(),
            'holds_slot' => null,
        ])->save();
    }

    /** "Tuesday, December 1 at 8:30 AM" */
    public function whenLabel(): string
    {
        return $this->starts_at->format('l, F j \a\t g:i A');
    }
}
