<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign in · AttendanceHub</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="login-page">
    <main class="login-shell"><section class="login-card" aria-labelledby="login-heading"><x-flash-messages /><div class="login-card__mark">AH</div><p class="eyebrow">AttendanceHub</p><h1 id="login-heading">Welcome back</h1><p class="text-muted">Sign in to continue to your workspace.</p>
        <form method="POST" action="{{ route('login') }}" novalidate>@csrf
            <div class="mb-3"><label for="email" class="form-label">Email address</label><input id="email" type="email" name="email" value="{{ old('email') }}" class="form-control @error('email') is-invalid @enderror" required autofocus autocomplete="email">@error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
            <div class="mb-3"><label for="password" class="form-label">Password</label><div class="input-group"><input id="password" type="password" name="password" class="form-control @error('password') is-invalid @enderror" required autocomplete="current-password"><button type="button" class="btn btn-outline-secondary" data-password-toggle="password" aria-label="Show password">Show</button></div>@error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror<div class="text-end mt-2"><a class="login-muted-link" href="{{ route('password.request') }}">Forgot password?</a></div></div>
            <div class="form-check mb-4"><input class="form-check-input" type="checkbox" id="remember" name="remember" value="1"><label class="form-check-label" for="remember">Remember me</label></div>
            <button type="submit" class="btn btn-primary w-100">Sign in</button>
        </form>
    </section></main>
</body>
</html>
