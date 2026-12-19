<?php
// Aksi edit denah (khusus admin): semua lewat POST + token CSRF
require_once __DIR__ . '/../includes/init.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('pages/ruangan.php');
}
csrf_check();

$gedungId = (int) ($_POST['gedung_id'] ?? 0);
$lantai   = (int) ($_POST['lantai'] ?? 0);
$aksi     = $_POST['aksi'] ?? '';
$gedung   = db_one('SELECT id, nama_gedung FROM gedung WHERE id = ?', 'i', [$gedungId]);
if (!$gedung || $lantai < 1) {
    flash('danger', 'Gedung atau lantai tidak valid.');
    redirect('pages/ruangan.php');
}
if (!denah_tabel_ada()) {
    flash('danger', 'Tabel denah belum ada. Import database_update.sql terlebih dahulu.');
    redirect('pages/ruangan.php?' . http_build_query(['gedung_id' => $gedungId, 'lantai' => $lantai]));
}

$kembali = function (int $sel = 0) use ($gedungId, $lantai): string {
    $q = ['gedung_id' => $gedungId, 'lantai' => $lantai, 'edit' => 1];
    if ($sel > 0) {
        $q['sel'] = $sel;
    }
    return 'pages/ruangan.php?' . http_build_query($q) . ($sel > 0 ? '#editor' : '#denah');
};

// ---- Mulai edit: salin tata letak bawaan ke database ----
if ($aksi === 'inisialisasi') {
    $berhasil = denah_inisialisasi($gedung, $lantai);
    flash($berhasil ? 'success' : 'danger', $berhasil ? 'Mode edit denah aktif. Klik kotak untuk mengaturnya.' : 'Gagal menyiapkan denah.');
    redirect($kembali());
}

// ---- Kembalikan ke bawaan ----
if ($aksi === 'reset') {
    db_exec('DELETE FROM denah_sel WHERE gedung_id = ? AND lantai = ?', 'ii', [$gedungId, $lantai]);
    db_exec('DELETE FROM denah_lantai WHERE gedung_id = ? AND lantai = ?', 'ii', [$gedungId, $lantai]);
    flash('success', 'Denah lantai ' . $lantai . ' dikembalikan ke tata letak bawaan.');
    redirect('pages/ruangan.php?' . http_build_query(['gedung_id' => $gedungId, 'lantai' => $lantai]));
}

// Aksi lain butuh denah yang sudah ada di database
if (!denah_muat_db($gedungId, $lantai) && !denah_inisialisasi($gedung, $lantai)) {
    flash('danger', 'Denah lantai ini belum bisa diedit.');
    redirect('pages/ruangan.php?' . http_build_query(['gedung_id' => $gedungId, 'lantai' => $lantai]));
}

// ---- Tambah baris (2 slot: kiri + kanan) ----
if ($aksi === 'tambah_baris') {
    foreach (['kiri', 'kanan'] as $sisi) {
        $urut = (int) db_val('SELECT COALESCE(MAX(urutan), 0) FROM denah_sel WHERE gedung_id = ? AND lantai = ? AND sisi = ?', 'iis', [$gedungId, $lantai, $sisi]);
        db_exec("INSERT INTO denah_sel (gedung_id, lantai, sisi, urutan, span, tipe) VALUES (?, ?, ?, ?, 1, 'kosong')", 'iisi', [$gedungId, $lantai, $sisi, $urut + 1]);
    }
    flash('success', 'Baris baru ditambahkan. Klik kotak putus-putus untuk mengisinya.');
    redirect($kembali());
}

// ---- Pintu masuk ----
if ($aksi === 'masuk') {
    $sekarang = (int) db_val('SELECT ada_masuk FROM denah_lantai WHERE gedung_id = ? AND lantai = ?', 'ii', [$gedungId, $lantai]);
    db_exec('INSERT INTO denah_lantai (gedung_id, lantai, ada_masuk) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE ada_masuk = VALUES(ada_masuk)',
            'iii', [$gedungId, $lantai, $sekarang ? 0 : 1]);
    flash('success', $sekarang ? 'Pintu masuk dihapus dari denah.' : 'Pintu masuk ditambahkan di bagian atas koridor.');
    redirect($kembali());
}

