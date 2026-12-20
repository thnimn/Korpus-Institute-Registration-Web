# Korpus Institute 2026 — Sistem Pendaftaran & Pembayaran Komitmen

Aplikasi web CRUD berbasis **PHP Native** dan **PostgreSQL** untuk mengelola pendaftaran peserta dan uang komitmen Korpus Institute 2026. Dilengkapi dengan sistem autentikasi berbasis peran (**Peserta** & **Panitia**), alur konfirmasi & verifikasi pembayaran, filter data, serta tampilan bertema **Neumorphism** dengan dukungan **Light Mode** dan **Dark Mode**.

---

## Struktur File

- `index.php` — Halaman utama aplikasi (dashboard tabel manajemen untuk `Panitia`, form pendaftaran peserta baru via `?mode=daftar`, serta kartu data diri & pembayaran untuk `Peserta`).
- `login.php` — Halaman pemilihan peran login (`Login sebagai Peserta` / `Login sebagai Panitia`) dan autentikasi langsung terhadap tabel `Peserta` dan `Panitia`.
- `logout.php` — Menghapus session login dan mengarahkan kembali ke `login.php`.
- `db.php` — File koneksi aktif ke database PostgreSQL `korpus_institute_web` *(diabaikan oleh `.gitignore`)*.
- `db.example.php` — Template konfigurasi koneksi database PostgreSQL (`korpus_institute_web`).
- `korpus_institute_web.sql` — File dump struktur 4 tabel utama (`Peserta`, `Panitia`, `Pendaftaran`, `Pembayaran`) beserta constraint dan data terbaru.

---

## Skema Database (`korpus_institute_web`)

1. **`Peserta`**: `Peserta_ID`, `Nama_Peserta`, `NIM`, `Email`, `No_HP`, `Username`, `Password`
2. **`Panitia`**: `Panitia_ID`, `Nama_Panitia`, `NIM`, `Email`, `Username`, `Password`
3. **`Pendaftaran`**: `Pendaftaran_ID`, `Peserta_ID` *(FK UNIQUE)*, `Panitia_ID` *(FK NULLABLE)*, `Tanggal_Daftar`, `Pilihan_Divisi` (`Reporter`, `Marcomm`, `Ilustrator`, `Fotografer`, `Layouter`), `Status_Pendaftaran` (`Terdaftar`, `Dibatalkan`)
4. **`Pembayaran`**: `Pembayaran_ID`, `Pendaftaran_ID` *(FK UNIQUE)*, `Panitia_ID` *(FK NULLABLE)*, `Jumlah_Bayar` (`15000.00`), `Status_Pembayaran` (`Lunas`, `Belum Lunas`, `Menunggu Verifikasi`), `Tanggal_Bayar`

---

## Persiapan & Cara Menjalankan

1. **Siapkan Database PostgreSQL**
   - Buat database bernama `korpus_institute_web` di PostgreSQL.
   - Import file `korpus_institute_web.sql` ke database tersebut.
2. **Konfigurasi Koneksi**
   - Salin `db.example.php` menjadi `db.php`, lalu sesuaikan `host`, `port`, `dbname` (`korpus_institute_web`), `user`, dan `password`.
3. **Jalankan Web**
   - Pastikan Apache (XAMPP) dan PostgreSQL berjalan.
   - Akses melalui browser: `http://localhost/korpus_institute_crud/` (otomatis diarahkan ke `login.php`).

---

## Cara Mencoba Aplikasi

Untuk mencoba sistem, buka `login.php`, pilih **Login sebagai Peserta**, lalu klik **Buat Akun & Daftar Peserta** (`index.php?mode=daftar`) untuk mendaftarkan peserta baru dan mendapatkan akun otomatis.

---

## Alur Penggunaan Web

### 1. Pemilihan Peran & Login (`login.php`)
- Saat pertama masuk, user memilih antara **Login sebagai Peserta** atau **Login sebagai Panitia**.
- **Login sebagai Peserta**: memverifikasi akun dari tabel `Peserta`, dan di bawah form login tersedia tautan **Buat Akun & Daftar Peserta** (`index.php?mode=daftar`) bagi peserta baru.
- **Login sebagai Panitia**: form login standar yang memverifikasi akun dari tabel `Panitia` tanpa opsi daftar akun.

### 2. Pendaftaran Peserta Baru (`index.php?mode=daftar`)
1. Isi **Nama Lengkap**, **NIM** (maks 11 karakter), **Email**, **No. HP** *(opsional)*, dan **Pilihan Divisi** (`Reporter`, `Marcomm`, `Ilustrator`, `Fotografer`, atau `Layouter`).
2. Klik **Daftar**. Sistem otomatis:
   - Membuat akun di tabel `Peserta` dengan `Username` = kata pertama nama (huruf awal kapital, sisanya huruf kecil; jika satu kata maka kata itu sendiri dengan huruf awal kapital) dan `Password` = NIM lengkap + huruf pertama nama dalam huruf kecil.
   - Menyimpan baris di `Pendaftaran` (`Panitia_ID = NULL`, `Tanggal_Daftar = CURRENT_DATE`, `Status_Pendaftaran = 'Terdaftar'`).
   - Membuat tagihan di `Pembayaran` (`Panitia_ID = NULL`, `Jumlah_Bayar = 15000.00`, `Status_Pembayaran = 'Belum Lunas'`, `Tanggal_Bayar = NULL`).
3. Peserta otomatis login ke akun barunya dan melihat **pop-up berisi Username dan Password baru** untuk keperluan login kembali.

### 3. Dashboard Peserta (`index.php`)
- Menampilkan kartu **Data Pendaftaran Saya** yang berisi data lengkap peserta tersebut saja (Nama, Username, NIM, Email, No. HP, Divisi Pilihan, Tanggal Daftar, Status Pendaftaran, Tagihan Komitmen, Status Pembayaran, dan Tanggal Bayar).
- Jika status masih **`Belum Lunas`**, peserta dapat memasukkan nominal pembayaran (`15000`) pada kolom pembayaran dan klik **Bayar**. Status akan berubah menjadi **`Menunggu Verifikasi`** hingga panitia memverifikasinya.

### 4. Dashboard Panitia (`index.php`)
- Langsung menampilkan tabel keseluruhan pendaftar (`JOIN Peserta`, `Pendaftaran`, `Pembayaran`, dan `LEFT JOIN Panitia`) tanpa form tambah peserta.
- **Filter Data**: Menyaring tabel berdasarkan **NIM**, **Divisi Pilihan**, dan **Status Pembayaran** (`Lunas`, `Belum Lunas`, `Menunggu Verifikasi`), atau klik **Reset**.
- **Aksi Manajemen Data**:
  - **Edit**: Memperbarui data peserta (`Nama`, `NIM`, `Email`, `No_HP`), `Pilihan_Divisi`, dan `Status_Pendaftaran` (`Terdaftar` / `Dibatalkan`).
  - **Verifikasi Pembayaran**: Mengubah status pembayaran menjadi **`Lunas`**, mengisi `Tanggal_Bayar` hari ini, dan mencatat `Panitia_ID` verifikator yang tampil di kolom **Verifikator**.
  - **Hapus**: Menghapus data peserta beserta pendaftaran dan pembayarannya (`ON DELETE CASCADE`).

### 5. Pengaturan Tema & Logout
- **Light / Dark Mode**: Klik tombol **🌙 Dark Mode** / **☀️ Light Mode** di kanan atas pada halaman login maupun dashboard (tersimpan di `localStorage`).
- **Logout**: Klik tombol **Logout** untuk mengakhiri sesi (`logout.php`) dan kembali ke `login.php`.
