<?php
session_start();

$is_logged_in     = isset($_SESSION['role']) && in_array($_SESSION['role'], ['panitia', 'peserta'], true);
$is_register_mode = (!$is_logged_in && isset($_GET['mode']) && $_GET['mode'] === 'daftar') || (!$is_logged_in && isset($_POST['tambah']));

if (!$is_logged_in && !$is_register_mode) {
    header("Location: login.php");
    exit;
}

include 'db.php';

$is_admin = $is_logged_in && ($_SESSION['role'] === 'panitia');

$daftar_divisi             = ['Reporter', 'Marcomm', 'Ilustrator', 'Fotografer', 'Layouter'];
$daftar_status_pendaftaran = ['Terdaftar', 'Dibatalkan'];
$daftar_status_pembayaran  = ['Lunas', 'Belum Lunas', 'Menunggu Verifikasi'];

// --- 1. CREATE: Pendaftaran Peserta Baru + Akun Otomatis ---
if (isset($_POST['tambah'])) {
    if ($is_logged_in) {
        $error = "Akses ditolak: Anda sudah login dan tidak dapat membuat pendaftaran baru di sini.";
    } else {
        $nama           = trim($_POST['nama'] ?? '');
        $nim            = trim($_POST['nim'] ?? '');
        $email          = trim($_POST['email'] ?? '');
        $no_hp          = trim($_POST['no_hp'] ?? '');
        $no_hp          = ($no_hp !== '') ? $no_hp : '-';
        $pilihan_divisi = $_POST['pilihan_divisi'] ?? '';

        if ($nama === '' || $nim === '' || $email === '' || !in_array($pilihan_divisi, $daftar_divisi, true)) {
            $error = "Mohon lengkapi semua data pendaftaran dengan pilihan divisi yang valid.";
        } else {
            pg_query($conn, "BEGIN");
            try {
                // Generate Username: kata pertama nama dengan huruf awal kapital, sisanya huruf kecil
                $parts         = preg_split('/\s+/', $nama);
                $first_word    = $parts[0] ?? 'Peserta';
                $base_username = ucfirst(strtolower($first_word));
                $new_username  = $base_username;
                $suffix        = 2;

                while (true) {
                    $chk1 = pg_query_params($conn, "SELECT 1 FROM Peserta WHERE Username = $1", [$new_username]);
                    $chk2 = pg_query_params($conn, "SELECT 1 FROM Panitia WHERE Username = $1", [$new_username]);
                    if ($chk1 && pg_num_rows($chk1) === 0 && $chk2 && pg_num_rows($chk2) === 0) {
                        break;
                    }
                    $new_username = $base_username . $suffix;
                    $suffix++;
                }

                // Generate Password: NIM lengkap + huruf pertama nama dalam huruf kecil
                $raw_password = $nim . strtolower(substr($first_word, 0, 1));

                $res1 = pg_query_params(
                    $conn,
                    "INSERT INTO Peserta (Nama_Peserta, NIM, Email, No_HP, Username, Password) VALUES ($1, $2, $3, $4, $5, $6) RETURNING Peserta_ID",
                    [$nama, $nim, $email, $no_hp, $new_username, $raw_password]
                );
                if (!$res1) throw new Exception(pg_last_error($conn));
                $peserta_id = pg_fetch_result($res1, 0, 'peserta_id');

                $res2 = pg_query_params(
                    $conn,
                    "INSERT INTO Pendaftaran (Peserta_ID, Panitia_ID, Tanggal_Daftar, Pilihan_Divisi, Status_Pendaftaran) VALUES ($1, NULL, CURRENT_DATE, $2, 'Terdaftar') RETURNING Pendaftaran_ID",
                    [$peserta_id, $pilihan_divisi]
                );
                if (!$res2) throw new Exception(pg_last_error($conn));
                $pendaftaran_id = pg_fetch_result($res2, 0, 'pendaftaran_id');

                $res3 = pg_query_params(
                    $conn,
                    "INSERT INTO Pembayaran (Pendaftaran_ID, Panitia_ID, Jumlah_Bayar, Status_Pembayaran, Tanggal_Bayar) VALUES ($1, NULL, 15000.00, 'Belum Lunas', NULL)",
                    [$pendaftaran_id]
                );
                if (!$res3) throw new Exception(pg_last_error($conn));

                pg_query($conn, "COMMIT");

                // Otomatis login sebagai peserta yang baru mendaftar
                session_regenerate_id(true);
                $_SESSION['user_id']    = (int) $peserta_id;
                $_SESSION['peserta_id'] = (int) $peserta_id;
                $_SESSION['panitia_id'] = null;
                $_SESSION['username']   = $new_username;
                $_SESSION['nama']       = $nama;
                $_SESSION['role']       = 'peserta';
                $_SESSION['akun_baru']  = ['username' => $new_username, 'password' => $raw_password];

                header("Location: index.php?pesan=berhasil_tambah");
                exit;
            } catch (Exception $e) {
                pg_query($conn, "ROLLBACK");
                $error = "Gagal mendaftar: " . $e->getMessage();
            }
        }
    }
}

