<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Set new password · AttendanceHub</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="login-page">
    <main class="login-shell"><section class="login-card" aria-labelledby="reset-password-heading"><x-flash-messages /><div class="login-card__mark">AH</div><p class="eyebrow">AttendanceHub</p><h1 id="reset-password-heading">Set a new password</h1><p class="text-muted">Choose a new password for your account.</p>
        <form method="POST" action="{{ route('password.update') }}" novalidate>@csrf
            <input type="hidden" name="token" value="{{ $token }}">
            <div class="mb-3"><label for="email" class="form-label">Email address</label><input id="email" type="email" name="email" value="{{ old('email', $email) }}" class="form-control @error('email') is-invalid @enderror" required autocomplete="email">@error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
            <div class="mb-3"><label for="password" class="form-label">New password</label><div class="input-group"><input id="password" type="password" name="password" class="form-control @error('password') is-invalid @enderror" required autocomplete="new-password"><button type="button" class="btn btn-outline-secondary" data-password-toggle="password" aria-label="Show password">Show</button></div>@error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
            <div class="mb-4"><label for="password_confirmation" class="form-label">Confirm new password</label><div class="input-group"><input id="password_confirmation" type="password" name="password_confirmation" class="form-control" required autocomplete="new-password"><button type="button" class="btn btn-outline-secondary" data-password-toggle="password_confirmation" aria-label="Show password">Show</button></div></div>
            <button type="submit" class="btn btn-primary w-100">Reset password</button>
        </form>
    </section></main>
</body>
</html>