// ---- Aksi yang menyasar satu kotak ----
$selId = (int) ($_POST['sel_id'] ?? 0);
$sel   = db_one('SELECT * FROM denah_sel WHERE id = ? AND gedung_id = ? AND lantai = ?', 'iii', [$selId, $gedungId, $lantai]);
if (!$sel) {
    flash('danger', 'Kotak denah tidak ditemukan.');
    redirect($kembali());
}

if ($aksi === 'hapus_sel') {
    db_exec('DELETE FROM denah_sel WHERE id = ?', 'i', [$selId]);
    flash('success', 'Kotak dihapus dari denah.');
    redirect($kembali());
}

if ($aksi === 'geser') {
    $naik = ($_POST['arah'] ?? '') === 'naik';
    $tetangga = db_one(
        'SELECT id, urutan FROM denah_sel WHERE gedung_id = ? AND lantai = ? AND sisi = ? AND urutan ' . ($naik ? '<' : '>') . ' ?
         ORDER BY urutan ' . ($naik ? 'DESC' : 'ASC') . ' LIMIT 1',
        'iisi',
        [$gedungId, $lantai, $sel['sisi'], (int) $sel['urutan']]
    );
    if ($tetangga) {
        db_exec('UPDATE denah_sel SET urutan = ? WHERE id = ?', 'ii', [(int) $tetangga['urutan'], $selId]);
        db_exec('UPDATE denah_sel SET urutan = ? WHERE id = ?', 'ii', [(int) $sel['urutan'], (int) $tetangga['id']]);
    }
    redirect($kembali($selId));
}

if ($aksi === 'simpan_sel') {
    $tipe = $_POST['tipe'] ?? '';
    $span = max(1, min(3, (int) ($_POST['span'] ?? 1)));
    $label = null;
    $ikon = null;
    $ruanganId = null;

    if ($tipe === 'ruangan') {
        $rid = (int) ($_POST['ruangan_id'] ?? 0);
        if ($rid > 0) {
            $r = db_one('SELECT id, nama_ruangan FROM ruangan WHERE id = ? AND gedung_id = ? AND lantai = ?', 'iii', [$rid, $gedungId, $lantai]);
            if (!$r) {
                flash('danger', 'Ruangan harus berada di gedung dan lantai yang sama dengan denah.');
                redirect($kembali($selId));
            }
            // Jika ruangan sudah dipakai kotak lain, pindahkan (kotak lama menjadi kosong)
            db_exec("UPDATE denah_sel SET tipe = 'kosong', label = NULL, ikon = NULL, ruangan_id = NULL
                     WHERE gedung_id = ? AND lantai = ? AND ruangan_id = ? AND id <> ?", 'iiii', [$gedungId, $lantai, $rid, $selId]);
            $ruanganId = $rid;
            $label = $r['nama_ruangan'];
        } else {
            $label = $sel['tipe'] === 'ruangan' && $sel['label'] !== null ? $sel['label'] : null;   // slot menunggu ruangan
        }
    } elseif ($tipe === 'fasilitas') {
        $label = trim($_POST['label_fas'] ?? '');
        if ($label === '' || mb_strlen($label) > 50) {
            flash('danger', 'Nama fasilitas wajib diisi (maksimal 50 karakter).');
            redirect($kembali($selId));
        }
        $label = mb_strtoupper($label);
        $ikon = in_array($_POST['ikon'] ?? '', ['lift', 'tangga', 'toilet', 'prodi', 'lab'], true) ? $_POST['ikon'] : null;
    } elseif ($tipe !== 'kosong') {
        flash('danger', 'Jenis kotak tidak valid.');
        redirect($kembali($selId));
    }

    db_exec('UPDATE denah_sel SET span = ?, tipe = ?, label = ?, ikon = ?, ruangan_id = ? WHERE id = ?',
            'isssii', [$span, $tipe, $label, $ikon, $ruanganId, $selId]);
    flash('success', 'Kotak denah disimpan.');
    redirect($kembali());
}

flash('danger', 'Aksi tidak dikenal.');
redirect($kembali());