// --- 2A. UPDATE DATA PESERTA & PENDAFTARAN (Khusus Panitia/Admin) ---
if (isset($_POST['update_peserta'])) {
    if (!$is_admin) {
        $error = "Akses ditolak: hanya panitia/admin yang dapat mengubah data pendaftar.";
    } else {
        $peserta_id         = (int) $_POST['peserta_id'];
        $pendaftaran_id     = (int) $_POST['pendaftaran_id'];
        $nama               = trim($_POST['nama'] ?? '');
        $nim                = trim($_POST['nim'] ?? '');
        $email              = trim($_POST['email'] ?? '');
        $no_hp              = trim($_POST['no_hp'] ?? '');
        $no_hp              = ($no_hp !== '') ? $no_hp : '-';
        $pilihan_divisi     = $_POST['pilihan_divisi'] ?? '';
        $status_pendaftaran = $_POST['status_pendaftaran'] ?? 'Terdaftar';

        if (!in_array($pilihan_divisi, $daftar_divisi, true) || !in_array($status_pendaftaran, $daftar_status_pendaftaran, true)) {
            $error = "Pilihan divisi atau status pendaftaran tidak valid.";
        } else {
            pg_query($conn, "BEGIN");
            try {
                $u1 = pg_query_params(
                    $conn,
                    "UPDATE Peserta SET Nama_Peserta = $1, NIM = $2, Email = $3, No_HP = $4 WHERE Peserta_ID = $5",
                    [$nama, $nim, $email, $no_hp, $peserta_id]
                );
                if (!$u1) throw new Exception(pg_last_error($conn));

                $u2 = pg_query_params(
                    $conn,
                    "UPDATE Pendaftaran SET Pilihan_Divisi = $1, Status_Pendaftaran = $2 WHERE Pendaftaran_ID = $3",
                    [$pilihan_divisi, $status_pendaftaran, $pendaftaran_id]
                );
                if (!$u2) throw new Exception(pg_last_error($conn));

                pg_query($conn, "COMMIT");
                header("Location: index.php?pesan=berhasil_edit");
                exit;
            } catch (Exception $e) {
                pg_query($conn, "ROLLBACK");
                $error = "Gagal memperbarui data: " . $e->getMessage();
            }
        }
    }
}

// --- 2B. VERIFIKASI PELUNASAN PEMBAYARAN (Khusus Panitia/Admin) ---
if (isset($_GET['lunasi'])) {
    if (!$is_admin) {
        $error = "Akses ditolak: hanya panitia/admin yang dapat memverifikasi pelunasan.";
    } else {
        $pembayaran_id = (int) $_GET['lunasi'];
        $panitia_id    = (int) $_SESSION['panitia_id'];

        $u_lunas = pg_query_params(
            $conn,
            "UPDATE Pembayaran SET Status_Pembayaran = 'Lunas', Tanggal_Bayar = CURRENT_DATE, Panitia_ID = $1 WHERE Pembayaran_ID = $2",
            [$panitia_id, $pembayaran_id]
        );
        if ($u_lunas) {
            header("Location: index.php?pesan=berhasil_lunas");
            exit;
        } else {
            $error = "Gagal memproses pelunasan: " . pg_last_error($conn);
        }
    }
}

// --- 2C. KONFIRMASI BAYAR OLEH PESERTA (Status -> Menunggu Verifikasi) ---
if (isset($_POST['bayar_komitmen'])) {
    if (!$is_logged_in || $is_admin || empty($_SESSION['peserta_id'])) {
        $error = "Akses ditolak: hanya peserta yang dapat melakukan pembayaran ini.";
    } else {
        $peserta_id    = (int) $_SESSION['peserta_id'];
        $raw_nominal   = str_replace(['.', ',', 'Rp', ' '], '', $_POST['nominal_bayar'] ?? '');
        $nominal_bayar = is_numeric($raw_nominal) ? (float) $raw_nominal : 0;

        $cek_tagihan = pg_query_params(
            $conn,
            "SELECT pb.Pembayaran_ID, pb.Jumlah_Bayar, pb.Status_Pembayaran
             FROM Pembayaran pb
             JOIN Pendaftaran pd ON pb.Pendaftaran_ID = pd.Pendaftaran_ID
             WHERE pd.Peserta_ID = $1
             LIMIT 1",
            [$peserta_id]
        );
        $tagihan = $cek_tagihan ? pg_fetch_assoc($cek_tagihan) : null;

        if (!$tagihan) {
            $error = "Data tagihan tidak ditemukan.";
        } elseif ($tagihan['status_pembayaran'] !== 'Belum Lunas') {
            $error = "Tagihan ini sudah dibayar atau sedang menunggu verifikasi.";
        } elseif ($nominal_bayar !== (float) $tagihan['jumlah_bayar']) {
            $error = "Nominal pembayaran harus sesuai tagihan komitmen sebesar Rp" . number_format($tagihan['jumlah_bayar'], 0, ',', '.') . ".";
        } else {
            $u_bayar = pg_query_params(
                $conn,
                "UPDATE Pembayaran SET Status_Pembayaran = 'Menunggu Verifikasi' WHERE Pembayaran_ID = $1",
                [(int) $tagihan['pembayaran_id']]
            );
            if ($u_bayar) {
                header("Location: index.php?pesan=berhasil_bayar");
                exit;
            } else {
                $error = "Gagal mengirim pembayaran: " . pg_last_error($conn);
            }
        }
    }
}

// --- 3. DELETE: Hapus Data Peserta (ON DELETE CASCADE) (Khusus Panitia/Admin) ---
if (isset($_GET['hapus'])) {
    if (!$is_admin) {
        $error = "Akses ditolak: hanya panitia/admin yang dapat menghapus data pendaftar.";
    } else {
        $peserta_id = (int) $_GET['hapus'];
        $del = pg_query_params($conn, "DELETE FROM Peserta WHERE Peserta_ID = $1", [$peserta_id]);
        if ($del) {
            header("Location: index.php?pesan=berhasil_hapus");
            exit;
        } else {
            $error = "Gagal menghapus data: " . pg_last_error($conn);
        }
    }
}

