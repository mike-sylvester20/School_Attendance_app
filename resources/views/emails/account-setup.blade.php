<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Set up your AttendanceHub account</title>
</head>
<body>
    <h2>Set up your AttendanceHub account</h2>
    <p>Hello {{ $user->first_name }},</p>
    <p>Your AttendanceHub account is ready. Use the link below to choose your password:</p>
    <p><a href="{{ $url }}">Set up your account</a></p>
    <p>This link will expire in 60 minutes.</p>
</body>
</html>