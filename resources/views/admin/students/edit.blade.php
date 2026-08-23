@extends('layouts.app')
@section('content')<div class="container"><h1>Edit Student</h1><form method="POST" action="{{ route('admin.students.update', $student) }}">@csrf @method('PUT') @include('admin.students.form', ['submitLabel' => 'Update Student'])</form></div>@endsection
