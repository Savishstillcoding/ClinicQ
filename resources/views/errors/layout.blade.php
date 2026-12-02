{{--
    Error pages. Kept standalone on purpose: no log-in check, no session, no database,
    so the page still shows when the error IS the database or the session.
--}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#00843d">
    <meta name="robots" content="noindex">
    <title>@yield('title') · ClinicQ</title>
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <link rel="stylesheet" href="/css/app.css?v=17">
</head>
<body>
    <header class="masthead">
        <div class="wrap masthead-row">
            <a class="brand" href="/">
                <span class="brand-name">ClinicQ</span>
                <span class="brand-sub">Outpatient check-ups</span>
            </a>
        </div>
    </header>

    <main id="main" class="wrap error-page">
        <p class="error-code" aria-hidden="true">@yield('code')</p>
        <h1 class="page-title">@yield('title')</h1>
        <p class="lead">@yield('message')</p>
        <p class="error-actions">
            @hasSection('action')
                @yield('action')
            @else
                <a class="button button-primary button-large" href="/">Go to the home page</a>
            @endif
        </p>
        <p class="fine-print">If this keeps happening, please tell the front desk.</p>
    </main>
</body>
</html>
