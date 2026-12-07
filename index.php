<?php
session_start();

if (!isset($_SESSION['user_id'], $_SESSION['role']) || !in_array($_SESSION['role'], ['admin', 'peserta'], true)) {
    header("Location: login.php");
    exit;
}

include 'db.php';

$is_admin = ($_SESSION['role'] === 'admin');
$page     = $is_admin ? 'daftar' : 'tambah';

if (!$is_admin && isset($_GET['page']) && $_GET['page'] === 'daftar') {
    $error = "Akses ditolak: hanya admin yang dapat melihat daftar pendaftar.";
}

// --- 1. CREATE: Tambah Peserta + Pendaftaran + Tagihan Pembayaran + Akun Login (Khusus Peserta Baru) ---
if (isset($_POST['tambah'])) {
    if ($is_admin || !empty($_SESSION['peserta_id'])) {
        $error = "Akses ditolak: akun Anda tidak memiliki fitur pendaftaran baru.";
    } else {
        $nama   = trim($_POST['nama']);
        $nim    = trim($_POST['nim']);
        $email  = trim($_POST['email']);
        $no_hp  = !empty($_POST['no_hp']) ? trim($_POST['no_hp']) : null;
        $divisi = (int) $_POST['divisi_id'];

        pg_query($conn, "BEGIN");
        try {
            $res1 = pg_query_params(
                $conn,
                "INSERT INTO Peserta (Nama_Peserta, NIM, Email, No_HP) VALUES ($1, $2, $3, $4) RETURNING Peserta_ID",
                [$nama, $nim, $email, $no_hp]
            );
            if (!$res1) throw new Exception(pg_last_error($conn));
            $peserta_id = pg_fetch_result($res1, 0, 'peserta_id');

            $res2 = pg_query_params(
                $conn,
                "INSERT INTO Pendaftaran (Peserta_ID, Divisi_ID, Tanggal_Daftar) VALUES ($1, $2, $3) RETURNING Pendaftaran_ID",
                [$peserta_id, $divisi, date('Y-m-d')]
            );
            if (!$res2) throw new Exception(pg_last_error($conn));
            $pendaftaran_id = pg_fetch_result($res2, 0, 'pendaftaran_id');

            $res3 = pg_query_params(
                $conn,
                "INSERT INTO Pembayaran (Pendaftaran_ID, Jumlah_Bayar, Status_Pembayaran, Tanggal_Bayar) VALUES ($1, 15000.00, 'Belum lunas', NULL)",
                [$pendaftaran_id]
            );
            if (!$res3) throw new Exception(pg_last_error($conn));

            // Buat akun login otomatis untuk peserta
            $parts         = preg_split('/\s+/', $nama);
            $first_word    = $parts[0] ?? 'Peserta';
            $base_username = ucfirst(strtolower($first_word));
            $new_username  = $base_username;
            $suffix        = 2;
            while (true) {
                $chk_user = pg_query_params($conn, "SELECT 1 FROM users WHERE username = $1", [$new_username]);
                if ($chk_user && pg_num_rows($chk_user) === 0) {
                    break;
                }
                $new_username = $base_username . $suffix;
                $suffix++;
            }

            $raw_password  = $nim . strtolower(substr($first_word, 0, 1));
            $hash_password = password_hash($raw_password, PASSWORD_DEFAULT);

            $res4 = pg_query_params(
                $conn,
                "INSERT INTO users (username, password, role, peserta_id) VALUES ($1, $2, 'peserta', $3) RETURNING user_id",
                [$new_username, $hash_password, (int) $peserta_id]
            );
            if (!$res4) throw new Exception(pg_last_error($conn));
            $new_user_id = pg_fetch_result($res4, 0, 'user_id');

            pg_query($conn, "COMMIT");

            // Otomatis login ke akun pribadi peserta yang baru dibuat
            session_regenerate_id(true);
            $_SESSION['user_id']    = (int) $new_user_id;
            $_SESSION['username']   = $new_username;
            $_SESSION['role']       = 'peserta';
            $_SESSION['peserta_id'] = (int) $peserta_id;
            $_SESSION['akun_baru']  = ['username' => $new_username, 'password' => $raw_password];

            header("Location: index.php?pesan=berhasil_tambah");
            exit;
        } catch (Exception $e) {
            pg_query($conn, "ROLLBACK");
            $error = "Gagal mendaftar: " . $e->getMessage();
        }
    }
}

