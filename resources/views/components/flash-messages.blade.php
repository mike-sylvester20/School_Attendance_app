@if (session('success'))
    <div class="alert alert-success" role="status">{{ session('success') }}</div>
@endif
@if (session('error'))
    <div class="alert alert-danger" role="alert">{{ session('error') }}</div>
@endif
@if (session('warning'))
    <div class="alert alert-warning" role="alert">{{ session('warning') }}</div>
@endif
@if (session('info'))
    <div class="alert alert-info" role="status">{{ session('info') }}</div>
@endif
@if (session('status'))
    <div class="alert alert-success" role="status">{{ session('status') }}</div>
@endif
@if (session('attendance_feedback'))
    <div class="alert alert-info" role="status">{{ session('attendance_feedback') }}</div>
@endif
@if ($errors->any())
    <div class="alert alert-danger" role="alert">
        <p class="mb-1">Please correct the following errors:</p>
        <ul class="mb-0">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif
