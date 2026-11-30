<?php

namespace App\Http\Controllers;

use App\Models\QueueEntry;
use App\Support\ClinicQueue;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

/**
 * The waiting-room screen (a TV or a spare laptop): the number being served and
 * the next few. Public, so it shows numbers only, never names or reasons.
 */
class BoardController extends Controller
{
    public function show(): View
    {
        return view('board', $this->state());
    }

    /** Polled every few seconds by public/js/app.js to keep the screen current. */
    public function data(): JsonResponse
    {
        return response()->json($this->state());
    }

    /** @return array{serving: ?int, next: list<int>} */
    private function state(): array
    {
        return [
            'serving' => ClinicQueue::serving()?->number,
            'next' => ClinicQueue::line()->take(4)->map(fn (QueueEntry $e) => $e->number)->values()->all(),
        ];
    }
}
