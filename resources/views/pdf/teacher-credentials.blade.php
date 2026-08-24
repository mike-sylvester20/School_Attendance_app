<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>QR Attend Teacher Credentials</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; color: #1f2937; }
        .document { width: 680px; margin: 40px auto; }
        h1 { color: #1d4ed8; font-size: 24px; }
        .row { border-bottom: 1px solid #d1d5db; padding: 12px 0; }
        .label { display: inline-block; width: 150px; font-weight: bold; }
    </style>
</head>
<body>
    <div class="document">
        <h1>QR Attend Teacher Credentials</h1>
        <div class="row"><span class="label">Name</span>{{ $teacher->user->first_name }} {{ $teacher->user->last_name }}</div>
        <div class="row"><span class="label">Email</span>{{ $teacher->user->email }}</div>
        <div class="row"><span class="label">Password</span>{{ $password }}</div>
    </div>
</body>
</html>