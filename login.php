<?php
session_start();

// If already logged in, redirect to dashboard
if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit();
}

require_once 'db.php';

$error   = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $error = "Please fill in all fields.";
    } else {
        $stmt = mysqli_prepare($conn, "SELECT id, full_name, email, password FROM users WHERE email = ?");
        mysqli_stmt_bind_param($stmt, "s", $email);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        if ($user = mysqli_fetch_assoc($result)) {
            if (password_verify($password, $user['password'])) {
                $_SESSION['user_id']   = $user['id'];
                $_SESSION['full_name'] = $user['full_name'];
                $_SESSION['email']     = $user['email'];
                header("Location: dashboard.php");
                exit();
            } else {
                $error = "Invalid email or password.";
            }
        } else {
            $error = "Invalid email or password.";
        }

        mysqli_stmt_close($stmt);
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login &mdash; User Management System</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <style>
        /* ── Base ─────────────────────────────────────────────── */
        *, *::before, *::after { box-sizing: border-box; }

        body {
            font-family: 'Inter', sans-serif;
            background: #eef2ff;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1.5rem;
        }

        /* ── Wrapper ──────────────────────────────────────────── */
        .auth-wrapper {
            display: flex;
            width: 100%;
            max-width: 960px;
            min-height: 580px;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 24px 64px rgba(79, 70, 229, 0.18);
        }

        /* ── Brand Panel ──────────────────────────────────────── */
        .brand-panel {
            flex: 1;
            background: linear-gradient(145deg, #4f46e5 0%, #7c3aed 55%, #a855f7 100%);
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 3rem 2.5rem;
            color: #fff;
            position: relative;
            overflow: hidden;
        }

        .brand-panel::before {
            content: '';
            position: absolute;
            width: 340px;
            height: 340px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.07);
            top: -90px;
            right: -90px;
        }

        .brand-panel::after {
            content: '';
            position: absolute;
            width: 220px;
            height: 220px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.06);
            bottom: -70px;
            left: -70px;
        }

        .brand-icon {
            width: 88px;
            height: 88px;
            background: rgba(255, 255, 255, 0.18);
            border: 2px solid rgba(255, 255, 255, 0.35);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2.2rem;
            margin-bottom: 1.75rem;
            backdrop-filter: blur(8px);
        }

        .brand-panel h1 {
            font-size: 1.65rem;
            font-weight: 700;
            margin-bottom: 0.75rem;
            text-align: center;
            line-height: 1.3;
        }

        .brand-panel p {
            font-size: 0.875rem;
            opacity: 0.82;
            text-align: center;
            line-height: 1.7;
            max-width: 240px;
        }

        .brand-features {
            margin-top: 2rem;
            list-style: none;
            padding: 0;
            width: 100%;
            max-width: 240px;
        }

        .brand-features li {
            display: flex;
            align-items: center;
            gap: 0.6rem;
            font-size: 0.82rem;
            opacity: 0.85;
            margin-bottom: 0.6rem;
        }

        .brand-features li i {
            font-size: 0.75rem;
            opacity: 0.9;
        }

        /* ── Form Panel ───────────────────────────────────────── */
        .form-panel {
            flex: 1;
            background: #fff;
            display: flex;
            flex-direction: column;
            justify-content: center;
            padding: 3rem 2.75rem;
        }

        .form-panel h2 {
            font-size: 1.5rem;
            font-weight: 700;
            color: #1e1b4b;
            margin-bottom: 0.3rem;
        }

        .form-panel .subtitle {
            font-size: 0.875rem;
            color: #6b7280;
            margin-bottom: 2rem;
        }

        /* ── Form Controls ────────────────────────────────────── */
        .field-wrap {
            position: relative;
            margin-bottom: 1.25rem;
        }

        .field-wrap .field-icon {
            position: absolute;
            left: 1rem;
            top: 50%;
            transform: translateY(-50%);
            color: #a5b4fc;
            font-size: 0.875rem;
            pointer-events: none;
            z-index: 5;
        }

        .field-wrap input {
            padding-left: 2.75rem;
            padding-right: 2.75rem;
            border-radius: 10px;
            border: 1.5px solid #e5e7eb;
            height: 48px;
            font-size: 0.9rem;
            transition: border-color 0.2s, box-shadow 0.2s;
            color: #111827;
        }

        .field-wrap input::placeholder { color: #9ca3af; }

        .field-wrap input:focus {
            border-color: #6366f1;
            box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.12);
            outline: none;
        }

        .toggle-pw {
            position: absolute;
            right: 1rem;
            top: 50%;
            transform: translateY(-50%);
            cursor: pointer;
            color: #9ca3af;
            z-index: 5;
            font-size: 0.875rem;
            transition: color 0.2s;
        }

        .toggle-pw:hover { color: #6366f1; }

        .form-label {
            font-size: 0.8rem;
            font-weight: 600;
            color: #374151;
            margin-bottom: 0.4rem;
            letter-spacing: 0.02em;
            text-transform: uppercase;
        }

        /* ── Button ───────────────────────────────────────────── */
        .btn-login {
            height: 48px;
            border-radius: 10px;
            background: linear-gradient(135deg, #4f46e5, #7c3aed);
            border: none;
            font-size: 0.9rem;
            font-weight: 600;
            letter-spacing: 0.03em;
            color: #fff !important;
            transition: transform 0.15s, box-shadow 0.15s, opacity 0.15s;
            box-shadow: 0 4px 15px rgba(99, 102, 241, 0.35);
        }

        .btn-login:hover {
            opacity: 0.91;
            transform: translateY(-1px);
            box-shadow: 0 6px 22px rgba(99, 102, 241, 0.45);
        }

        .btn-login:active { transform: translateY(0); }

        /* ── Alerts ───────────────────────────────────────────── */
        .alert {
            border-radius: 10px;
            font-size: 0.875rem;
            border: none;
            padding: 0.75rem 1rem;
        }

        .alert-danger  { background: #fef2f2; color: #b91c1c; }
        .alert-success { background: #f0fdf4; color: #15803d; }

        /* ── Divider ──────────────────────────────────────────── */
        .divider {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            color: #d1d5db;
            font-size: 0.8rem;
            margin: 1.5rem 0;
        }

        .divider::before,
        .divider::after {
            content: '';
            flex: 1;
            height: 1px;
            background: #e5e7eb;
        }

        /* ── Responsive ───────────────────────────────────────── */
        @media (max-width: 640px) {
            .brand-panel  { display: none; }
            .form-panel   { padding: 2.5rem 1.75rem; border-radius: 20px; }
            .auth-wrapper { border-radius: 20px; min-height: unset; }
        }
    </style>
</head>
<body>

    <div class="auth-wrapper">

        <!-- ── Brand Panel ───────────────────────────────────── -->
        <div class="brand-panel">
            <div class="brand-icon">
                <i class="fa-solid fa-users-gear"></i>
            </div>
            <h1>User Management System</h1>
            <p>A secure and modern platform to manage your users efficiently.</p>

            <ul class="brand-features">
                <li><i class="fa-solid fa-check-circle"></i> Secure user authentication</li>
                <li><i class="fa-solid fa-check-circle"></i> Full CRUD operations</li>
                <li><i class="fa-solid fa-check-circle"></i> Real-time data management</li>
                <li><i class="fa-solid fa-check-circle"></i> Responsive interface</li>
            </ul>
        </div>

        <!-- ── Form Panel ────────────────────────────────────── -->
        <div class="form-panel">
            <h2>Welcome back <span>&#128075;</span></h2>
            <p class="subtitle">Sign in to your account to access the dashboard.</p>

            <?php if ($error): ?>
                <div class="alert alert-danger d-flex align-items-center gap-2" role="alert">
                    <i class="fa-solid fa-circle-exclamation fa-sm"></i>
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="alert alert-success d-flex align-items-center gap-2" role="alert">
                    <i class="fa-solid fa-circle-check fa-sm"></i>
                    <?php echo htmlspecialchars($success); ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="" novalidate>

                <!-- Email -->
                <div class="mb-1">
                    <label for="email" class="form-label">Email Address</label>
                </div>
                <div class="field-wrap mb-4">
                    <i class="fa-solid fa-envelope field-icon"></i>
                    <input
                        type="email"
                        class="form-control"
                        id="email"
                        name="email"
                        placeholder="you@example.com"
                        autocomplete="email"
                        value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>"
                        required
                    >
                </div>

                <!-- Password -->
                <div class="mb-1">
                    <label for="password" class="form-label">Password</label>
                </div>
                <div class="field-wrap mb-4">
                    <i class="fa-solid fa-lock field-icon"></i>
                    <input
                        type="password"
                        class="form-control"
                        id="password"
                        name="password"
                        placeholder="Enter your password"
                        autocomplete="current-password"
                        required
                    >
                    <span class="toggle-pw" id="togglePw" title="Toggle password visibility">
                        <i class="fa-solid fa-eye" id="togglePwIcon"></i>
                    </span>
                </div>

                <!-- Submit -->
                <div class="d-grid mt-1">
                    <button type="submit" class="btn btn-login">
                        <i class="fa-solid fa-right-to-bracket me-2"></i>Sign In
                    </button>
                </div>

            </form>

            <p class="text-center text-muted mt-4 mb-0" style="font-size: 0.8rem;">
                &copy; <?php echo date('Y'); ?> User Management System
            </p>
        </div>

    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        // ── Toggle password visibility
        document.getElementById('togglePw').addEventListener('click', function () {
            const input = document.getElementById('password');
            const icon  = document.getElementById('togglePwIcon');

            if (input.type === 'password') {
                input.type = 'text';
                icon.classList.replace('fa-eye', 'fa-eye-slash');
            } else {
                input.type = 'password';
                icon.classList.replace('fa-eye-slash', 'fa-eye');
            }
        });
    </script>

</body>
</html>