// --- NOTIFIKASI STATUS & POP-UP AKUN BARU ---
$pesan_sukses = "";
if (isset($_GET['pesan'])) {
    switch ($_GET['pesan']) {
        case 'berhasil_tambah':
            $pesan_sukses = "Pendaftaran berhasil ditambahkan dan tagihan komitmen Rp15.000 telah dibuat.";
            break;
        case 'berhasil_edit':
            $pesan_sukses = "Data berhasil diupdate.";
            break;
        case 'berhasil_lunas':
            $pesan_sukses = "Pembayaran berhasil diverifikasi menjadi Lunas.";
            break;
        case 'berhasil_bayar':
            $pesan_sukses = "Pembayaran Rp15.000 telah dikirim dan berstatus Menunggu Verifikasi panitia.";
            break;
        case 'berhasil_hapus':
            $pesan_sukses = "Data peserta berhasil dihapus.";
            break;
    }
}

$akun_baru_popup = null;
if (!empty($_SESSION['akun_baru'])) {
    $akun_baru_popup = $_SESSION['akun_baru'];
    unset($_SESSION['akun_baru']);
}

// --- 4. READ: Data Pendaftar (Admin) / Data Diri Sendiri (Peserta) ---
$filter_nim    = trim($_GET['filter_nim'] ?? '');
$filter_divisi = $_GET['filter_divisi'] ?? '';
$filter_status = $_GET['filter_status'] ?? '';

$data_pendaftar = null;
if ($is_admin) {
    $where  = [];
    $params = [];

    if ($filter_nim !== '') {
        $params[] = '%' . $filter_nim . '%';
        $where[]  = "p.NIM ILIKE $" . count($params);
    }
    if (in_array($filter_divisi, $daftar_divisi, true)) {
        $params[] = $filter_divisi;
        $where[]  = "pd.Pilihan_Divisi = $" . count($params);
    }
    if (in_array($filter_status, $daftar_status_pembayaran, true)) {
        $params[] = $filter_status;
        $where[]  = "pb.Status_Pembayaran = $" . count($params);
    }

    $where_sql = !empty($where) ? "WHERE " . implode(" AND ", $where) : "";

    $query_read = "SELECT 
                    p.Peserta_ID, p.Nama_Peserta, p.NIM, p.Email, p.No_HP, p.Username,
                    pd.Pendaftaran_ID, pd.Tanggal_Daftar, pd.Pilihan_Divisi, pd.Status_Pendaftaran,
                    pb.Pembayaran_ID, pb.Jumlah_Bayar, pb.Status_Pembayaran, pb.Tanggal_Bayar,
                    pn.Nama_Panitia AS verifikator
                   FROM Peserta p
                   JOIN Pendaftaran pd ON p.Peserta_ID = pd.Peserta_ID
                   JOIN Pembayaran pb ON pd.Pendaftaran_ID = pb.Pendaftaran_ID
                   LEFT JOIN Panitia pn ON pb.Panitia_ID = pn.Panitia_ID
                   $where_sql
                   ORDER BY p.Peserta_ID DESC";
    $data_pendaftar = !empty($params)
        ? pg_query_params($conn, $query_read, $params)
        : pg_query($conn, $query_read);
}

