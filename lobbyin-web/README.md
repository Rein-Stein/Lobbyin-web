# Lobbyin — Sistem Peminjaman Ruang Kelas

Aplikasi web peminjaman ruang kelas kampus untuk mahasiswa/dosen dan admin. **HTML5, CSS3 native, JavaScript native, PHP Native, dan MySQL (mysqli prepared statements). Tanpa framework CSS/JS** .

## Fitur utama

### Mahasiswa / Dosen
- Register, login, logout.
- **Alur booking 3 langkah:** pilih tanggal (kalender native) → pilih gedung, lantai, lalu ruangan pada **denah** (status Tersedia / Sebagian terisi / Terisi sesuai tanggal) → pilih sesi dan keperluan.
- Daftar ruangan per gedung dan lantai, dengan denah di bawahnya.
- Riwayat booking, pembatalan, dan catatan penggunaan ruangan dari admin.

### Admin
- Dashboard statistik, jam/tanggal realtime WITA.
- CRUD gedung dan ruangan (upload foto + catatan penggunaan).
- Halaman **Kelola ruangan**: pilih gedung dan lantai, daftar ruangan lantai itu tampil di atas, **denah lantai tersebut di bawahnya**. Ruangan yang ada di sketsa tetapi belum diinput tampil putus-putus; klik untuk menambahkannya.
- Memantau riwayat booking dan **membatalkan booking dengan alasan** (halaman Riwayat peminjaman → tombol Batalkan). Slot kembali tersedia di denah dan alasan tampil di halaman *Booking Saya* milik pemohon.
- **Edit denah:** di Kelola ruangan, tekan *Edit denah*. Kotak putus-putus bertanda + adalah slot yang bisa diisi dengan ruangan yang sudah dibuat. Admin juga bisa menambah baris (2 slot), mengganti kotak menjadi fasilitas umum atau kosong, mengubah tinggi kotak, menggeser urutan, menghapus kotak, mengatur pintu masuk, dan mengembalikan denah ke bawaan. Setelah menambah ruangan baru, admin langsung diarahkan ke mode edit denah.

### Aturan ketersediaan
- Slot = ruangan + tanggal + sesi. Booking langsung berstatus `Disetujui` lewat transaksi (`SELECT ... FOR UPDATE`).
- Sesi yang sudah dipesan atau sudah lewat hari ini tidak dapat dipilih.
- Zona waktu PHP dan MySQL: Asia/Makassar (WITA).

## Denah
Denah digambar di server dengan HTML + CSS Grid (`includes/denah.php`), tanpa JavaScript. Tata letak bawaan Gedung F lantai 1-3 mengikuti sketsa (fungsi `denah_konfigurasi()`); Lab Pemrograman dan Lab Hardware adalah ruangan yang bisa dibooking. Begitu admin mengedit sebuah lantai, tata letaknya disimpan di tabel `denah_sel` dan `denah_lantai`. Gedung tanpa sketsa otomatis memakai tata letak dua kolom.

## Instalasi baru
1. Salin folder `lobbyin-web` ke `C:\xampp\htdocs\`.
2. Jalankan Apache dan MySQL.
3. phpMyAdmin → Import `database.sql`.
4. Sesuaikan `config/koneksi.php` bila perlu, lalu buka `http://localhost/lobbyin-web/`.

## Memperbarui database lama
Jika muncul error `Unknown column 'catatan_penggunaan'`, database Anda masih versi lama:
1. phpMyAdmin → pilih database `lobbyin_web` → tab **Import**.
2. Import file **`database_update.sql`** (aman dijalankan berulang). File ini menambah kolom dan tabel yang kurang (termasuk status booking *Dibatalkan* dan tabel denah), mengubah booking Pending menjadi Disetujui, serta melengkapi ruangan Gedung F (GF-1.01 s.d. GF-3.04, Lab Pemrograman, Lab Hardware) tanpa menghapus data.

## Akun demo
| Peran | Username | Password |
|---|---|---|
| Admin | `admin` | `admin123` |
| Mahasiswa | `mahasiswa1` | `user123` |

## Struktur penting
```text
lobbyin-web/
├── assets/css/style.css
├── assets/js/app.js
├── assets/img/
├── assets/uploads/
├── auth/
├── config/koneksi.php
├── includes/               # denah.php (denah + ketersediaan), functions.php, header/footer
├── pages/
│   ├── booking_tambah.php
│   ├── booking_saya.php
│   ├── booking_kelola.php
│   └── ...
├── database.sql
├── database_update.sql
└── README.md
```

## Keamanan
- Password disimpan menggunakan `password_hash()` dan diverifikasi dengan `password_verify()`.
- Query database menggunakan prepared statements.
- Output HTML di-escape melalui `htmlspecialchars()`.
- Form POST menggunakan token CSRF.
- Upload gambar divalidasi tipe dan ukuran file.
- Akses admin diperiksa melalui session dan role.
