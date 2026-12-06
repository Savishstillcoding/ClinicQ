<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\QueueEntry;
use App\Support\ClinicQueue;
use App\Support\Notify;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use RuntimeException;

/**
 * The staff buttons. Each one changes the line through App\Support\ClinicQueue,
 * then goes back to the staff page with a short message saying what happened.
 */
class QueueController extends Controller
{
    public function checkIn(Appointment $appointment): RedirectResponse
    {
        try {
            $entry = ClinicQueue::checkIn($appointment);
        } catch (RuntimeException) {
            return $this->back()->with('error', 'That booking cannot be checked in. It may already have a number, or it is not for today.');
        }

        return $this->back()->with('status', "Checked in {$entry->name}. Their number is {$entry->label()}.");
    }

    public function walkIn(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'reason' => ['nullable', 'string', 'max:255'],
        ], [
            'name.required' => 'Please type the walk-in patient\'s name.',
        ]);

        $entry = ClinicQueue::addWalkIn($data['name'], $data['reason'] ?? null);

        return $this->back()->with('status', "Added {$entry->name} as a walk-in. Their number is {$entry->label()}.");
    }

    public function callNext(): RedirectResponse
    {
        $next = ClinicQueue::callNext();

        return $this->back()->with('status', $next
            ? "Now serving {$next->label()}: {$next->name}."
            : 'No one is waiting.');
    }

    public function skip(): RedirectResponse
    {
        $next = ClinicQueue::skip();

        return $this->back()->with('status', $next
            ? "Skipped. Now serving {$next->label()}: {$next->name}."
            : 'Skipped. No one else is waiting.');
    }

    public function recall(QueueEntry $entry): RedirectResponse
    {
        try {
            ClinicQueue::recall($entry);
        } catch (RuntimeException) {
            return $this->back()->with('error', 'Only someone skipped today can be recalled.');
        }

        return $this->back()->with('status', "{$entry->label()} {$entry->name} is back at the front of the line.");
    }

    /** Every button goes back to the staff page, after telling patients who are close. */
    private function back(): RedirectResponse
    {
        Notify::lineChanged();

        return redirect()->route('staff.dashboard');
    }
}