$data_saya = null;
if ($is_logged_in && !$is_admin && !empty($_SESSION['peserta_id'])) {
    $query_saya = "SELECT 
                    p.Peserta_ID, p.Nama_Peserta, p.NIM, p.Email, p.No_HP, p.Username,
                    pd.Tanggal_Daftar, pd.Pilihan_Divisi, pd.Status_Pendaftaran,
                    pb.Jumlah_Bayar, pb.Status_Pembayaran, pb.Tanggal_Bayar
                   FROM Peserta p
                   JOIN Pendaftaran pd ON p.Peserta_ID = pd.Peserta_ID
                   JOIN Pembayaran pb ON pd.Pendaftaran_ID = pb.Pendaftaran_ID
                   WHERE p.Peserta_ID = $1
                   LIMIT 1";
    $res_saya = pg_query_params($conn, $query_saya, [(int) $_SESSION['peserta_id']]);
    if ($res_saya && ($row_saya = pg_fetch_assoc($res_saya))) {
        $data_saya = $row_saya;
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Pendaftaran & Pembayaran - Korpus Institute 2026</title>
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
            --danger-hover: #c92e2e;
            --shadow-dark: #c5d6e4;
            --shadow-light: #ffffff;
            --primary-shadow-dark: #022a5c;
            --primary-shadow-light: #065abc;
            --border-subtle: rgba(4, 66, 140, 0.12);
            --badge-lunas-border: rgba(4, 66, 140, 0.2);
            --badge-belum-border: rgba(227, 59, 59, 0.3);
            --row-hover: rgba(4, 66, 140, 0.04);
            --surface-hover: #dfeef9;
            --modal-backdrop: rgba(4, 66, 140, 0.35);
            --modal-shadow-dark: rgba(4, 66, 140, 0.25);
            --modal-shadow-light: rgba(255, 255, 255, 0.85);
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
            --danger-hover: #f05252;
            --shadow-dark: #08101b;
            --shadow-light: #1b2c45;
            --primary-shadow-dark: #19428f;
            --primary-shadow-light: #4185ff;
            --border-subtle: rgba(234, 244, 251, 0.1);
            --badge-lunas-border: rgba(63, 126, 240, 0.4);
            --badge-belum-border: rgba(227, 59, 59, 0.45);
            --row-hover: rgba(234, 244, 251, 0.05);
            --surface-hover: #17273d;
            --modal-backdrop: rgba(5, 10, 18, 0.65);
            --modal-shadow-dark: rgba(5, 10, 18, 0.7);
            --modal-shadow-light: rgba(34, 56, 86, 0.5);
        }

        * { box-sizing: border-box; }
        body {
            font-family: 'SF Pro Display', 'SF Pro Text', 'SF Pro', -apple-system, 'Segoe UI', system-ui, sans-serif;
            margin: 0 auto;
            padding: 28px 20px;
            max-width: 1440px;
            background: var(--bg);
            color: var(--text);
            transition: background 0.25s ease, color 0.25s ease;
        }
        .top-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 16px;
            flex-wrap: wrap;
            margin-bottom: 22px;
        }
        h2 {
            color: var(--text);
            font-size: 24px;
            font-weight: 700;
            margin: 0;
            letter-spacing: -0.3px;
        }
        h3 {
            color: var(--text);
            margin: 0 0 18px 0;
            font-size: 18px;
            font-weight: 700;
        }

        .theme-toggle {
            background: var(--bg);
            color: var(--text);
            padding: 10px 16px;
            border-radius: 14px;
            font-size: 13px;
            font-weight: 700;
            box-shadow: 5px 5px 10px var(--shadow-dark), -5px -5px 10px var(--shadow-light);
        }
        .theme-toggle:hover { background: var(--surface-hover); }
        .theme-toggle:active {
            box-shadow: inset 3px 3px 6px var(--shadow-dark), inset -3px -3px 6px var(--shadow-light);
        }
        .top-actions {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }
        .user-badge {
            background: var(--bg);
            color: var(--text);
            padding: 9px 14px;
            border-radius: 14px;
            font-size: 13px;
            font-weight: 600;
            box-shadow: inset 3px 3px 6px var(--shadow-dark), inset -3px -3px 6px var(--shadow-light);
        }
        .user-role {
            display: inline-block;
            margin-left: 6px;
            padding: 2px 8px;
            border-radius: 10px;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            background: var(--primary);
            color: var(--primary-text);
        }
        .btn-logout, .btn-back-login {
            text-decoration: none;
            padding: 10px 16px;
            border-radius: 14px;
            font-size: 13px;
            font-weight: 700;
            box-shadow: 5px 5px 10px var(--shadow-dark), -5px -5px 10px var(--shadow-light);
            transition: transform 0.15s ease, background 0.15s ease;
        }
        .btn-logout {
            background: var(--danger);
            color: #EAF4FB;
        }
        .btn-logout:hover {
            background: var(--danger-hover);
            transform: translateY(-1px);
        }
        .btn-back-login {
            background: var(--bg);
            color: var(--text);
        }
        .btn-back-login:hover {
            background: var(--surface-hover);
            transform: translateY(-1px);
        }

        /* Neumorphic Card */
        .card {
            background: var(--bg);
            padding: 26px;
            border-radius: 20px;
            box-shadow: 9px 9px 18px var(--shadow-dark), -9px -9px 18px var(--shadow-light);
            margin-bottom: 24px;
        }

        /* Form & Inputs (Recessed Neumorphism) */
        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
            gap: 14px;
            align-items: center;
        }
        .filter-bar {
            display: grid;
            grid-template-columns: 1.3fr 1.2fr 1fr auto;
            gap: 12px;
            align-items: center;
            margin-bottom: 20px;
        }
        .filter-actions {
            display: flex;
            gap: 10px;
            align-items: center;
        }
        @media (max-width: 760px) {
            .filter-bar { grid-template-columns: 1fr; }
        }
        input, select {
            font-family: inherit;
            padding: 12px 15px;
            border: none;
            border-radius: 12px;
            font-size: 14px;
            background: var(--bg);
            color: var(--text);
            box-shadow: inset 4px 4px 8px var(--shadow-dark), inset -4px -4px 8px var(--shadow-light);
            transition: box-shadow 0.2s ease;
            width: 100%;
        }
        input::placeholder { color: var(--placeholder); }
        input:focus, select:focus {
            outline: none;
            box-shadow: inset 4px 4px 8px var(--shadow-dark), inset -4px -4px 8px var(--shadow-light), 0 0 0 2px var(--primary);
        }
        select option {
            background: var(--bg);
            color: var(--text);
        }

        button {
            font-family: inherit;
            padding: 12px 20px;
            border: none;
            border-radius: 12px;
            font-size: 14px;
            font-weight: 700;
            cursor: pointer;
            background: var(--primary);
            color: var(--primary-text);
            box-shadow: 5px 5px 10px var(--shadow-dark), -5px -5px 10px var(--shadow-light);
            transition: transform 0.15s ease, box-shadow 0.15s ease, background 0.15s ease;
        }
        button:hover {
            background: var(--primary-hover);
            transform: translateY(-1px);
        }
        button:active {
            transform: translateY(0);
            box-shadow: inset 3px 3px 6px var(--primary-shadow-dark), inset -3px -3px 6px var(--primary-shadow-light);
        }

        .btn-reset {
            text-decoration: none;
            padding: 12px 16px;
            border-radius: 12px;
            font-size: 14px;
            font-weight: 700;
            background: var(--bg);
            color: var(--danger);
            box-shadow: 4px 4px 8px var(--shadow-dark), -4px -4px 8px var(--shadow-light);
            transition: transform 0.15s ease, background 0.15s ease;
            white-space: nowrap;
        }
        .btn-reset:hover {
            background: var(--surface-hover);
            transform: translateY(-1px);
        }

        /* Table */
        .table-wrap { overflow-x: auto; border-radius: 14px; }
        table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
            background: var(--bg);
        }
        th, td {
            padding: 12px 10px;
            text-align: left;
            font-size: 13.5px;
            border-bottom: 1px solid var(--border-subtle);
        }
        th {
            background: var(--primary);
            color: var(--primary-text);
            font-weight: 600;
            white-space: nowrap;
        }
        th:first-child { border-top-left-radius: 12px; }
        th:last-child { border-top-right-radius: 12px; }
        tbody tr:hover { background: var(--row-hover); }
        td:nth-child(5), td:nth-child(7), td:nth-child(8) { white-space: nowrap; }
        td small { color: var(--text-muted); }
        .empty-row {
            text-align: center;
            padding: 26px 12px;
            color: var(--text-muted);
            font-style: italic;
        }

        /* Badges */
        .badge-lunas {
            background: var(--bg);
            color: var(--primary);
            padding: 5px 11px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 700;
            display: inline-block;
            box-shadow: inset 2px 2px 5px var(--shadow-dark), inset -2px -2px 5px var(--shadow-light);
            border: 1px solid var(--badge-lunas-border);
        }
        .badge-belum {
            background: var(--bg);
            color: var(--danger);
            padding: 5px 11px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 700;
            display: inline-block;
            box-shadow: inset 2px 2px 5px var(--shadow-dark), inset -2px -2px 5px var(--shadow-light);
            border: 1px solid var(--badge-belum-border);
        }
        .badge-menunggu {
            background: var(--bg);
            color: #b45309;
            padding: 5px 11px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 700;
            display: inline-block;
            box-shadow: inset 2px 2px 5px var(--shadow-dark), inset -2px -2px 5px var(--shadow-light);
            border: 1px solid rgba(180, 83, 9, 0.35);
        }
        [data-theme="dark"] .badge-menunggu {
            color: #fbbf24;
            border-color: rgba(251, 191, 36, 0.4);
        }

        /* Action Buttons */
        .aksi-wrap {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
            align-items: center;
        }
        .btn-aksi {
            text-decoration: none;
            padding: 7px 11px;
            border-radius: 10px;
            font-size: 12px;
            font-weight: 700;
            border: none;
            cursor: pointer;
            display: inline-block;
            margin: 0;
            white-space: nowrap;
            transition: transform 0.15s ease, box-shadow 0.15s ease;
        }
        .btn-edit {
            background: var(--bg);
            color: var(--text);
            box-shadow: 3px 3px 6px var(--shadow-dark), -3px -3px 6px var(--shadow-light);
        }
        .btn-edit:hover { background: var(--surface-hover); transform: translateY(-1px); }
        .btn-lunas {
            background: var(--primary);
            color: var(--primary-text);
            box-shadow: 3px 3px 6px var(--shadow-dark), -3px -3px 6px var(--shadow-light);
        }
        .btn-lunas:hover { background: var(--primary-hover); transform: translateY(-1px); }
        .btn-hapus {
            background: var(--danger);
            color: #EAF4FB;
            box-shadow: 3px 3px 6px var(--shadow-dark), -3px -3px 6px var(--shadow-light);
        }
        .btn-hapus:hover { background: var(--danger-hover); transform: translateY(-1px); }

        /* Styling Kotak Notifikasi */
        .alert-sukses {
            background: var(--bg);
            color: var(--text);
            padding: 14px 18px;
            border-radius: 14px;
            margin-bottom: 20px;
            border-left: 5px solid var(--primary);
            box-shadow: 6px 6px 12px var(--shadow-dark), -6px -6px 12px var(--shadow-light);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .alert-error {
            background: var(--bg);
            color: var(--danger);
            padding: 14px 18px;
            border-radius: 14px;
            margin-bottom: 20px;
            border-left: 5px solid var(--danger);
            box-shadow: 6px 6px 12px var(--shadow-dark), -6px -6px 12px var(--shadow-light);
        }
        .close-alert {
            background: none;
            box-shadow: none;
            border: none;
            color: inherit;
            font-size: 20px;
            font-weight: bold;
            cursor: pointer;
            padding: 0 6px;
            margin: 0;
        }
        .close-alert:hover { background: none; opacity: 0.7; transform: none; }

        /* Styling Modal Pop-up */
        .modal {
            display: none;
            position: fixed;
            z-index: 999;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: var(--modal-backdrop);
            backdrop-filter: blur(3px);
        }
        .modal-content {
            background-color: var(--bg);
            margin: 6% auto;
            padding: 26px;
            border-radius: 20px;
            width: 90%;
            max-width: 440px;
            box-shadow: 12px 12px 24px var(--modal-shadow-dark), -8px -8px 20px var(--modal-shadow-light);
        }
        .modal-content h3 { margin-top: 0; color: var(--text); }
        .modal-content label {
            display: block;
            font-size: 13px;
            font-weight: 700;
            margin: 12px 0 6px;
            color: var(--text);
        }
        .modal-footer { margin-top: 20px; text-align: right; display: flex; justify-content: flex-end; gap: 10px; }
        .btn-batal {
            background: var(--bg);
            color: var(--danger);
            box-shadow: 4px 4px 8px var(--shadow-dark), -4px -4px 8px var(--shadow-light);
        }
        .btn-batal:hover { background: var(--surface-hover); }

        /* Kartu Data Diri Peserta & Info Akun */
        .detail-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 14px;
        }
        .detail-item {
            background: var(--bg);
            padding: 13px 16px;
            border-radius: 14px;
            box-shadow: inset 3px 3px 7px var(--shadow-dark), inset -3px -3px 7px var(--shadow-light);
        }
        .detail-label {
            display: block;
            font-size: 12px;
            font-weight: 700;
            color: var(--text-muted);
            margin-bottom: 5px;
        }
        .detail-value {
            font-size: 14px;
            font-weight: 700;
            color: var(--text);
            word-break: break-word;
        }
        .cred-box {
            background: var(--bg);
            padding: 14px 16px;
            border-radius: 14px;
            margin: 12px 0;
            box-shadow: inset 3px 3px 7px var(--shadow-dark), inset -3px -3px 7px var(--shadow-light);
            font-size: 14px;
            line-height: 1.8;
        }
    </style>
