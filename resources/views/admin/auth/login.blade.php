<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — Unity Saving Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        body { background: linear-gradient(135deg, #1e1b4b 0%, #312e81 50%, #4f46e5 100%); min-height: 100vh; display: flex; align-items: center; justify-content: center; }
        .login-card { background: #fff; border-radius: 24px; padding: 3rem; width: 100%; max-width: 420px; box-shadow: 0 25px 50px rgba(0,0,0,0.25); }
        .login-card .brand { text-align: center; margin-bottom: 2rem; }
        .login-card .brand i { font-size: 3rem; color: #4f46e5; }
        .login-card .brand h3 { font-weight: 700; color: #1e293b; margin-top: 0.5rem; }
        .form-control { border-radius: 12px; padding: 0.75rem 1rem; border: 2px solid #e2e8f0; }
        .form-control:focus { border-color: #4f46e5; box-shadow: 0 0 0 3px rgba(79,70,229,0.1); }
        .btn-login { background: linear-gradient(135deg, #4f46e5, #6366f1); border: none; border-radius: 12px; padding: 0.75rem; font-weight: 600; font-size: 1rem; }
        .btn-login:hover { background: linear-gradient(135deg, #4338ca, #4f46e5); }
    </style>
</head>
<body>
    <div class="login-card">
        <div class="brand">
            <i class="bi bi-safe2"></i>
            <h3>Unity Saving</h3>
            <p class="text-muted">Admin Panel Login</p>
        </div>

        @if($errors->any())
            <div class="alert alert-danger">
                @foreach($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
        @endif

        <form method="POST" action="{{ route('admin.login') }}">
            @csrf
            <div class="mb-3">
                <label class="form-label fw-semibold">Phone Number</label>
                <input type="text" class="form-control" name="phone" value="{{ old('phone') }}" placeholder="01XXXXXXXXX" required autofocus>
            </div>
            <div class="mb-4">
                <label class="form-label fw-semibold">Password</label>
                <input type="password" class="form-control" name="password" placeholder="••••••" required>
            </div>
            <button type="submit" class="btn btn-primary btn-login w-100">
                <i class="bi bi-box-arrow-in-right"></i> Sign In
            </button>
        </form>
    </div>
</body>
</html>
