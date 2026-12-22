<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Masuk — SNAPRINT Kontrol Budget Pembelian Bahan</title>
  <link rel="icon" type="image/png" href="{{ asset('images/logo-snaprint.png') }}" />
  <style>
    :root {
      --bg-page: #eef2f6;
      --surface: #ffffff;
      --border: #e2e8f0;
      --border-strong: #cbd5e1;
      --text-primary: #0f172a;
      --text-secondary: #475569;
      --text-muted: #64748b;
      --primary: #0b6bcb;
      --primary-dark: #0957a6;
      --danger-bg: #fef2f2;
      --danger-border: #fca5a5;
      --danger-text: #991b1b;
    }

    *, *::before, *::after { box-sizing: border-box; }

    html, body {
      margin: 0;
      padding: 0;
      min-height: 100vh;
      font-family: 'Segoe UI', -apple-system, BlinkMacSystemFont, Roboto, 'Helvetica Neue', Arial, sans-serif;
      background: radial-gradient(circle at top left, #dbeafe 0%, var(--bg-page) 48%, #e2e8f0 100%);
      color: var(--text-primary);
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 20px;
      -webkit-font-smoothing: antialiased;
    }

    .login-card {
      width: 100%;
      max-width: 420px;
      background: var(--surface);
      border: 1px solid var(--border);
      border-radius: 16px;
      box-shadow: 0 18px 40px rgba(15, 23, 42, 0.12);
      overflow: hidden;
    }

    .login-header {
      padding: 28px 28px 20px;
      text-align: center;
      border-bottom: 1px solid var(--border);
      background: linear-gradient(180deg, #ffffff 0%, #f8fafc 100%);
    }

    .login-logo {
      width: 64px;
      height: 64px;
      object-fit: contain;
      display: block;
      margin: 0 auto 12px;
    }

    .login-header h1 {
      margin: 0;
      font-size: 19px;
      font-weight: 800;
      color: var(--text-primary);
      letter-spacing: -0.2px;
    }

    .login-header p {
      margin: 4px 0 0;
      font-size: 12.5px;
      color: var(--text-muted);
    }

    .login-body {
      padding: 24px 28px 28px;
    }

    .error-box {
      background: var(--danger-bg);
      border: 1px solid var(--danger-border);
      color: var(--danger-text);
      border-radius: 8px;
      padding: 10px 12px;
      font-size: 13px;
      font-weight: 500;
      margin-bottom: 16px;
    }

    .form-group {
      display: flex;
      flex-direction: column;
      gap: 6px;
      margin-bottom: 16px;
    }

    .form-group label {
      font-size: 12.5px;
      font-weight: 700;
      color: var(--text-secondary);
    }

    .input-wrap {
      position: relative;
    }

    .input-control {
      width: 100%;
      padding: 10px 12px;
      border: 1px solid var(--border-strong);
      border-radius: 8px;
      font-size: 14px;
      color: var(--text-primary);
      background: #ffffff;
      outline: none;
      transition: border-color 0.15s, box-shadow 0.15s;
    }

    .input-control:focus {
      border-color: var(--primary);
      box-shadow: 0 0 0 3px rgba(11, 107, 203, 0.14);
    }

    .password-input {
      padding-right: 44px;
    }

    .toggle-pass {
      position: absolute;
      right: 8px;
      top: 50%;
      transform: translateY(-50%);
      border: none;
      background: transparent;
      color: var(--text-muted);
      cursor: pointer;
      padding: 4px 6px;
      font-size: 12px;
      font-weight: 600;
      border-radius: 4px;
    }

    .toggle-pass:hover {
      color: var(--text-primary);
      background: #f1f5f9;
    }

    .remember-row {
      display: flex;
      align-items: center;
      justify-content: space-between;
      margin-bottom: 18px;
      font-size: 13px;
      color: var(--text-secondary);
    }

    .remember-label {
      display: inline-flex;
      align-items: center;
      gap: 7px;
      cursor: pointer;
      user-select: none;
    }

    .btn-submit {
      width: 100%;
      padding: 11px 16px;
      border: none;
      border-radius: 8px;
      background: linear-gradient(180deg, #0b6bcb 0%, #07529e 100%);
      color: #ffffff;
      font-size: 14px;
      font-weight: 700;
      cursor: pointer;
      box-shadow: 0 4px 12px rgba(11, 107, 203, 0.28);
      transition: transform 0.12s, box-shadow 0.15s;
    }

    .btn-submit:hover {
      background: linear-gradient(180deg, #095eb5 0%, #054488 100%);
      box-shadow: 0 6px 16px rgba(11, 107, 203, 0.34);
    }

    .login-footer {
      text-align: center;
      margin-top: 16px;
      font-size: 12px;
      color: var(--text-muted);
    }
  </style>
</head>
<body>
  <main class="login-card">
    <div class="login-header">
      <img src="{{ asset('images/logo-snaprint.png') }}" alt="Logo Snaprint" class="login-logo" />
      <h1>Kontrol Budget Pembelian Bahan</h1>
      <p>SNAPRINT Digital Printing • Sistem Multi-Cabang</p>
    </div>

    <div class="login-body">
      @if ($errors->any())
        <div class="error-box" role="alert">
          {{ $errors->first() }}
        </div>
      @endif

      <form method="POST" action="{{ route('login.attempt') }}">
        @csrf
        <div class="form-group">
          <label for="username">Username</label>
          <input
            type="text"
            id="username"
            name="username"
            class="input-control"
            value="{{ old('username') }}"
            placeholder="Masukkan username cabang atau superadmin"
            autocomplete="username"
            required
            autofocus
          />
        </div>

        <div class="form-group">
          <label for="password">Password</label>
          <div class="input-wrap">
            <input
              type="password"
              id="password"
              name="password"
              class="input-control password-input"
              placeholder="Masukkan password"
              autocomplete="current-password"
              required
            />
            <button type="button" class="toggle-pass" id="btnTogglePass">Lihat</button>
          </div>
        </div>

        <div class="remember-row">
          <label class="remember-label">
            <input type="checkbox" name="remember" value="1" {{ old('remember') ? 'checked' : '' }} />
            Ingat sesi login
          </label>
        </div>

        <button type="submit" class="btn-submit">Masuk ke Dashboard</button>
      </form>

      <div class="login-footer">
        Hubungi Superadmin jika lupa username atau password cabang.
      </div>
    </div>
  </main>

  <script>
    document.getElementById('btnTogglePass').addEventListener('click', function () {
      const inp = document.getElementById('password');
      const isPass = inp.type === 'password';
      inp.type = isPass ? 'text' : 'password';
      this.textContent = isPass ? 'Tutup' : 'Lihat';
    });
  </script>
</body>
</html>
