@extends('layouts.app')
@section('content')
<div class="container"><h1>Create Student</h1><p class="text-muted">A password setup link will be sent to the new account.</p><form method="POST" action="{{ route('admin.students.store') }}">@csrf @include('admin.students.form', ['student' => null, 'submitLabel' => 'Create Student'])</form></div>
@endsection
