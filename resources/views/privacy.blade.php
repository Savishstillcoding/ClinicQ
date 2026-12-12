@extends('layouts.app', ['title' => 'Privacy notice'])

@section('content')
    <article class="wrap reading">
        <h1 class="page-title">Privacy notice</h1>
        <p class="lead">ClinicQ follows the Data Privacy Act of 2012 (Republic Act No. 10173).</p>

        @include('partials.privacy-text')

        <p><a class="button button-secondary" href="{{ route('home') }}">Back to ClinicQ</a></p>
    </article>
@endsection
