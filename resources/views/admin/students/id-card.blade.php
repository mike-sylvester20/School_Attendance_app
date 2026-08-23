<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>{{ $student->user->first_name }} {{ $student->user->last_name }} - ID Card</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            background: #f4f6fb;
            color: #1f2937;
        }
        .card {
            width: 330px;
            margin: 40px auto;
            background: #ffffff;
            border: 1px solid #dfe7f5;
            border-radius: 18px;
            box-shadow: 0 10px 30px rgba(15, 23, 42, 0.08);
            overflow: hidden;
        }
        .header {
            background: linear-gradient(135deg, #1d4ed8, #2563eb);
            color: white;
            padding: 18px 20px;
            text-align: center;
        }
        .header h2 {
            margin: 0;
            font-size: 24px;
            letter-spacing: 0.04em;
        }
        .body {
            padding: 18px 20px 10px;
            text-align: center;
        }
        .qr {
            width: 180px;
            height: 180px;
            padding: 10px;
            margin: 0 auto 12px;
            background: white;
            border: 1px solid #dfe7f5;
            border-radius: 12px;
        }
        .qr img {
            width: 100%;
            height: 100%;
            display: block;
        }
        .name {
            font-size: 22px;
            font-weight: bold;
            margin-bottom: 6px;
        }
        .meta {
            font-size: 13px;
            color: #475569;
            margin-bottom: 4px;
        }
        .footer {
            padding: 12px 20px 18px;
            text-align: center;
            font-size: 12px;
            color: #475569;
            border-top: 1px solid #edf2f7;
        }
    </style>
</head>
<body>
    <div class="card">
        <div class="header">
            <h2>Student ID</h2>
        </div>
        <div class="body">
            <div class="qr">
                <img src="{{ $qrCodeDataUri }}" alt="QR code for student">
            </div>
            <div class="name">{{ $student->user->first_name }} {{ $student->user->last_name }}</div>
            <div class="meta">Student No: {{ $student->student_number }}</div>
            <div class="meta">Course: {{ $student->course->name }}</div>
            <div class="meta">Faculty: {{ $student->course->faculty->name }}</div>
            <div class="meta">Status: {{ $student->user->status->label() }}</div>
        </div>
        <div class="footer">
            Scan the QR code to identify this student.
        </div>
    </div>
</body>
</html>
