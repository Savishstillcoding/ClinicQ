<?php

namespace App\Models;

use App\Enums\QueueStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One person's place in a day's line. Created only by App\Support\ClinicQueue,
 * so nothing here is fillable: number and status are never taken from a form.
 */
class QueueEntry extends Model
{
    protected $attributes = [
        'status' => 'waiting',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'queue_date' => 'date',
            'status' => QueueStatus::class,
            'called_at' => 'datetime',
            'finished_at' => 'datetime',
            'recalled_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Appointment, $this> */
    public function appointment(): BelongsTo
    {
        return $this->belongsTo(Appointment::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scopeToday(Builder $query): void
    {
        $query->where('queue_date', today()->toDateString());
    }

    /**
     * The order people are called in: recalled patients first (earliest recall first),
     * then everyone else by number.
     */
    public function scopeInLine(Builder $query): void
    {
        $query->where('status', QueueStatus::Waiting)
            ->orderByRaw('recalled_at is null')
            ->orderBy('recalled_at')
            ->orderBy('number');
    }

    /** "007" */
    public function label(): string
    {
        return self::pad($this->number);
    }

    public static function pad(int $number): string
    {
        return str_pad((string) $number, 3, '0', STR_PAD_LEFT);
    }
}
