<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot password · AttendanceHub</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="login-page">
    <main class="login-shell"><section class="login-card" aria-labelledby="forgot-password-heading"><x-flash-messages /><div class="login-card__mark">AH</div><p class="eyebrow">AttendanceHub</p><h1 id="forgot-password-heading">Reset your password</h1><p class="text-muted">Enter your email and we will send you a reset link.</p>
        <form method="POST" action="{{ route('password.email') }}" novalidate>@csrf
            <div class="mb-4"><label for="email" class="form-label">Email address</label><input id="email" type="email" name="email" value="{{ old('email') }}" class="form-control @error('email') is-invalid @enderror" required autofocus autocomplete="email">@error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
            <button type="submit" class="btn btn-primary w-100">Email reset link</button>
        </form>
        <div class="text-center mt-4"><a class="login-muted-link" href="{{ route('login') }}">Back to sign in</a></div>
    </section></main>
</body>
</html>
