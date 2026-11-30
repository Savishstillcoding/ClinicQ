@extends('layouts.app', ['title' => 'Privacy notice'])

@section('content')
    <article class="wrap reading">
        <h1 class="page-title">Privacy notice</h1>
        <p class="lead">ClinicQ follows the Data Privacy Act of 2012 (Republic Act No. 10173).</p>

        <h2>What we collect</h2>
        <ul>
            <li>Your name, mobile number, and email address.</li>
            <li>Your appointments: date, time, and the description of how you feel that you write when booking.</li>
            <li>Your queue numbers and their status for each day.</li>
            <li>If you connect Telegram, your Telegram chat ID, so we can send you notifications.</li>
        </ul>

        <h2>Why we collect it</h2>
        <p>Only to book your consultation, manage the clinic's line, and notify you about your appointment.
           Your description helps the nurse and doctor prepare before you are called.</p>

        <h2>Who can see it</h2>
        <p>Only the clinic's staff. The public Now Serving board shows queue numbers only, never names.
           We do not sell or share your data outside the clinic.</p>

        <h2>Your rights</h2>
        <p>You can ask the clinic to show, correct, or delete your personal data.</p>

        <p><a class="button button-secondary" href="{{ route('home') }}">Back to ClinicQ</a></p>
    </article>
@endsection
