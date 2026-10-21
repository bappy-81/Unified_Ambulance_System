<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit hospital | UEAS</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
    <main class="management-page">
        <a class="back-link" href="{{ route('admin.hospitals.show', $hospital) }}">← Hospital details</a>
        <h1>Edit hospital</h1>
        @include('hospitals._form')
    </main>
</body>
</html>