// --- 2A. UPDATE DATA PESERTA & DIVISI (Khusus Admin) ---
if (isset($_POST['update_peserta'])) {
    if (!$is_admin) {
        $error = "Akses ditolak: hanya admin yang dapat mengubah data pendaftar.";
    } else {
        $peserta_id     = (int) $_POST['peserta_id'];
        $pendaftaran_id = (int) $_POST['pendaftaran_id'];
        $nama           = $_POST['nama'];
        $nim            = $_POST['nim'];
        $email          = $_POST['email'];
        $no_hp          = !empty($_POST['no_hp']) ? $_POST['no_hp'] : null;
        $divisi_id      = (int) $_POST['divisi_id'];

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
                "UPDATE Pendaftaran SET Divisi_ID = $1 WHERE Pendaftaran_ID = $2",
                [$divisi_id, $pendaftaran_id]
            );
            if (!$u2) throw new Exception(pg_last_error($conn));

            pg_query($conn, "COMMIT");
            header("Location: index.php?page=daftar&pesan=berhasil_edit");
            exit;
        } catch (Exception $e) {
            pg_query($conn, "ROLLBACK");
            $error = "Gagal memperbarui data: " . $e->getMessage();
        }
    }
}

// --- 2B. PEMBAYARAN KOMITMEN OLEH PESERTA ---
if (isset($_POST['bayar_peserta'])) {
    if ($is_admin || empty($_SESSION['peserta_id'])) {
        $error = "Akses ditolak: hanya peserta terdaftar yang dapat membayar tagihan sendiri.";
    } else {
        $nominal_bayar = $_POST['nominal_bayar'] ?? '';

        if (!is_string($nominal_bayar) || !ctype_digit($nominal_bayar) || (int) $nominal_bayar !== 15000) {
            $error = "Nominal pembayaran harus tepat Rp15.000.";
        } else {
            $u_bayar = pg_query_params(
                $conn,
                "UPDATE Pembayaran
                 SET Status_Pembayaran = 'Lunas', Tanggal_Bayar = $1
                 WHERE Pendaftaran_ID = (
                     SELECT Pendaftaran_ID
                     FROM Pendaftaran
                     WHERE Peserta_ID = $2
                     ORDER BY Pendaftaran_ID DESC
                     LIMIT 1
                 )
                 AND Status_Pembayaran = 'Belum lunas'
                 RETURNING Pembayaran_ID",
                [date('Y-m-d'), (int) $_SESSION['peserta_id']]
            );

            if (!$u_bayar) {
                $error = "Gagal memproses pembayaran: " . pg_last_error($conn);
            } elseif (pg_num_rows($u_bayar) > 0) {
                header("Location: index.php?pesan=berhasil_bayar_peserta");
                exit;
            } else {
                $error = "Tagihan pembayaran tidak ditemukan atau sudah lunas.";
            }
        }
    }
}

// --- 2C. UPDATE PELUNASAN PEMBAYARAN (Khusus Admin) ---
if (isset($_GET['lunasi'])) {
    if (!$is_admin) {
        $error = "Akses ditolak: hanya admin yang dapat memproses pelunasan.";
    } else {
        $pembayaran_id = (int) $_GET['lunasi'];
        $tgl_sekarang  = date('Y-m-d');

        $u_lunas = pg_query_params(
            $conn,
            "UPDATE Pembayaran SET Status_Pembayaran = 'Lunas', Tanggal_Bayar = $1 WHERE Pembayaran_ID = $2",
            [$tgl_sekarang, $pembayaran_id]
        );
        if ($u_lunas) {
            header("Location: index.php?page=daftar&pesan=berhasil_lunas");
            exit;
        } else {
            $error = "Gagal memproses pelunasan: " . pg_last_error($conn);
        }
    }
}