</head>
<body>

<div class="top-bar">
    <h2>Pendaftaran Korpus Institute 2026</h2>
    <div class="top-actions">
        <?php if ($is_logged_in): ?>
            <span class="user-badge">
                <?= htmlspecialchars($_SESSION['username']) ?>
                <span class="user-role"><?= htmlspecialchars($_SESSION['role']) ?></span>
            </span>
            <button type="button" class="theme-toggle" id="themeToggle" onclick="toggleTheme()">🌙 Dark Mode</button>
            <a href="logout.php" class="btn-logout" onclick="return confirm('Yakin ingin logout?')">Logout</a>
        <?php else: ?>
            <button type="button" class="theme-toggle" id="themeToggle" onclick="toggleTheme()">🌙 Dark Mode</button>
            <a href="login.php" class="btn-back-login">Login</a>
        <?php endif; ?>
    </div>
</div>

<?php if (!empty($pesan_sukses)): ?>
    <div class="alert-sukses" id="notifikasiSukses">
        <span><b>Berhasil!</b> <?= htmlspecialchars($pesan_sukses) ?></span>
        <button type="button" class="close-alert" onclick="document.getElementById('notifikasiSukses').style.display='none'">&times;</button>
    </div>
<?php endif; ?>

<?php if (isset($error)): ?>
    <div class="alert-error"><b>Error:</b> <?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<?php if (!$is_logged_in): ?>
