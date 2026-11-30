@extends('layouts.app', ['title' => 'Staff'])

@section('content')
    <div class="wrap staff">
        <header class="staff-head">
            <div class="tearoff" aria-hidden="true">
                <span class="tearoff-weekday @if (now()->isSunday()) is-sunday @endif">{{ now()->format('l') }}</span>
                <span class="tearoff-day">{{ now()->day }}</span>
                <span class="tearoff-month">{{ now()->format('F Y') }}</span>
            </div>
            <div>
                <h1 class="page-title">Today's line</h1>
                <p class="lead">{{ now()->format('l, F j, Y') }}</p>
            </div>
        </header>

        <dl class="counts">
            <div><dt>Waiting</dt><dd>0</dd></div>
            <div><dt>Skipped</dt><dd>0</dd></div>
            <div><dt>Done</dt><dd>0</dd></div>
            <div><dt>Total today</dt><dd>0</dd></div>
        </dl>

        <div class="staff-grid">
            <section class="serving" aria-labelledby="serving-heading">
                <h2 id="serving-heading" class="section-heading">Now serving</h2>
                <p class="serving-number is-empty">None yet</p>
                <p class="serving-name">No one has been called yet.</p>
                <div class="serving-actions">
                    <button type="button" class="button button-primary button-large" disabled>Call next</button>
                    <button type="button" class="button button-secondary button-large" disabled>Skip</button>
                </div>
                <p class="fine-print">Not available yet. The live queue opens in the next update.</p>
            </section>

            <section aria-labelledby="line-heading">
                <h2 id="line-heading" class="section-heading">Waiting list</h2>
                <table class="ledger">
                    <thead>
                        <tr>
                            <th scope="col">No.</th>
                            <th scope="col">Patient</th>
                            <th scope="col">Booked</th>
                            <th scope="col">How they feel</th>
                            <th scope="col">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td colspan="5" class="ledger-empty">No one is in line yet. Patients appear here when they check in.</td>
                        </tr>
                    </tbody>
                </table>
            </section>
        </div>
    </div>
@endsection
