# EVENTRA — Campus Event Management System

Website pendaftaran kegiatan kampus untuk mengelola agenda, kuota, peserta, dan status keikutsertaan. Proyek individu mata kuliah Pemrograman Web Dasar.

## Teknologi
HTML5, CSS3 Native, PHP Native, MySQL, PHP Session, PDO Prepared Statements.

## Fitur
- Register, login, logout; role mahasiswa dan admin.
- Password disimpan dengan `password_hash()` dan diverifikasi dengan `password_verify()`.
- Mahasiswa menjelajahi kegiatan, mencari dan memfilter kategori, melihat detail, mendaftar, membatalkan pendaftaran yang masih Menunggu, serta melihat status.
- Admin CRUD kegiatan dan kategori, upload poster, mengatur kuota, mencari peserta, dan memperbarui status Menunggu/Diterima/Ditolak.
- Kuota dihitung dari pendaftaran Menunggu dan Diterima; pendaftaran menggunakan transaksi dan row lock agar kuota tidak terlampaui pada pendaftaran bersamaan. Admin tidak dapat menurunkan kuota di bawah jumlah peserta aktif.
- Prepared Statements, validasi upload gambar, `htmlspecialchars()` untuk output.
- CSS responsif tanpa Bootstrap/Tailwind.

## Struktur direktori
```text
EVENTRA/
├── assets/
│   ├── css/style.css
│   └── uploads/
├── config/
│   └── koneksi.php
├── auth/
│   ├── login.php
│   ├── register.php
│   └── logout.php
├── pages/
│   ├── dashboard.php
│   ├── jelajah.php
│   ├── detail.php
│   ├── pendaftaran.php
│   ├── kegiatan.php
│   ├── kategori.php
│   └── peserta.php
├── database.sql
├── index.php
└── README.md
```

## Menjalankan di XAMPP
1. Jalankan Apache dan MySQL melalui XAMPP Control Panel.
2. Ekstrak folder `EVENTRA` ke `C:\xampp\htdocs\EVENTRA`.
3. Buka `http://localhost/phpmyadmin`.
4. Pilih **Import**, pilih file `EVENTRA/database.sql`, lalu jalankan impor.
5. Pastikan `config/koneksi.php` sesuai pengaturan MySQL. Default: host `localhost`, database `eventra_db`, user `root`, password kosong.
6. Buka `http://localhost/EVENTRA/`.

## Menjalankan di Laragon
1. Klik **Start All** di Laragon.
2. Ekstrak folder `EVENTRA` ke `C:\laragon\www\EVENTRA`.
3. Buka phpMyAdmin dan impor `database.sql`.
4. Periksa pengaturan koneksi di `config/koneksi.php`.
5. Buka `http://localhost/EVENTRA/`.

## Akun demo admin
- Email: `admin@eventra.local`
- Password: `password`

Mahasiswa mendaftar melalui halaman **Daftar Sekarang**.

## Catatan
- Folder `assets/uploads/` harus dapat ditulisi oleh PHP.
- Poster menerima JPG, PNG, dan WEBP maksimal 2 MB.
- Untuk produksi, ganti password demo, aktifkan HTTPS, dan tambahkan CSRF token pada seluruh formulir.
