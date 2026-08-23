@extends('layouts.app')
@section('content')<div class="container"><h1>Create Teacher</h1><p class="text-muted">A password setup link will be sent to the new account.</p><form method="POST" action="{{ route('admin.teachers.store') }}">@csrf @include('admin.teachers.form', ['teacher' => null, 'submitLabel' => 'Create Teacher'])</form></div>@endsection
