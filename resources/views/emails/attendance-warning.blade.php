<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Attendance warning</title>
</head>
<body>
    <h2>Attendance warning</h2>
    <p>Hello {{ $student->user->name ?? 'Student' }},</p>
    <p>Your absence count for {{ $subjectName }} is {{ $absenceCount }}.</p>
    <p>Please contact your instructor if you need support.</p>
</body>
</html>