// --- 3. DELETE: Hapus Data Pendaftaran (Khusus Admin) ---
if (isset($_GET['hapus'])) {
    if (!$is_admin) {
        $error = "Akses ditolak: hanya admin yang dapat menghapus data pendaftar.";
    } else {
        $peserta_id = (int) $_GET['hapus'];

        pg_query($conn, "BEGIN");
        try {
            $res = pg_query_params($conn, "SELECT Pendaftaran_ID FROM Pendaftaran WHERE Peserta_ID = $1", [$peserta_id]);
            if ($row = pg_fetch_assoc($res)) {
                $pendaftaran_id = $row['pendaftaran_id'];
                pg_query_params($conn, "DELETE FROM Pembayaran WHERE Pendaftaran_ID = $1", [$pendaftaran_id]);
                pg_query_params($conn, "DELETE FROM Pendaftaran WHERE Pendaftaran_ID = $1", [$pendaftaran_id]);
            }
            pg_query_params($conn, "DELETE FROM users WHERE peserta_id = $1", [$peserta_id]);
            pg_query_params($conn, "DELETE FROM Peserta WHERE Peserta_ID = $1", [$peserta_id]);

            pg_query($conn, "COMMIT");
            header("Location: index.php?page=daftar&pesan=berhasil_hapus");
            exit;
        } catch (Exception $e) {
            pg_query($conn, "ROLLBACK");
            $error = "Gagal menghapus data: " . $e->getMessage();
        }
    }
}

// --- MENANGKAP NOTIFIKASI STATUS DARI URL ---
$pesan_sukses = "";
if (isset($_GET['pesan'])) {
    switch ($_GET['pesan']) {
        case 'berhasil_tambah':
            $pesan_sukses = "Pendaftaran berhasil ditambahkan dan tagihan komitmen Rp15.000 telah dibuat.";
            if (!empty($_SESSION['akun_baru'])) {
                $akun_baru = $_SESSION['akun_baru'];
                $pesan_sukses .= " Akun Anda otomatis aktif — Username: " . $akun_baru['username'] . " | Password: " . $akun_baru['password'];
                unset($_SESSION['akun_baru']);
            }
            break;
        case 'berhasil_edit':
            $pesan_sukses = "Data berhasil diupdate.";
            break;
        case 'berhasil_lunas':
            $pesan_sukses = "Pelunasan berhasil dicatat.";
            break;
        case 'berhasil_bayar_peserta':
            $pesan_sukses = "Pembayaran Rp15.000 berhasil dicatat. Status pembayaran Anda sekarang Lunas.";
            break;
        case 'berhasil_hapus':
            $pesan_sukses = "Data berhasil dihapus.";
            break;
    }
}

// --- 4. READ: Ambil Daftar Divisi & Gabungan Pendaftar ---
$res_divisi = pg_query($conn, "SELECT * FROM Divisi ORDER BY Nama_Divisi ASC");
$daftar_divisi = [];
while ($d = pg_fetch_assoc($res_divisi)) {
    $daftar_divisi[] = $d;
}

$filter_nim    = trim($_GET['filter_nim'] ?? '');
$filter_divisi = isset($_GET['filter_divisi']) && $_GET['filter_divisi'] !== '' ? (int) $_GET['filter_divisi'] : 0;
$filter_status = $_GET['filter_status'] ?? '';

$data_pendaftar = null;
if ($is_admin && $page === 'daftar') {
    $where  = [];
    $params = [];

    if ($filter_nim !== '') {
        $params[] = '%' . $filter_nim . '%';
        $where[]  = "p.NIM ILIKE $" . count($params);
    }
    if ($filter_divisi > 0) {
        $params[] = $filter_divisi;
        $where[]  = "pd.Divisi_ID = $" . count($params);
    }
    if ($filter_status === 'Lunas' || $filter_status === 'Belum lunas') {
        $params[] = $filter_status;
        $where[]  = "pb.Status_Pembayaran = $" . count($params);
    }

    $where_sql = !empty($where) ? "WHERE " . implode(" AND ", $where) : "";

    $query_read = "SELECT 
                    p.Peserta_ID, p.Nama_Peserta, p.NIM, p.Email, p.No_HP,
                    pd.Pendaftaran_ID, pd.Divisi_ID, pd.Tanggal_Daftar,
                    d.Nama_Divisi,
                    pb.Pembayaran_ID, pb.Jumlah_Bayar, pb.Status_Pembayaran, pb.Tanggal_Bayar
                   FROM Peserta p
                   JOIN Pendaftaran pd ON p.Peserta_ID = pd.Peserta_ID
                   JOIN Divisi d ON pd.Divisi_ID = d.Divisi_ID
                   JOIN Pembayaran pb ON pd.Pendaftaran_ID = pb.Pendaftaran_ID
                   $where_sql
                   ORDER BY p.Peserta_ID DESC";
    $data_pendaftar = !empty($params)
        ? pg_query_params($conn, $query_read, $params)
        : pg_query($conn, $query_read);
}

