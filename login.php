<?php
session_start();

if (isset($_SESSION['user_id'], $_SESSION['role']) && in_array($_SESSION['role'], ['admin', 'peserta'], true)) {
    header("Location: index.php");
    exit;
}

include 'db.php';

$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $error = "Username dan password wajib diisi.";
    } else {
        $res = pg_query_params(
            $conn,
            "SELECT user_id, username, password, role, peserta_id FROM users WHERE username = $1 LIMIT 1",
            [$username]
        );

        if ($res && ($user = pg_fetch_assoc($res))) {
            if (password_verify($password, $user['password']) && in_array($user['role'], ['admin', 'peserta'], true)) {
                session_regenerate_id(true);
                $_SESSION['user_id']    = (int) $user['user_id'];
                $_SESSION['username']   = $user['username'];
                $_SESSION['role']       = $user['role'];
                $_SESSION['peserta_id'] = $user['peserta_id'] !== null ? (int) $user['peserta_id'] : null;

                header("Location: index.php");
                exit;
            }
        }
        $error = "Username atau password salah.";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Login - Korpus Institute 2026</title>
    <script>
        (function() {
            if (localStorage.getItem('korpus_theme') === 'dark') {
                document.documentElement.setAttribute('data-theme', 'dark');
            }
        })();
    </script>
    <style>
        :root {
            --bg: #EAF4FB;
            --text: #04428C;
            --text-muted: rgba(4, 66, 140, 0.72);
            --placeholder: rgba(4, 66, 140, 0.55);
            --primary: #04428C;
            --primary-hover: #0550a8;
            --primary-text: #EAF4FB;
            --danger: #E33B3B;
            --shadow-dark: #c5d6e4;
            --shadow-light: #ffffff;
            --primary-shadow-dark: #022a5c;
            --primary-shadow-light: #065abc;
            --surface-hover: #dfeef9;
        }

        [data-theme="dark"] {
            --bg: #111d2e;
            --text: #EAF4FB;
            --text-muted: rgba(234, 244, 251, 0.72);
            --placeholder: rgba(234, 244, 251, 0.45);
            --primary: #2d6cdf;
            --primary-hover: #3f7ef0;
            --primary-text: #EAF4FB;
            --danger: #E33B3B;
            --shadow-dark: #08101b;
            --shadow-light: #1b2c45;
            --primary-shadow-dark: #19428f;
            --primary-shadow-light: #4185ff;
            --surface-hover: #17273d;
        }

        * { box-sizing: border-box; }
        body {
            font-family: 'SF Pro Display', 'SF Pro Text', 'SF Pro', -apple-system, 'Segoe UI', system-ui, sans-serif;
            margin: 0;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 24px;
            background: var(--bg);
            color: var(--text);
            transition: background 0.25s ease, color 0.25s ease;
        }
        .theme-wrap {
            width: 100%;
            max-width: 420px;
            display: flex;
            justify-content: flex-end;
            margin-bottom: 16px;
        }
        .theme-toggle {
            background: var(--bg);
            color: var(--text);
            padding: 9px 15px;
            border: none;
            border-radius: 14px;
            font-size: 13px;
            font-weight: 700;
            cursor: pointer;
            box-shadow: 5px 5px 10px var(--shadow-dark), -5px -5px 10px var(--shadow-light);
        }
        .theme-toggle:hover { background: var(--surface-hover); }
        .login-card {
            width: 100%;
            max-width: 420px;
            background: var(--bg);
            padding: 32px 28px;
            border-radius: 22px;
            box-shadow: 10px 10px 20px var(--shadow-dark), -10px -10px 20px var(--shadow-light);
        }
        h2 {
            margin: 0 0 6px 0;
            font-size: 22px;
            font-weight: 700;
            color: var(--text);
        }
        .subtitle {
            margin: 0 0 22px 0;
            font-size: 13px;
            color: var(--text-muted);
        }
        label {
            display: block;
            font-size: 13px;
            font-weight: 700;
            margin: 14px 0 6px;
            color: var(--text);
        }
        input {
            font-family: inherit;
            width: 100%;
            padding: 12px 15px;
            border: none;
            border-radius: 12px;
            font-size: 14px;
            background: var(--bg);
            color: var(--text);
            box-shadow: inset 4px 4px 8px var(--shadow-dark), inset -4px -4px 8px var(--shadow-light);
            transition: box-shadow 0.2s ease;
        }
        input::placeholder { color: var(--placeholder); }
        input:focus {
            outline: none;
            box-shadow: inset 4px 4px 8px var(--shadow-dark), inset -4px -4px 8px var(--shadow-light), 0 0 0 2px var(--primary);
        }
        .btn-login {
            font-family: inherit;
            width: 100%;
            margin-top: 22px;
            padding: 13px 20px;
            border: none;
            border-radius: 12px;
            font-size: 15px;
            font-weight: 700;
            cursor: pointer;
            background: var(--primary);
            color: var(--primary-text);
            box-shadow: 5px 5px 10px var(--shadow-dark), -5px -5px 10px var(--shadow-light);
            transition: transform 0.15s ease, background 0.15s ease;
        }
        .btn-login:hover {
            background: var(--primary-hover);
            transform: translateY(-1px);
        }
        .btn-login:active {
            transform: translateY(0);
            box-shadow: inset 3px 3px 6px var(--primary-shadow-dark), inset -3px -3px 6px var(--primary-shadow-light);
        }
        .alert-error {
            background: var(--bg);
            color: var(--danger);
            padding: 12px 15px;
            border-radius: 12px;
            margin-bottom: 16px;
            font-size: 13px;
            border-left: 5px solid var(--danger);
            box-shadow: 5px 5px 10px var(--shadow-dark), -5px -5px 10px var(--shadow-light);
        }
    </style>
</head>
<body>

<div class="theme-wrap">
    <button type="button" class="theme-toggle" id="themeToggle" onclick="toggleTheme()">🌙 Dark Mode</button>
</div>

<div class="login-card">
    <h2>Login Korpus Institute</h2>
    <p class="subtitle">Masuk untuk mengakses sistem pendaftaran & pembayaran.</p>

    <?php if (!empty($error)): ?>
        <div class="alert-error"><b>Gagal:</b> <?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST" action="login.php" autocomplete="off">
        <label for="username">Username</label>
        <input type="text" id="username" name="username" placeholder="Masukkan username" value="<?= htmlspecialchars($_POST['username'] ?? '') ?>" autocomplete="off" required autofocus>

        <label for="password">Password</label>
        <input type="password" id="password" name="password" placeholder="Masukkan password" autocomplete="new-password" required>

        <button type="submit" name="login" class="btn-login">Masuk</button>
    </form>
</div>

<script>
function updateThemeButton() {
    var isDark = document.documentElement.getAttribute('data-theme') === 'dark';
    var btn = document.getElementById('themeToggle');
    if (btn) {
        btn.textContent = isDark ? '☀️ Light Mode' : '🌙 Dark Mode';
    }
}

function toggleTheme() {
    var root = document.documentElement;
    if (root.getAttribute('data-theme') === 'dark') {
        root.removeAttribute('data-theme');
        localStorage.setItem('korpus_theme', 'light');
    } else {
        root.setAttribute('data-theme', 'dark');
        localStorage.setItem('korpus_theme', 'dark');
    }
    updateThemeButton();
}

updateThemeButton();
</script>

</body>
</html>
