@if (session('success'))
    <div class="app-flash app-flash-success" role="status">{{ session('success') }}</div>
@endif

@if (session('status'))
    <div class="app-flash app-flash-info" role="status">{{ session('status') }}</div>
@endif

@if ($errors->any())
    <div class="app-flash app-flash-error" role="alert">
        <p>{{ __('Please correct the following:') }}</p>
        <ul>
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif
