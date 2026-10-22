@extends('layouts.app')

@section('title')
Edit hospital | UEAS
@endsection

@section('content')
<main class="management-page">
        <a class="back-link" href="{{ route('admin.hospitals.show', $hospital) }}">← Hospital details</a>
        <h1>Edit hospital</h1>
        @include('hospitals._form')
    </main>
@endsection
