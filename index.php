<?php
include 'db.php';

$page = (isset($_GET['page']) && $_GET['page'] === 'daftar') ? 'daftar' : 'tambah';

// --- 1. CREATE: Tambah Peserta + Pendaftaran + Tagihan Pembayaran ---
if (isset($_POST['tambah'])) {
    $nama   = $_POST['nama'];
    $nim    = $_POST['nim'];
    $email  = $_POST['email'];
    $no_hp  = !empty($_POST['no_hp']) ? $_POST['no_hp'] : null;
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

        pg_query($conn, "COMMIT");
        header("Location: index.php?pesan=berhasil_tambah");
        exit;
    } catch (Exception $e) {
        pg_query($conn, "ROLLBACK");
        $error = "Gagal mendaftar: " . $e->getMessage();
    }
}

// --- 2A. UPDATE DATA PESERTA & DIVISI ---
if (isset($_POST['update_peserta'])) {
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

// --- 2B. UPDATE PELUNASAN PEMBAYARAN ---
if (isset($_GET['lunasi'])) {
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

// --- 3. DELETE: Hapus Data Pendaftaran ---
if (isset($_GET['hapus'])) {
    $peserta_id = (int) $_GET['hapus'];

    pg_query($conn, "BEGIN");
    try {
        $res = pg_query_params($conn, "SELECT Pendaftaran_ID FROM Pendaftaran WHERE Peserta_ID = $1", [$peserta_id]);
        if ($row = pg_fetch_assoc($res)) {
            $pendaftaran_id = $row['pendaftaran_id'];
            pg_query_params($conn, "DELETE FROM Pembayaran WHERE Pendaftaran_ID = $1", [$pendaftaran_id]);
            pg_query_params($conn, "DELETE FROM Pendaftaran WHERE Pendaftaran_ID = $1", [$pendaftaran_id]);
        }
        pg_query_params($conn, "DELETE FROM Peserta WHERE Peserta_ID = $1", [$peserta_id]);

        pg_query($conn, "COMMIT");
        header("Location: index.php?page=daftar&pesan=berhasil_hapus");
        exit;
    } catch (Exception $e) {
        pg_query($conn, "ROLLBACK");
        $error = "Gagal menghapus data: " . $e->getMessage();
    }
}

// --- MENANGKAP NOTIFIKASI STATUS DARI URL ---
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
            $pesan_sukses = "Pelunasan berhasil dicatat.";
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

$data_pendaftar = null;
if ($page === 'daftar') {
    $query_read = "SELECT 
                    p.Peserta_ID, p.Nama_Peserta, p.NIM, p.Email, p.No_HP,
                    pd.Pendaftaran_ID, pd.Divisi_ID, pd.Tanggal_Daftar,
                    d.Nama_Divisi,
                    pb.Pembayaran_ID, pb.Jumlah_Bayar, pb.Status_Pembayaran, pb.Tanggal_Bayar
                   FROM Peserta p
                   JOIN Pendaftaran pd ON p.Peserta_ID = pd.Peserta_ID
                   JOIN Divisi d ON pd.Divisi_ID = d.Divisi_ID
                   JOIN Pembayaran pb ON pd.Pendaftaran_ID = pb.Pendaftaran_ID
                   ORDER BY p.Peserta_ID DESC";
    $data_pendaftar = pg_query($conn, $query_read);
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>CRUD Pendaftaran & Pembayaran - Korpus Institute 2026</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 25px; background: #f4f7fb; color: #222; }
        h2 { color: #034caa; }
        .card { background: #fff; padding: 20px; border-radius: 8px; box-shadow: 0 2px 6px rgba(0,0,0,0.08); margin-bottom: 20px; }
        input, select, button { padding: 8px 12px; margin: 5px 0; border: 1px solid #ccc; border-radius: 4px; font-size: 14px; }
        button { background: #034caa; color: #fff; border: none; cursor: pointer; font-weight: bold; }
        button:hover { background: #02367a; }
        table { width: 100%; border-collapse: collapse; background: #fff; }
        th, td { padding: 10px; border: 1px solid #ddd; text-align: left; font-size: 14px; }
        th { background: #034caa; color: #fff; }
        .badge-lunas { background: #d4edda; color: #155724; padding: 4px 8px; border-radius: 4px; font-weight: bold; display: inline-block; }
        .badge-belum { background: #f8d7da; color: #721c24; padding: 4px 8px; border-radius: 4px; font-weight: bold; display: inline-block; }
        .btn-aksi { text-decoration: none; padding: 6px 10px; border-radius: 4px; font-size: 12px; color: #fff; border: none; cursor: pointer; display: inline-block; margin-right: 3px; font-weight: bold; }
        .btn-edit { background: #f0ad4e; color: #222; }
        .btn-lunas { background: #28a745; }
        .btn-hapus { background: #dc3545; }
        
        /* Styling Navigasi */
        .nav-bar { display: flex; gap: 10px; margin-bottom: 20px; border-bottom: 2px solid #dce3ee; padding-bottom: 12px; }
        .nav-link { text-decoration: none; padding: 10px 18px; border-radius: 6px; font-size: 14px; font-weight: bold; color: #034caa; background: #fff; border: 1px solid #cdd8e8; transition: background 0.15s, color 0.15s; }
        .nav-link:hover { background: #e8f0fc; }
        .nav-link.active { background: #034caa; color: #fff; border-color: #034caa; }

        /* Styling Kotak Notifikasi */
        .alert-sukses { background: #d4edda; color: #155724; padding: 12px 16px; border-radius: 6px; margin-bottom: 15px; border: 1px solid #c3e6cb; display: flex; justify-content: space-between; align-items: center; }
        .alert-error { background: #f8d7da; color: #721c24; padding: 12px 16px; border-radius: 6px; margin-bottom: 15px; border: 1px solid #f5c6cb; }
        .close-alert { background: none; border: none; color: inherit; font-size: 18px; font-weight: bold; cursor: pointer; padding: 0 4px; margin: 0; }
        .close-alert:hover { background: none; opacity: 0.7; }

        /* Styling Modal Pop-up Edit */
        .modal { display: none; position: fixed; z-index: 999; left: 0; top: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.5); }
        .modal-content { background-color: #fff; margin: 8% auto; padding: 22px; border-radius: 8px; width: 90%; max-width: 420px; box-shadow: 0 4px 12px rgba(0,0,0,0.2); }
        .modal-content h3 { margin-top: 0; color: #034caa; }
        .modal-content label { display: block; font-size: 13px; font-weight: bold; margin-top: 8px; }
        .modal-content input, .modal-content select { width: 100%; box-sizing: border-box; }
        .modal-footer { margin-top: 16px; text-align: right; }
        .btn-batal { background: #6c757d; margin-right: 6px; }
    </style>
</head>
<body>

<h2>Sistem Pendaftaran & Uang Komitmen — Korpus Institute 2026</h2>

<nav class="nav-bar">
    <a href="index.php" class="nav-link <?= $page === 'tambah' ? 'active' : '' ?>">Tambah Pendaftar</a>
    <a href="index.php?page=daftar" class="nav-link <?= $page === 'daftar' ? 'active' : '' ?>">Daftar Pendaftar</a>
</nav>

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
<!-- FORM CREATE -->
<div class="card">
    <h3>Form Registrasi Peserta Baru</h3>
    <form method="POST" action="index.php">
        <input type="text" name="nama" placeholder="Nama Lengkap" required>
        <input type="text" name="nim" placeholder="NIM (maks 11 karakter)" maxlength="11" required>
        <input type="email" name="email" placeholder="Email" required>
        <input type="text" name="no_hp" placeholder="No. HP (Opsional)">
        <select name="divisi_id" required>
            <option value="">-- Pilih Divisi --</option>
            <?php foreach ($daftar_divisi as $div): ?>
                <option value="<?= $div['divisi_id'] ?>"><?= htmlspecialchars($div['nama_divisi']) ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit" name="tambah">Daftar & Buat Tagihan</button>
    </form>
</div>
<?php endif; ?>

<?php if ($page === 'daftar'): ?>
<!-- TABEL READ, UPDATE, DELETE -->
<div class="card">
    <h3>Daftar Peserta & Status Pembayaran Komitmen</h3>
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
                        <a class="btn-aksi btn-lunas" href="?page=daftar&lunasi=<?= $row['pembayaran_id'] ?>" onclick="return confirm('Konfirmasi pelunasan Rp15.000?')">Lunasi</a>
                    <?php endif; ?>

                    <a class="btn-aksi btn-hapus" href="?page=daftar&hapus=<?= $row['peserta_id'] ?>" onclick="return confirm('Hapus peserta ini beserta data pendaftaran & pembayarannya?')">Hapus</a>
                </td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</div>

<!-- MODAL POP-UP EDIT DATA PESERTA & DIVISI -->
<div id="modalEdit" class="modal">
    <div class="modal-content">
        <h3>Edit Data Peserta & Divisi</h3>
        <form method="POST" action="index.php?page=daftar">
            <input type="hidden" name="peserta_id" id="edit_peserta_id">
            <input type="hidden" name="pendaftaran_id" id="edit_pendaftaran_id">

            <label>Nama Lengkap</label>
            <input type="text" name="nama" id="edit_nama" required>

            <label>NIM</label>
            <input type="text" name="nim" id="edit_nim" maxlength="11" required>

            <label>Email</label>
            <input type="email" name="email" id="edit_email" required>

            <label>No. HP</label>
            <input type="text" name="no_hp" id="edit_no_hp">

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

</body>
</html>