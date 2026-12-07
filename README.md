# Korpus Institute 2026 — Sistem Pendaftaran & Pembayaran Komitmen

Aplikasi web CRUD berbasis **PHP Native** dan **PostgreSQL** untuk mengelola pendaftaran peserta dan uang komitmen Korpus Institute 2026. Dilengkapi dengan sistem autentikasi berbasis role (**RBAC**: `admin` dan `peserta`), filter data, serta tampilan bertema **Neumorphism** dengan dukungan **Light Mode** dan **Dark Mode**.

---

## Struktur File

- `index.php` — Halaman utama aplikasi (tampilan tabel manajemen untuk `admin`, dan form pendaftaran + kartu data diri untuk `peserta`).
- `login.php` — Halaman login sebagai pintu masuk utama sistem.
- `logout.php` — Menghapus session login dan mengarahkan kembali ke `login.php`.
- `db.php` — File koneksi aktif ke database PostgreSQL *(diabaikan oleh `.gitignore`)*.
- `db.example.php` — Template konfigurasi koneksi database PostgreSQL.
- `database.sql` — File dump struktur tabel PostgreSQL beserta data awal dan akun dummy tabel `users`.

---

## Persiapan & Cara Menjalankan

1. **Siapkan Database PostgreSQL**
   - Buat database bernama `korpus_institute` di PostgreSQL.
   - Import file `database.sql` ke database tersebut.
2. **Konfigurasi Koneksi**
   - Salin `db.example.php` menjadi `db.php`, lalu sesuaikan `host`, `port`, `dbname`, `user`, dan `password`.
3. **Jalankan Web**
   - Pastikan Apache (XAMPP) dan PostgreSQL berjalan.
   - Akses melalui browser: `http://localhost/korpus_institute_crud/` (otomatis diarahkan ke `login.php`).

---

## Akun Dummy untuk Testing

| Role | Username | Password |
| :--- | :--- | :--- |
| `admin` | `Panitia` | `Panit123` |
| `peserta` | `peserta` | `peserta123` |

---

## Alur Penggunaan Web

### 1. Login (`login.php`)
- User yang belum login akan otomatis diarahkan ke `login.php` saat mencoba mengakses `index.php`.
- Masukkan `username` dan `password`. Sistem memverifikasi password menggunakan `password_verify()` dan menyimpan informasi sesi (`user_id`, `username`, `role`) ke `$_SESSION`.

### 2. Alur Penggunaan untuk Role `peserta`
1. Setelah login sebagai `peserta`, user langsung diarahkan ke **Form Registrasi Peserta Baru**.
2. Isi **Nama Lengkap**, **NIM** (maks 11 karakter), **Email**, **No. HP** *(opsional)*, dan pilih **Divisi**.
3. Klik **Daftar**. Sistem akan menyimpan data ke tabel `Peserta`, `Pendaftaran` (mencatat `Tanggal_Daftar` hari ini), dan membuat tagihan komitmen sebesar **Rp15.000** berstatus `Belum lunas` di tabel `Pembayaran`.
4. Setelah berhasil mendaftar, notifikasi sukses muncul dan di bawah form akan tampil kartu **Data Pendaftaran Saya** yang menampilkan data milik peserta tersebut saja (Nama, NIM, Email, No. HP, Divisi Pilihan, Tanggal Daftar, Tagihan, Status Pembayaran, dan Tanggal Bayar).
5. Peserta mengisi nominal **Rp15.000** pada kolom pembayaran lalu klik **Bayar Rp15.000**. Sistem mencatat pembayaran sebagai `Lunas`, memperbarui tanggal bayar, dan perubahan status langsung terlihat pada daftar admin.
6. Role `peserta` tidak dapat melihat daftar seluruh pendaftar maupun melakukan aksi Edit, Lunasi admin, atau Hapus.

### 3. Alur Penggunaan untuk Role `admin`
1. Setelah login sebagai `admin`, user langsung masuk ke halaman **Daftar Peserta & Status Pembayaran Komitmen**.
2. **Filter Data**: Admin dapat menyaring tabel berdasarkan **NIM**, **Divisi Pilihan**, dan **Status Pembayaran** (`Lunas` / `Belum lunas`), atau klik **Reset** untuk menampilkan semua data kembali.
3. **Aksi Manajemen Data**:
   - **Edit**: Membuka modal pop-up untuk memperbarui data diri peserta dan divisi pilihan.
   - **Lunasi**: Menandai pembayaran menjadi `Lunas` dan mencatat `Tanggal_Bayar` secara otomatis.
   - **Hapus**: Menghapus data peserta beserta catatan pendaftaran dan pembayarannya.

### 4. Pengaturan Tema & Logout
- **Light / Dark Mode**: Klik tombol **🌙 Dark Mode** / **☀️ Light Mode** di kanan atas pada halaman login maupun halaman utama. Pilihan tema tersimpan di `localStorage` browser.
- **Logout**: Klik tombol **Logout** di kanan atas untuk mengakhiri sesi (`logout.php`) dan kembali ke halaman `login.php`.