$data_saya = null;
if (!$is_admin && !empty($_SESSION['peserta_id'])) {
    $query_saya = "SELECT 
                    p.Peserta_ID, p.Nama_Peserta, p.NIM, p.Email, p.No_HP,
                    pd.Tanggal_Daftar,
                    d.Nama_Divisi,
                    pb.Jumlah_Bayar, pb.Status_Pembayaran, pb.Tanggal_Bayar
                   FROM Peserta p
                   JOIN Pendaftaran pd ON p.Peserta_ID = pd.Peserta_ID
                   JOIN Divisi d ON pd.Divisi_ID = d.Divisi_ID
                   JOIN Pembayaran pb ON pd.Pendaftaran_ID = pb.Pendaftaran_ID
                   WHERE p.Peserta_ID = $1
                   LIMIT 1";
    $res_saya = pg_query_params($conn, $query_saya, [(int) $_SESSION['peserta_id']]);
    if ($res_saya && ($row_saya = pg_fetch_assoc($res_saya))) {
        $data_saya = $row_saya;
    } else {
        unset($_SESSION['peserta_id']);
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>CRUD Pendaftaran & Pembayaran - Korpus Institute 2026</title>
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
            padding: 32px 24px;
            max-width: 1360px;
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
        .theme-toggle:hover {
            background: var(--surface-hover);
        }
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
        .btn-logout {
            text-decoration: none;
            background: var(--danger);
            color: #EAF4FB;
            padding: 10px 16px;
            border-radius: 14px;
            font-size: 13px;
            font-weight: 700;
            box-shadow: 5px 5px 10px var(--shadow-dark), -5px -5px 10px var(--shadow-light);
            transition: transform 0.15s ease, background 0.15s ease;
        }
        .btn-logout:hover {
            background: var(--danger-hover);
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
            padding: 13px 12px;
            text-align: left;
            font-size: 14px;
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
        td:nth-child(5), td:nth-child(7), td:nth-child(8), td:nth-child(9) { white-space: nowrap; }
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

        /* Action Buttons */
        .btn-aksi {
            text-decoration: none;
            padding: 7px 12px;
            border-radius: 10px;
            font-size: 12px;
            font-weight: 700;
            border: none;
            cursor: pointer;
            display: inline-block;
            margin: 2px 4px 2px 0;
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

        /* Styling Navigasi */
        .nav-bar {
            display: inline-flex;
            gap: 12px;
            margin-bottom: 24px;
            padding: 8px;
            border-radius: 16px;
            background: var(--bg);
            box-shadow: inset 4px 4px 8px var(--shadow-dark), inset -4px -4px 8px var(--shadow-light);
        }
        .nav-link {
            text-decoration: none;
            padding: 10px 20px;
            border-radius: 12px;
            font-size: 14px;
            font-weight: 700;
            color: var(--text);
            background: var(--bg);
            box-shadow: 4px 4px 8px var(--shadow-dark), -4px -4px 8px var(--shadow-light);
            transition: all 0.2s ease;
        }
        .nav-link:hover { color: var(--primary-hover); transform: translateY(-1px); }
        .nav-link.active {
            background: var(--primary);
            color: var(--primary-text);
            box-shadow: inset 3px 3px 6px var(--primary-shadow-dark), inset -3px -3px 6px var(--primary-shadow-light);
            transform: none;
        }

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

        /* Styling Modal Pop-up Edit */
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

        /* Kartu Data Diri Peserta */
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
        .payment-form {
            display: grid;
            grid-template-columns: minmax(180px, 1fr) auto;
            gap: 12px;
            align-items: end;
            max-width: 520px;
            margin-top: 20px;
        }
        .payment-form label {
            display: block;
            font-size: 13px;
            font-weight: 700;
            margin-bottom: 6px;
        }
        @media (max-width: 520px) {
            .payment-form { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>

<div class="top-bar">
    <h2>Pendaftaran Korpus Institute 2026</h2>
    <div class="top-actions">
        <span class="user-badge">
            <?= htmlspecialchars($_SESSION['username']) ?>
            <span class="user-role"><?= htmlspecialchars($_SESSION['role']) ?></span>
        </span>
        <button type="button" class="theme-toggle" id="themeToggle" onclick="toggleTheme()">🌙 Dark Mode</button>
        <a href="logout.php" class="btn-logout" onclick="return confirm('Yakin ingin logout?')">Logout</a>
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

<?php if ($page === 'tambah'): ?>
<?php if (empty($_SESSION['peserta_id'])): ?>
<!-- FORM CREATE (Khusus akun peserta baru sebelum terdaftar) -->
<div class="card">
    <h3>Form Registrasi Peserta Baru</h3>
    <form method="POST" action="index.php" class="form-grid" autocomplete="off">
        <input type="text" name="nama" placeholder="Nama Lengkap" autocomplete="off" required>
        <input type="text" name="nim" placeholder="NIM (maks 11 karakter)" maxlength="11" autocomplete="off" required>
        <input type="email" name="email" placeholder="Email" autocomplete="off" required>
        <input type="text" name="no_hp" placeholder="No. HP (Opsional)" autocomplete="off">
        <select name="divisi_id" required>
            <option value="">-- Pilih Divisi --</option>
            <?php foreach ($daftar_divisi as $div): ?>
                <option value="<?= $div['divisi_id'] ?>"><?= htmlspecialchars($div['nama_divisi']) ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit" name="tambah">Daftar</button>
    </form>
</div>
<?php endif; ?>

<?php if (!$is_admin && $data_saya): ?>
<!-- DATA PENDAFTARAN MILIK PESERTA SENDIRI -->
<div class="card">
    <h3>Data Pendaftaran Saya</h3>
    <div class="detail-grid">
        <div class="detail-item">
            <span class="detail-label">Nama Lengkap</span>
            <span class="detail-value"><?= htmlspecialchars($data_saya['nama_peserta']) ?></span>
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
            <span class="detail-value"><?= htmlspecialchars($data_saya['nama_divisi']) ?></span>
        </div>
        <div class="detail-item">
            <span class="detail-label">Tanggal Daftar</span>
            <span class="detail-value"><?= htmlspecialchars($data_saya['tanggal_daftar'] ?? '-') ?></span>
        </div>
        <div class="detail-item">
            <span class="detail-label">Tagihan Komitmen</span>
            <span class="detail-value">Rp<?= number_format($data_saya['jumlah_bayar'], 0, ',', '.') ?></span>
        </div>
        <div class="detail-item">
            <span class="detail-label">Status Pembayaran</span>
            <span class="detail-value">
                <?php if ($data_saya['status_pembayaran'] == 'Lunas'): ?>
                    <span class="badge-lunas">Lunas</span>
                <?php else: ?>
                    <span class="badge-belum">Belum lunas</span>
                <?php endif; ?>
            </span>
        </div>
        <div class="detail-item">
            <span class="detail-label">Tanggal Bayar</span>
            <span class="detail-value"><?= htmlspecialchars($data_saya['tanggal_bayar'] ?? '-') ?></span>
        </div>
    </div>
    <?php if ($data_saya['status_pembayaran'] !== 'Lunas'): ?>
    <form method="POST" action="index.php" class="payment-form">
        <div>
            <label for="nominal_bayar">Nominal pembayaran (Rp)</label>
            <input type="number" id="nominal_bayar" name="nominal_bayar" min="15000" max="15000" step="1" value="15000" required>
        </div>
        <button type="submit" name="bayar_peserta">Bayar Rp15.000</button>
    </form>
    <?php endif; ?>
</div>
<?php endif; ?>
<?php endif; ?>

<?php if ($is_admin && $page === 'daftar'): ?>
<!-- TABEL READ, UPDATE, DELETE (Khusus Admin) -->
<div class="card">
    <h3>Daftar Peserta & Status Pembayaran Komitmen</h3>
    <form method="GET" action="index.php" class="filter-bar" autocomplete="off">
        <input type="hidden" name="page" value="daftar">
        <input type="text" name="filter_nim" placeholder="Cari berdasarkan NIM..." value="<?= htmlspecialchars($filter_nim) ?>" autocomplete="off">
        <select name="filter_divisi">
            <option value="">-- Semua Divisi --</option>
            <?php foreach ($daftar_divisi as $div): ?>
                <option value="<?= $div['divisi_id'] ?>" <?= $filter_divisi === (int)$div['divisi_id'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($div['nama_divisi']) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <select name="filter_status">
            <option value="">-- Semua Status --</option>
            <option value="Lunas" <?= $filter_status === 'Lunas' ? 'selected' : '' ?>>Lunas</option>
            <option value="Belum lunas" <?= $filter_status === 'Belum lunas' ? 'selected' : '' ?>>Belum lunas</option>
        </select>
        <div class="filter-actions">
            <button type="submit">Filter</button>
            <a href="index.php?page=daftar" class="btn-reset">Reset</a>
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
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            <?php if (pg_num_rows($data_pendaftar) === 0): ?>
            <tr>
                <td colspan="9" class="empty-row">Tidak ada data pendaftar yang sesuai dengan filter.</td>
            </tr>
            <?php endif; ?>
            <?php $no = 1; while ($row = pg_fetch_assoc($data_pendaftar)): ?>
            <tr>
                <td><?= $no++ ?></td>
                <td>
                    <b><?= htmlspecialchars($row['nama_peserta']) ?></b><br>
                    <small><?= htmlspecialchars($row['email']) ?> | <?= htmlspecialchars($row['no_hp'] ?? '-') ?></small>
                </td>
                <td><?= htmlspecialchars($row['nim']) ?></td>
                <td><b><?= htmlspecialchars($row['nama_divisi']) ?></b></td>
                <td><?= htmlspecialchars($row['tanggal_daftar'] ?? '-') ?></td>
                <td>Rp<?= number_format($row['jumlah_bayar'], 0, ',', '.') ?></td>
                <td>
                    <?php if ($row['status_pembayaran'] == 'Lunas'): ?>
                        <span class="badge-lunas">Lunas</span>
                    <?php else: ?>
                        <span class="badge-belum">Belum lunas</span>
                    <?php endif; ?>
                </td>
                <td><?= $row['tanggal_bayar'] ?? '-' ?></td>
                <td>
                    <button type="button" class="btn-aksi btn-edit" 
                        onclick="bukaModalEdit(
                            '<?= $row['peserta_id'] ?>',
                            '<?= $row['pendaftaran_id'] ?>',
                            '<?= htmlspecialchars($row['nama_peserta'], ENT_QUOTES) ?>',
                            '<?= htmlspecialchars($row['nim'], ENT_QUOTES) ?>',
                            '<?= htmlspecialchars($row['email'], ENT_QUOTES) ?>',
                            '<?= htmlspecialchars($row['no_hp'] ?? '', ENT_QUOTES) ?>',
                            '<?= $row['divisi_id'] ?>'
                        )">Edit</button>

                    <?php if ($row['status_pembayaran'] != 'Lunas'): ?>
                        <a class="btn-aksi btn-lunas" href="?page=daftar&lunasi=<?= $row['pembayaran_id'] ?>" onclick="return confirm('Konfirmasi pelunasan Rp<?= number_format($row['jumlah_bayar'], 0, ',', '.') ?>?')">Lunasi</a>
                    <?php endif; ?>

                    <a class="btn-aksi btn-hapus" href="?page=daftar&hapus=<?= $row['peserta_id'] ?>" onclick="return confirm('Hapus peserta ini beserta data pendaftaran & pembayarannya?')">Hapus</a>
                </td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
    </div>
</div>

<!-- MODAL POP-UP EDIT DATA PESERTA & DIVISI -->
<div id="modalEdit" class="modal">
    <div class="modal-content">
        <h3>Edit Data Peserta & Divisi</h3>
        <form method="POST" action="index.php?page=daftar" autocomplete="off">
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
            <select name="divisi_id" id="edit_divisi_id" required>
                <?php foreach ($daftar_divisi as $div): ?>
                    <option value="<?= $div['divisi_id'] ?>"><?= htmlspecialchars($div['nama_divisi']) ?></option>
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
function bukaModalEdit(pesertaId, pendaftaranId, nama, nim, email, noHp, divisiId) {
    document.getElementById('edit_peserta_id').value = pesertaId;
    document.getElementById('edit_pendaftaran_id').value = pendaftaranId;
    document.getElementById('edit_nama').value = nama;
    document.getElementById('edit_nim').value = nim;
    document.getElementById('edit_email').value = email;
    document.getElementById('edit_no_hp').value = noHp;
    document.getElementById('edit_divisi_id').value = divisiId;
    document.getElementById('modalEdit').style.display = 'block';
}

function tutupModal(idModal) {
    document.getElementById(idModal).style.display = 'none';
}

window.onclick = function(event) {
    if (event.target.classList.contains('modal')) {
        event.target.style.display = 'none';
    }
}
</script>
<?php endif; ?>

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