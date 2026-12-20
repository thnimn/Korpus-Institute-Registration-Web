<?php
session_start();

if (isset($_SESSION['role']) && in_array($_SESSION['role'], ['panitia', 'peserta'], true)) {
    header("Location: index.php");
    exit;
}

include 'db.php';

function verify_user_password($input_password, $stored_password) {
    if ($stored_password === null || $stored_password === '') {
        return false;
    }
    if (password_verify($input_password, $stored_password)) {
        return true;
    }
    return hash_equals((string) $stored_password, (string) $input_password);
}

$selected_role = $_POST['login_role'] ?? ($_GET['role'] ?? '');
if (!in_array($selected_role, ['peserta', 'panitia'], true)) {
    $selected_role = '';
}

$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($selected_role === '') {
        $error = "Silakan pilih login sebagai Peserta atau Panitia terlebih dahulu.";
    } elseif ($username === '' || $password === '') {
        $error = "Username dan password wajib diisi.";
    } else {
        $authenticated = false;

        if ($selected_role === 'panitia') {
            $res_panitia = pg_query_params(
                $conn,
                "SELECT Panitia_ID, Nama_Panitia, Username, Password FROM Panitia WHERE Username = $1 LIMIT 1",
                [$username]
            );
            if ($res_panitia && ($panitia = pg_fetch_assoc($res_panitia))) {
                if (verify_user_password($password, $panitia['password'])) {
                    session_regenerate_id(true);
                    $_SESSION['user_id']    = (int) $panitia['panitia_id'];
                    $_SESSION['panitia_id'] = (int) $panitia['panitia_id'];
                    $_SESSION['peserta_id'] = null;
                    $_SESSION['username']   = $panitia['username'];
                    $_SESSION['nama']       = $panitia['nama_panitia'];
                    $_SESSION['role']       = 'panitia';
                    $authenticated = true;
                }
            }
        } elseif ($selected_role === 'peserta') {
            $res_peserta = pg_query_params(
                $conn,
                "SELECT Peserta_ID, Nama_Peserta, Username, Password FROM Peserta WHERE Username = $1 LIMIT 1",
                [$username]
            );
            if ($res_peserta && ($peserta = pg_fetch_assoc($res_peserta))) {
                if (verify_user_password($password, $peserta['password'])) {
                    session_regenerate_id(true);
                    $_SESSION['user_id']    = (int) $peserta['peserta_id'];
                    $_SESSION['peserta_id'] = (int) $peserta['peserta_id'];
                    $_SESSION['panitia_id'] = null;
                    $_SESSION['username']   = $peserta['username'];
                    $_SESSION['nama']       = $peserta['nama_peserta'];
                    $_SESSION['role']       = 'peserta';
                    $authenticated = true;
                }
            }
        }

        if ($authenticated) {
            header("Location: index.php");
            exit;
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
        .register-link-wrap {
            margin-top: 18px;
            text-align: center;
            font-size: 13px;
            color: var(--text-muted);
        }
        .register-link {
            color: var(--primary);
            font-weight: 700;
            text-decoration: none;
        }
        .register-link:hover { text-decoration: underline; }
        .role-choice-list {
            display: flex;
            flex-direction: column;
            gap: 14px;
            margin-top: 8px;
        }
        .role-choice-btn {
            display: block;
            text-decoration: none;
            padding: 16px 18px;
            border-radius: 16px;
            background: var(--bg);
            color: var(--text);
            box-shadow: 6px 6px 12px var(--shadow-dark), -6px -6px 12px var(--shadow-light);
            transition: transform 0.15s ease, background 0.15s ease;
        }
        .role-choice-btn:hover {
            background: var(--surface-hover);
            transform: translateY(-2px);
        }
        .role-choice-btn strong {
            display: block;
            font-size: 15px;
            margin: 0;
            color: var(--primary);
            text-align: center;
        }
        .back-role-link {
            display: inline-block;
            margin-bottom: 14px;
            font-size: 13px;
            font-weight: 700;
            color: var(--text-muted);
            text-decoration: none;
        }
        .back-role-link:hover {
            color: var(--primary);
            text-decoration: underline;
        }
    </style>
</head>
<body>

<div class="theme-wrap">
    <button type="button" class="theme-toggle" id="themeToggle" onclick="toggleTheme()">🌙 Dark Mode</button>
</div>

<div class="login-card">
    <?php if ($selected_role === ''): ?>
        <h2>Korpus Institute 2026</h2>
        <p class="subtitle">Pilih jenis akun untuk masuk ke sistem pendaftaran &amp; pembayaran.</p>

        <div class="role-choice-list">
            <a href="login.php?role=peserta" class="role-choice-btn">
                <strong>Login sebagai Peserta</strong>
            </a>
            <a href="login.php?role=panitia" class="role-choice-btn">
                <strong>Login sebagai Panitia</strong>
            </a>
        </div>
    <?php else: ?>
        <a href="login.php" class="back-role-link">&larr; Kembali pilih peran</a>
        <h2>Login <?= $selected_role === 'panitia' ? 'Panitia' : 'Peserta' ?></h2>
        <p class="subtitle">
            <?= $selected_role === 'panitia'
                ? 'Masuk dengan akun panitia untuk mengelola data pendaftar.'
                : 'Masuk dengan akun peserta Anda untuk melihat detail pendaftaran.' ?>
        </p>

        <?php if (!empty($error)): ?>
            <div class="alert-error"><b>Gagal:</b> <?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST" action="login.php?role=<?= htmlspecialchars($selected_role) ?>" autocomplete="off">
            <input type="hidden" name="login_role" value="<?= htmlspecialchars($selected_role) ?>">

            <label for="username">Username</label>
            <input type="text" id="username" name="username" placeholder="Masukkan username" value="<?= htmlspecialchars($_POST['username'] ?? '') ?>" autocomplete="off" required autofocus>

            <label for="password">Password</label>
            <input type="password" id="password" name="password" placeholder="Masukkan password" autocomplete="new-password" required>

            <button type="submit" name="login" class="btn-login">Masuk</button>
        </form>

        <?php if ($selected_role === 'peserta'): ?>
        <div class="register-link-wrap">
            Belum memiliki akun?
            <a href="index.php?mode=daftar" class="register-link">Buat Akun &amp; Daftar Peserta</a>
        </div>
        <?php endif; ?>
    <?php endif; ?>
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