<!-- FORM CREATE (Khusus Peserta Baru) -->
<div class="card">
    <h3>Form Registrasi Peserta Baru</h3>
    <form method="POST" action="index.php?mode=daftar" class="form-grid" autocomplete="off">
        <input type="text" name="nama" placeholder="Nama Lengkap" autocomplete="off" required>
        <input type="text" name="nim" placeholder="NIM (maks 11 karakter)" maxlength="11" autocomplete="off" required>
        <input type="email" name="email" placeholder="Email" autocomplete="off" required>
        <input type="text" name="no_hp" placeholder="No. HP (Opsional)" autocomplete="off">
        <select name="pilihan_divisi" required>
            <option value="">-- Pilih Divisi --</option>
            <?php foreach ($daftar_divisi as $div): ?>
                <option value="<?= htmlspecialchars($div) ?>"><?= htmlspecialchars($div) ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit" name="tambah">Daftar</button>
    </form>
</div>
<?php endif; ?>

<?php if ($is_logged_in && !$is_admin && $data_saya): ?>
<!-- DATA PENDAFTARAN MILIK PESERTA SENDIRI -->
<div class="card">
    <h3>Data Pendaftaran Saya</h3>
    <div class="detail-grid">
        <div class="detail-item">
            <span class="detail-label">Nama Lengkap</span>
            <span class="detail-value"><?= htmlspecialchars($data_saya['nama_peserta']) ?></span>
        </div>
        <div class="detail-item">
            <span class="detail-label">Username Akun</span>
            <span class="detail-value"><?= htmlspecialchars($data_saya['username']) ?></span>
        </div>
        <div class="detail-item">
            <span class="detail-label">NIM</span>
            <span class="detail-value"><?= htmlspecialchars($data_saya['nim']) ?></span>
        </div>
        <div class="detail-item">
            <span class="detail-label">Email</span>
            <span class="detail-value"><?= htmlspecialchars($data_saya['email']) ?></span>
        </div>
        <div class="detail-item">
            <span class="detail-label">No. HP</span>
            <span class="detail-value"><?= htmlspecialchars($data_saya['no_hp'] ?? '-') ?></span>
        </div>
        <div class="detail-item">
            <span class="detail-label">Divisi Pilihan</span>
            <span class="detail-value"><?= htmlspecialchars($data_saya['pilihan_divisi']) ?></span>
        </div>
        <div class="detail-item">
            <span class="detail-label">Tanggal Daftar</span>
            <span class="detail-value"><?= htmlspecialchars($data_saya['tanggal_daftar'] ?? '-') ?></span>
        </div>
        <div class="detail-item">
            <span class="detail-label">Status Pendaftaran</span>
            <span class="detail-value"><?= htmlspecialchars($data_saya['status_pendaftaran']) ?></span>
        </div>
        <div class="detail-item">
            <span class="detail-label">Tagihan Komitmen</span>
            <span class="detail-value">Rp<?= number_format($data_saya['jumlah_bayar'], 0, ',', '.') ?></span>
        </div>
        <div class="detail-item">
            <span class="detail-label">Status Pembayaran</span>
            <span class="detail-value">
                <?php if ($data_saya['status_pembayaran'] === 'Lunas'): ?>
                    <span class="badge-lunas">Lunas</span>
                <?php elseif ($data_saya['status_pembayaran'] === 'Menunggu Verifikasi'): ?>
                    <span class="badge-menunggu">Menunggu Verifikasi</span>
                <?php else: ?>
                    <span class="badge-belum"><?= htmlspecialchars($data_saya['status_pembayaran']) ?></span>
                <?php endif; ?>
            </span>
        </div>
        <div class="detail-item">
            <span class="detail-label">Tanggal Bayar</span>
            <span class="detail-value"><?= htmlspecialchars($data_saya['tanggal_bayar'] ?? '-') ?></span>
        </div>
        <div class="detail-item">
            <span class="detail-label">Bayar Uang Komitmen (Rp15.000)</span>
            <span class="detail-value">
                <?php if ($data_saya['status_pembayaran'] === 'Belum Lunas'): ?>
                    <form method="POST" action="index.php" autocomplete="off" style="display: flex; gap: 8px; margin: 4px 0 0; align-items: center;">
                        <input type="number" name="nominal_bayar" placeholder="Nominal (15000)" min="1" step="1" autocomplete="off" required style="padding: 9px 12px; font-size: 13px;">
                        <button type="submit" name="bayar_komitmen" style="padding: 9px 14px; font-size: 13px; white-space: nowrap;" onclick="return confirm('Kirim pembayaran uang komitmen? Status akan berubah menjadi Menunggu Verifikasi panitia.')">Bayar</button>
                    </form>
                <?php elseif ($data_saya['status_pembayaran'] === 'Menunggu Verifikasi'): ?>
                    <span style="font-size: 13px; color: var(--text-muted);">Menunggu verifikasi panitia</span>
                <?php else: ?>
                    <span style="font-size: 13px; color: var(--primary);">Pembayaran sudah terverifikasi</span>
                <?php endif; ?>
            </span>
        </div>
    </div>
