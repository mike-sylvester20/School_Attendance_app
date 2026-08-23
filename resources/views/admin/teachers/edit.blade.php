@extends('layouts.app')
@section('content')<div class="container"><h1>Edit Teacher</h1><form method="POST" action="{{ route('admin.teachers.update', $teacher) }}">@csrf @method('PUT') @include('admin.teachers.form', ['submitLabel' => 'Update Teacher'])</form></div>@endsection
