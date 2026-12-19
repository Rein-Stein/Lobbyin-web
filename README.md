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