</div>
<?php endif; ?>

<?php if ($akun_baru_popup): ?>
<!-- POP-UP INFORMASI AKUN BARU SETELAH MENDAFTAR -->
<div id="modalAkunBaru" class="modal" style="display: block;">
    <div class="modal-content">
        <h3>Akun Peserta Berhasil Dibuat</h3>
        <p style="font-size: 14px; color: var(--text-muted); margin-top: 0;">
            Simpan informasi akun berikut untuk login kembali mengecek status pendaftaran dan pembayaran Anda:
        </p>
        <div class="cred-box">
            <div><b>Username:</b> <?= htmlspecialchars($akun_baru_popup['username']) ?></div>
            <div><b>Password:</b> <?= htmlspecialchars($akun_baru_popup['password']) ?></div>
        </div>
        <div class="modal-footer">
            <button type="button" onclick="tutupModal('modalAkunBaru')">Mengerti</button>
        </div>
    </div>
</div>
<?php endif; ?>

<?php if ($is_admin): ?>
<!-- TABEL READ, UPDATE, DELETE (Khusus Panitia/Admin) -->
<div class="card">
    <h3>Daftar Peserta & Status Pembayaran Komitmen</h3>
    <form method="GET" action="index.php" class="filter-bar" autocomplete="off">
        <input type="text" name="filter_nim" placeholder="Cari berdasarkan NIM..." value="<?= htmlspecialchars($filter_nim) ?>" autocomplete="off">
        <select name="filter_divisi">
            <option value="">-- Semua Divisi --</option>
            <?php foreach ($daftar_divisi as $div): ?>
                <option value="<?= htmlspecialchars($div) ?>" <?= $filter_divisi === $div ? 'selected' : '' ?>>
                    <?= htmlspecialchars($div) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <select name="filter_status">
            <option value="">-- Semua Status --</option>
            <?php foreach ($daftar_status_pembayaran as $st): ?>
                <option value="<?= htmlspecialchars($st) ?>" <?= $filter_status === $st ? 'selected' : '' ?>>
                    <?= htmlspecialchars($st) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <div class="filter-actions">
            <button type="submit">Filter</button>
            <a href="index.php" class="btn-reset">Reset</a>
        </div>
    </form>
    <div class="table-wrap">
    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>Nama & Kontak</th>
                <th>NIM</th>
                <th>Divisi Pilihan</th>
                <th>Tgl Daftar</th>
                <th>Tagihan</th>
                <th>Status</th>
                <th>Tgl Bayar</th>
                <th>Verifikator</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            <?php if (!$data_pendaftar || pg_num_rows($data_pendaftar) === 0): ?>
            <tr>
                <td colspan="10" class="empty-row">Tidak ada data pendaftar yang sesuai dengan filter.</td>
            </tr>
            <?php else: ?>
            <?php $no = 1; while ($row = pg_fetch_assoc($data_pendaftar)): ?>
            <tr>
                <td><?= $no++ ?></td>
                <td>
                    <b><?= htmlspecialchars($row['nama_peserta']) ?></b><br>
                    <small><?= htmlspecialchars($row['email']) ?> | <?= htmlspecialchars($row['no_hp'] ?? '-') ?></small>
                </td>
                <td><?= htmlspecialchars($row['nim']) ?></td>
                <td>
                    <b><?= htmlspecialchars($row['pilihan_divisi']) ?></b><br>
                    <small><?= htmlspecialchars($row['status_pendaftaran']) ?></small>
                </td>
                <td><?= htmlspecialchars($row['tanggal_daftar'] ?? '-') ?></td>
                <td>Rp<?= number_format($row['jumlah_bayar'], 0, ',', '.') ?></td>
                <td>
                    <?php if ($row['status_pembayaran'] === 'Lunas'): ?>
                        <span class="badge-lunas">Lunas</span>
                    <?php elseif ($row['status_pembayaran'] === 'Menunggu Verifikasi'): ?>
                        <span class="badge-menunggu">Menunggu Verifikasi</span>
                    <?php else: ?>
                        <span class="badge-belum"><?= htmlspecialchars($row['status_pembayaran']) ?></span>
                    <?php endif; ?>
                </td>
                <td><?= htmlspecialchars($row['tanggal_bayar'] ?? '-') ?></td>
                <td><?= htmlspecialchars($row['verifikator'] ?? '-') ?></td>
                <td>
                    <div class="aksi-wrap">
                        <button type="button" class="btn-aksi btn-edit" 
                            onclick="bukaModalEdit(
                                '<?= $row['peserta_id'] ?>',
                                '<?= $row['pendaftaran_id'] ?>',
                                '<?= htmlspecialchars($row['nama_peserta'], ENT_QUOTES) ?>',
                                '<?= htmlspecialchars($row['nim'], ENT_QUOTES) ?>',
                                '<?= htmlspecialchars($row['email'], ENT_QUOTES) ?>',
                                '<?= htmlspecialchars($row['no_hp'] ?? '', ENT_QUOTES) ?>',
                                '<?= htmlspecialchars($row['pilihan_divisi'], ENT_QUOTES) ?>',
                                '<?= htmlspecialchars($row['status_pendaftaran'], ENT_QUOTES) ?>'
                            )">Edit</button>

                        <?php if ($row['status_pembayaran'] !== 'Lunas'): ?>
                            <a class="btn-aksi btn-lunas" href="?lunasi=<?= $row['pembayaran_id'] ?>" onclick="return confirm('Verifikasi pembayaran Rp<?= number_format($row['jumlah_bayar'], 0, ',', '.') ?> menjadi Lunas?')">Verifikasi Pembayaran</a>
                        <?php endif; ?>

                        <a class="btn-aksi btn-hapus" href="?hapus=<?= $row['peserta_id'] ?>" onclick="return confirm('Hapus peserta ini beserta data pendaftaran & pembayarannya?')">Hapus</a>
                    </div>
                </td>
            </tr>
            <?php endwhile; ?>
            <?php endif; ?>
        </tbody>
    </table>
    </div>
