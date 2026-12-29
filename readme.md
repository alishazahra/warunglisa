# Warung Lisa - Sistem Informasi Daftar Menu & Ketersediaan Stok

Aplikasi web sederhana berbasis **PHP Native** dan **MySQL (PDO)** untuk menampilkan daftar menu makanan, minuman, dan camilan beserta informasi harga, sisa stok, dan status ketersediaan secara *real-time*.

---

## Fitur Utama

### Halaman Publik (`index.php`)
- Menampilkan katalog daftar menu dalam tata letak *grid* kartu yang responsif dengan palet warna *teal/emerald*.
- Pencarian menu berdasarkan **nama menu** atau **kode menu** (`WL-001`, dll.).
- Filter berdasarkan **kategori menu** (*Makanan Berat*, *Minuman*, *Camilan*).
- Indikator *badge* status otomatis (**Tersedia** / **Habis**) serta sisa stok porsi.

### Halaman Admin (`dashboard.php`)
- Autentikasi login aman menggunakan PHP *session* (`session_regenerate_id(true)`) dan verifikasi kata sandi ter-hash (`password_verify()`).
- Ringkasan statistik menu: **Total Menu**, **Tersedia**, dan **Habis**.
- Operasi **CRUD** lengkap (Tambah, Edit, dan Hapus menu) beserta fitur unggah/ganti foto menu (validasi ekstensi `JPG`, `JPEG`, `PNG`, `WEBP` dengan ukuran maks. `5 MB`).

---

## Teknologi yang Digunakan

- **Backend:** PHP Native (PDO dengan *Prepared Statements*)
- **Database:** MySQL / MariaDB (`db_warung_lisa`)
- **Frontend:** HTML5 & CSS3 (`style.css`)
- **Server Lokal:** XAMPP (Apache & MySQL)

---

## Struktur Berkas Proyek

Seluruh berkas proyek diletakkan dalam struktur folder datar (*flat*) di `D:\xampp\htdocs\warunglisa\`:

```text
warunglisa/
|-- koneksi.php        # Konfigurasi koneksi PDO ke database db_warung_lisa
|-- index.php          # Halaman publik daftar menu, pencarian & filter
|-- login.php          # Halaman login administrator
|-- logout.php         # Mengakhiri sesi administrator
|-- dashboard.php      # Halaman utama admin (statistik & tabel menu)
|-- tambah.php         # Form tambah menu baru & upload foto
|-- edit.php           # Form edit menu, stok, status & ganti foto
|-- hapus.php          # Proses hapus data menu berdasarkan ID
|-- style.css          # Stylesheet eksternal (tema teal/emerald)
|-- nasigoreng.jpg     # Foto menu WL-001 (Nasi Goreng Spesial)
|-- mieayam.jpg        # Foto menu WL-002 (Mie Ayam Bakso)
|-- esteh.jpg          # Foto menu WL-003 (Es Teh Manis)
|-- tahugoreng.jpg     # Foto menu WL-004 (Tahu Isi Pedas)
`-- README.md          # Dokumentasi proyek
```

---

## Akun Login Admin

Untuk masuk ke halaman **Dashboard Admin** (`http://localhost/warunglisa/login.php`), gunakan akun berikut:

- **Username:** `admin`
- **Password:** `lisa123`

---

## Cara Menjalankan di Lokal (XAMPP)

1. **Salin folder proyek**
   Pastikan folder `warunglisa` berada di dalam direktori `htdocs` XAMPP:
   `D:\xampp\htdocs\warunglisa\`

2. **Jalankan Apache & MySQL**
   Buka **XAMPP Control Panel**, lalu klik **Start** pada modul **Apache** dan **MySQL** hingga keduanya berwarna hijau.

3. **Buat dan impor database**
   - Buka browser dan akses `http://localhost/phpmyadmin`.
   - Buat database baru bernama **`db_warung_lisa`**.
   - Buka tab **SQL** pada database `db_warung_lisa`, lalu jalankan skrip berikut untuk membuat tabel dan data awal:

   ```sql
   CREATE DATABASE IF NOT EXISTS db_warung_lisa
     CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   USE db_warung_lisa;

   CREATE TABLE users (
       id INT AUTO_INCREMENT PRIMARY KEY,
       nama_lengkap VARCHAR(100) NOT NULL,
       username VARCHAR(50) NOT NULL UNIQUE,
       password VARCHAR(255) NOT NULL
   );

   CREATE TABLE kategori_menu (
       id INT AUTO_INCREMENT PRIMARY KEY,
       nama_kategori VARCHAR(50) NOT NULL
   );

   CREATE TABLE menu (
       id INT AUTO_INCREMENT PRIMARY KEY,
       kode_menu VARCHAR(20) NOT NULL UNIQUE,
       nama_menu VARCHAR(100) NOT NULL,
       kategori_id INT NOT NULL,
       harga INT NOT NULL,
       stok INT NOT NULL DEFAULT 0,
       status_ketersediaan ENUM('Tersedia', 'Habis') NOT NULL DEFAULT 'Tersedia',
       foto VARCHAR(255) DEFAULT NULL,
       CONSTRAINT fk_menu_kategori
           FOREIGN KEY (kategori_id) REFERENCES kategori_menu(id)
           ON UPDATE CASCADE ON DELETE RESTRICT
   );

   INSERT INTO kategori_menu (nama_kategori) VALUES
   ('Makanan Berat'), ('Minuman'), ('Camilan');

   INSERT INTO menu (kode_menu, nama_menu, kategori_id, harga, stok, status_ketersediaan, foto) VALUES
   ('WL-001', 'Nasi Goreng Spesial', 1, 15000, 12, 'Tersedia', 'nasigoreng.jpg'),
   ('WL-002', 'Mie Ayam Bakso', 1, 14000, 0, 'Habis', 'mieayam.jpg'),
   ('WL-003', 'Es Teh Manis', 2, 5000, 25, 'Tersedia', 'esteh.jpg'),
   ('WL-004', 'Tahu Isi Pedas', 3, 2000, 18, 'Tersedia', 'tahugoreng.jpg');

   -- Akun admin default (password di-hash menggunakan password_hash)
   INSERT INTO users (nama_lengkap, username, password)
   VALUES ('Admin Warung Lisa', 'admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi')
   ON DUPLICATE KEY UPDATE password = VALUES(password);
   ```

4. **Akses aplikasi di browser**
   - Halaman Publik: `http://localhost/warunglisa/index.php`
   - Login Admin: `http://localhost/warunglisa/login.php`

---

## Pembuat

- **Nama:** Alisha Zahra
- **NIM:** 2511102441088
- **Program Studi:** S1 Teknik Informatika - Universitas Muhammadiyah Kalimantan Timur
- **Mata Kuliah:** Pemrograman Web Dasar (2026)