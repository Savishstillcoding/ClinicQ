@if ($errors->any())
    <div class="notice notice-error" role="alert" tabindex="-1" id="form-errors">
        <p><strong>Please fix {{ $errors->count() === 1 ? 'this' : 'these '.$errors->count().' things' }}:</strong></p>
        <ul>
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif
