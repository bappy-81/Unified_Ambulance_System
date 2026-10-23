@extends('layouts.app')

@section('title')
Add hospital | UEAS
@endsection

@section('content')
<main class="management-page">
        <a class="back-link" href="{{ route('admin.hospitals.index') }}">← Hospitals</a>
        <h1>Add hospital</h1>
        @include('hospitals._form')
    </main>
@endsection
