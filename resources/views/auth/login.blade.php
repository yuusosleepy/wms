<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — WMS Gudang</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

    <style>
        :root {
            --primary: #4f46e5;
            --primary-dark: #3730a3;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: #0f172a;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            overflow: hidden;
        }

        .bg-grid {
            position: absolute;
            inset: 0;
            background-image:
                linear-gradient(rgba(79,70,229,.05) 1px, transparent 1px),
                linear-gradient(90deg, rgba(79,70,229,.05) 1px, transparent 1px);
            background-size: 50px 50px;
        }

        .bg-orb {
            position: absolute;
            border-radius: 50%;
            filter: blur(80px);
            opacity: .15;
        }

        .bg-orb-1 {
            width: 500px;
            height: 500px;
            background: #4f46e5;
            top: -150px;
            left: -150px;
        }

        .bg-orb-2 {
            width: 400px;
            height: 400px;
            background: #0ea5e9;
            bottom: -100px;
            right: -100px;
        }

        .login-card {
            position: relative;
            z-index: 1;
            width: 100%;
            max-width: 420px;
            margin: 20px;
            background: rgba(30,41,59,.8);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(79,70,229,.2);
            border-radius: 24px;
            padding: 40px;
            box-shadow: 0 25px 60px rgba(0,0,0,.5);
        }

        .login-header {
            text-align: center;
            margin-bottom: 36px;
        }

        .login-icon {
            width: 72px;
            height: 72px;
            background: linear-gradient(135deg, #4f46e5, #0ea5e9);
            border-radius: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 32px;
            margin: 0 auto 20px;
            box-shadow: 0 8px 24px rgba(79,70,229,.4);
            color: white;
        }

        .login-header h1 {
            font-size: 24px;
            font-weight: 800;
            background: linear-gradient(135deg, #a5b4fc, #38bdf8);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            margin-bottom: 6px;
        }

        .login-header p {
            font-size: 14px;
            color: #94a3b8;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-label {
            display: block;
            font-size: 13px;
            font-weight: 600;
            color: #e2e8f0;
            margin-bottom: 8px;
        }

        .input-wrap {
            position: relative;
        }

        .input-wrap i {
            position: absolute;
            left: 14px;
            top: 50%;
            transform: translateY(-50%);
            color: #64748b;
            font-size: 15px;
            pointer-events: none;
        }

        .form-control {
            width: 100%;
            padding: 12px 14px 12px 42px;
            background: rgba(0,0,0,.3);
            border: 1px solid #334155;
            border-radius: 10px;
            color: #e2e8f0;
            font-size: 14px;
            font-family: 'Inter', sans-serif;
            outline: none;
            transition: all .2s;
        }

        .form-control:focus {
            border-color: #4f46e5;
            box-shadow: 0 0 0 3px rgba(79,70,229,.2);
        }

        .form-control::placeholder {
            color: #475569;
        }

        .form-error {
            font-size: 12px;
            color: #f87171;
            margin-top: 6px;
        }

        .btn-login {
            width: 100%;
            padding: 13px;
            background: linear-gradient(135deg, #4f46e5, #4338ca);
            border: none;
            border-radius: 10px;
            color: #fff;
            font-size: 15px;
            font-weight: 700;
            cursor: pointer;
            font-family: 'Inter', sans-serif;
            transition: all .2s;
            box-shadow: 0 4px 16px rgba(79,70,229,.4);
        }

        .btn-login:hover {
            background: linear-gradient(135deg, #4338ca, #3730a3);
            transform: translateY(-1px);
            box-shadow: 0 8px 24px rgba(79,70,229,.5);
        }

        .remember-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 24px;
        }

        .checkbox-wrap {
            display: flex;
            align-items: center;
            gap: 8px;
            cursor: pointer;
        }

        .checkbox-wrap input {
            accent-color: #4f46e5;
            width: 15px;
            height: 15px;
            cursor: pointer;
        }

        .checkbox-wrap span {
            font-size: 13px;
            color: #94a3b8;
        }

        .demo-creds {
            margin-top: 24px;
            padding: 16px;
            background: rgba(79,70,229,.1);
            border: 1px solid rgba(79,70,229,.2);
            border-radius: 10px;
        }

        .demo-creds p {
            font-size: 12px;
            color: #94a3b8;
            margin-bottom: 8px;
            font-weight: 600;
        }

        .demo-creds .cred {
            font-size: 12px;
            color: #a5b4fc;
            margin-bottom: 4px;
        }

        .alert-danger {
            padding: 12px 16px;
            background: rgba(239,68,68,.1);
            border: 1px solid rgba(239,68,68,.3);
            border-radius: 10px;
            color: #fca5a5;
            font-size: 13px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
    </style>
</head>

<body>
    <div class="bg-grid"></div>
    <div class="bg-orb bg-orb-1"></div>
    <div class="bg-orb bg-orb-2"></div>

    <div class="login-card">

        <div class="login-header">
            <div class="login-icon">
                <i class="fas fa-warehouse"></i>
            </div>

            <h1>WMS Gudang</h1>
            <p>Sistem Manajemen Gudang</p>
        </div>

        @if($errors->any())
            <div class="alert-danger">
                <i class="fas fa-exclamation-circle"></i>
                {{ $errors->first() }}
            </div>
        @endif

        <form action="{{ route('login') }}" method="POST">
            @csrf

            <div class="form-group">
                <label class="form-label" for="email">Email</label>

                <div class="input-wrap">
                    <i class="fas fa-envelope"></i>

                    <input
                        type="email"
                        id="email"
                        name="email"
                        class="form-control"
                        placeholder="email@example.com"
                        value="{{ old('email') }}"
                        required
                        autofocus
                    >
                </div>
            </div>

            <div class="form-group">
                <label class="form-label" for="password">Password</label>

                <div class="input-wrap">
                    <i class="fas fa-lock"></i>

                    <input
                        type="password"
                        id="password"
                        name="password"
                        class="form-control"
                        placeholder="••••••••"
                        required
                    >
                </div>
            </div>

            <div class="remember-row">
                <label class="checkbox-wrap">
                    <input type="checkbox" name="remember" value="1">
                    <span>Ingat saya</span>
                </label>
            </div>

            <button type="submit" class="btn-login">
                <i class="fas fa-sign-in-alt"></i>
                Masuk ke Sistem
            </button>
        </form>

        <div class="demo-creds">
            <p><i class="fas fa-key"></i> Akun Demo:</p>

            <div class="cred">
                <strong>Super Admin:</strong> superadmin@wms.com
            </div>

            <div class="cred">
                <strong>Admin Warehouse:</strong> warehouse@wms.com
            </div>

            <div class="cred">
                <strong>Supervisor:</strong> supervisor@wms.com
            </div>

            <div class="cred" style="margin-top: 8px; color: #64748b;">
                Password sesuai dengan yang telah dibuat.
            </div>
        </div>

    </div>
</body>
</html>