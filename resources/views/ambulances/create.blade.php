<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add ambulance | UEAS</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
    <main class="management-page">
        <a class="back-link" href="{{ route('admin.ambulances.index') }}">← Ambulances</a>
        <h1>Add ambulance</h1>
        @include('ambulances._form')
    </main>
</body>
</html>
