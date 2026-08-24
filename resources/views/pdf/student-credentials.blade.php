<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>QR Attend Student Credentials</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; color: #1f2937; }
        .document { width: 680px; margin: 40px auto; }
        h1 { color: #1d4ed8; font-size: 24px; }
        .row { border-bottom: 1px solid #d1d5db; padding: 12px 0; }
        .label { display: inline-block; width: 150px; font-weight: bold; }
        .qr { margin-top: 24px; text-align: center; }
        .qr img { width: 220px; height: 220px; }
    </style>
</head>
<body>
    <div class="document">
        <h1>QR Attend Student Credentials</h1>
        <div class="row"><span class="label">Name</span>{{ $student->user->first_name }} {{ $student->user->last_name }}</div>
        <div class="row"><span class="label">Email</span>{{ $student->user->email }}</div>
        <div class="row"><span class="label">Password</span>{{ $password }}</div>
        <div class="qr"><img src="{{ $qrCodeDataUri }}" alt="Student QR code"></div>
    </div>
</body>
</html>