</div>

<!-- MODAL POP-UP EDIT DATA PESERTA & PENDAFTARAN -->
<div id="modalEdit" class="modal">
    <div class="modal-content">
        <h3>Edit Data Peserta & Pendaftaran</h3>
        <form method="POST" action="index.php" autocomplete="off">
            <input type="hidden" name="peserta_id" id="edit_peserta_id">
            <input type="hidden" name="pendaftaran_id" id="edit_pendaftaran_id">

            <label>Nama Lengkap</label>
            <input type="text" name="nama" id="edit_nama" autocomplete="off" required>

            <label>NIM</label>
            <input type="text" name="nim" id="edit_nim" maxlength="11" autocomplete="off" required>

            <label>Email</label>
            <input type="email" name="email" id="edit_email" autocomplete="off" required>

            <label>No. HP</label>
            <input type="text" name="no_hp" id="edit_no_hp" autocomplete="off">

            <label>Divisi Pilihan</label>
            <select name="pilihan_divisi" id="edit_pilihan_divisi" required>
                <?php foreach ($daftar_divisi as $div): ?>
                    <option value="<?= htmlspecialchars($div) ?>"><?= htmlspecialchars($div) ?></option>
                <?php endforeach; ?>
            </select>

            <label>Status Pendaftaran</label>
            <select name="status_pendaftaran" id="edit_status_pendaftaran" required>
                <?php foreach ($daftar_status_pendaftaran as $stp): ?>
                    <option value="<?= htmlspecialchars($stp) ?>"><?= htmlspecialchars($stp) ?></option>
                <?php endforeach; ?>
            </select>

            <div class="modal-footer">
                <button type="button" class="btn-batal" onclick="tutupModal('modalEdit')">Batal</button>
                <button type="submit" name="update_peserta">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

<script>
function bukaModalEdit(pesertaId, pendaftaranId, nama, nim, email, noHp, pilihanDivisi, statusPendaftaran) {
    document.getElementById('edit_peserta_id').value = pesertaId;
    document.getElementById('edit_pendaftaran_id').value = pendaftaranId;
    document.getElementById('edit_nama').value = nama;
    document.getElementById('edit_nim').value = nim;
    document.getElementById('edit_email').value = email;
    document.getElementById('edit_no_hp').value = noHp;
    document.getElementById('edit_pilihan_divisi').value = pilihanDivisi;
    document.getElementById('edit_status_pendaftaran').value = statusPendaftaran;
    document.getElementById('modalEdit').style.display = 'block';
}
</script>
<?php endif; ?>

<script>
function tutupModal(idModal) {
    var el = document.getElementById(idModal);
    if (el) el.style.display = 'none';
}

window.onclick = function(event) {
    if (event.target.classList && event.target.classList.contains('modal')) {
        event.target.style.display = 'none';
    }
}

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
