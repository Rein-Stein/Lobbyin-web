<?php
// ============================================================
// Denah gedung (HTML + CSS Grid, dirender di server, tanpa JavaScript)
//
//  - denah_layout()        : tata letak per gedung & lantai (sesuai sketsa)
//  - denah_ketersediaan()  : status tiap ruangan pada tanggal tertentu
//  - render_denah()        : menggambar denah
//  - render_tab_gedung/lantai : pilihan gedung & lantai
// ============================================================

/** Samakan penulisan kode ruangan: "GF 1.01" / "gf-1.01" => "GF101" */
function norm_kode(string $kode): string
{
    return strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $kode));
}

/**
 * Tata letak denah. Sel kiri/kanan berupa daftar [tipe, label, span, ikon].
 *   room   = ruangan kelas (diambil dari database berdasarkan kode)
 *   fas    = fasilitas umum (lift, tangga, toilet, prodi, lab)
 *   kosong = area kosong
 * Jumlah span di kolom kiri dan kanan harus sama dengan 'baris'.
 */
function denah_konfigurasi(): array
{
    return [
        'gedung f' => [
            1 => [
                'masuk' => true, 'baris' => 4,
                'kiri'  => [['kosong', '', 1], ['room', 'GF-1.02', 1], ['fas', 'LIFT', 2, 'lift']],
                'kanan' => [['kosong', '', 1], ['room', 'GF-1.01', 1], ['room', 'Lab Pemrograman', 2]],
            ],
            2 => [
                'masuk' => false, 'baris' => 5,
                'kiri'  => [['room', 'GF-2.01', 1], ['fas', 'PRODI TI', 1, 'prodi'], ['fas', 'LIFT', 1, 'lift'],
                            ['fas', 'TOILET PEREMPUAN', 1, 'toilet'], ['fas', 'TOILET LAKI-LAKI', 1, 'toilet']],
                'kanan' => [['fas', 'TANGGA', 1, 'tangga'], ['room', 'GF-2.02', 1], ['fas', 'TANGGA', 1, 'tangga'],
                            ['fas', 'PRODI TEKNIK GEOLOGI', 2, 'prodi']],
            ],
            3 => [
                'masuk' => false, 'baris' => 5,
                'kiri'  => [['room', 'GF-3.02', 1], ['room', 'GF-3.01', 1], ['fas', 'LIFT', 1, 'lift'],
                            ['fas', 'TOILET PEREMPUAN', 1, 'toilet'], ['fas', 'TOILET LAKI-LAKI', 1, 'toilet']],
                'kanan' => [['room', 'GF-3.03', 1], ['room', 'GF-3.04', 1], ['fas', 'TANGGA', 1, 'tangga'],
                            ['room', 'Lab Hardware', 2]],
            ],
        ],
    ];
}

/** Daftar lantai yang tersedia untuk sebuah gedung (layout + data ruangan) */
function denah_daftar_lantai(string $namaGedung, int $gedungId): array
{
    $cfg    = denah_konfigurasi()[strtolower(trim($namaGedung))] ?? [];
    $lantai = array_keys($cfg);
    foreach (db_all('SELECT DISTINCT lantai FROM ruangan WHERE gedung_id = ?', 'i', [$gedungId]) as $r) {
        $lantai[] = (int) $r['lantai'];
    }
    $lantai = array_values(array_unique($lantai));
    sort($lantai);
    return $lantai ?: [1];
}

// ------------------------------------------------------------
// Tata letak denah: dari database (hasil edit admin) atau bawaan (sketsa)
//   Sel = ['id'=>?int, 'tipe'=>'room|fas|kosong', 'label'=>str, 'span'=>int, 'ikon'=>str, 'ruangan_id'=>?int]
//   room + ruangan_id null = slot ruangan yang belum diisi
// ------------------------------------------------------------
function denah_tabel_ada(): bool
{
    static $ada = null;
    if ($ada === null) {
        try {
            db_all('SELECT 1 FROM denah_sel LIMIT 1');
            db_all('SELECT 1 FROM denah_lantai LIMIT 1');
            $ada = true;
        } catch (Throwable $ex) {
            $ada = false;                       // database_update.sql belum diimport
        }
    }
    return $ada;
}

function denah_hitung_baris(array $layout): int
{
    return max(array_sum(array_column($layout['kiri'], 'span')), array_sum(array_column($layout['kanan'], 'span')), 1);
}

/** Layout hasil edit admin; null jika lantai ini belum pernah diedit */
function denah_muat_db(int $gedungId, int $lantai): ?array
{
    if (!denah_tabel_ada()) {
        return null;
    }
    $rows = db_all('SELECT * FROM denah_sel WHERE gedung_id = ? AND lantai = ? ORDER BY urutan, id', 'ii', [$gedungId, $lantai]);
    if (!$rows) {
        return null;
    }
    $layout = ['masuk' => (bool) db_val('SELECT ada_masuk FROM denah_lantai WHERE gedung_id = ? AND lantai = ?', 'ii', [$gedungId, $lantai]),
               'kiri' => [], 'kanan' => [], 'sumber' => 'db'];
    $map = ['ruangan' => 'room', 'fasilitas' => 'fas', 'kosong' => 'kosong'];
    foreach ($rows as $r) {
        $layout[$r['sisi']][] = [
            'id' => (int) $r['id'], 'tipe' => $map[$r['tipe']], 'label' => (string) $r['label'],
            'span' => max(1, (int) $r['span']), 'ikon' => (string) $r['ikon'],
            'ruangan_id' => $r['ruangan_id'] !== null ? (int) $r['ruangan_id'] : null,
        ];
    }
    $layout['baris'] = denah_hitung_baris($layout);
    return $layout;
}

/** Tata letak bawaan (konfigurasi sketsa, atau 2 kolom otomatis) dalam format sel */
function denah_bawaan(string $namaGedung, int $lantai, array $ruanganLantai): array
{
    $cfg = denah_konfigurasi()[strtolower(trim($namaGedung))][$lantai] ?? null;
    $layout = ['masuk' => false, 'kiri' => [], 'kanan' => [], 'sumber' => 'bawaan'];
    if ($cfg) {
        $layout['masuk'] = !empty($cfg['masuk']);
        foreach (['kiri', 'kanan'] as $sisi) {
            foreach ($cfg[$sisi] as $t) {
                $layout[$sisi][] = ['id' => null, 'tipe' => $t[0], 'label' => (string) $t[1], 'span' => (int) $t[2],
                                    'ikon' => (string) ($t[3] ?? ''), 'ruangan_id' => null];
            }
        }
    } else {
        $i = 0;
        foreach ($ruanganLantai as $r) {
            $sisi = $i++ % 2 === 0 ? 'kiri' : 'kanan';
            $layout[$sisi][] = ['id' => null, 'tipe' => 'room', 'label' => $r['nama_ruangan'], 'span' => 1, 'ikon' => '', 'ruangan_id' => null];
        }
        $kosong = ['id' => null, 'tipe' => 'kosong', 'label' => '', 'span' => 1, 'ikon' => '', 'ruangan_id' => null];
        $layout['kiri'] = $layout['kiri'] ?: [$kosong];
        while (count($layout['kanan']) < count($layout['kiri'])) {
            $layout['kanan'][] = $kosong;
        }
    }
    $layout['baris'] = denah_hitung_baris($layout);
    return $layout;
}

/** Hubungkan sel ruangan bawaan dengan data ruangan lewat kode (GF-1.01 = GF 1.01) */
function denah_cocokkan(array $layout, array $ruanganLantai): array
{
    $peta = [];
    foreach ($ruanganLantai as $r) {
        $peta[norm_kode($r['nama_ruangan'])] = (int) $r['id'];
    }
    foreach (['kiri', 'kanan'] as $sisi) {
        foreach ($layout[$sisi] as $i => $c) {
            if ($c['tipe'] === 'room' && $c['ruangan_id'] === null) {
                $layout[$sisi][$i]['ruangan_id'] = $peta[norm_kode($c['label'])] ?? null;
            }
        }
    }
    return $layout;
}

function denah_layout(array $gedung, int $lantai, array $ruanganLantai): array
{
    $db = denah_muat_db((int) $gedung['id'], $lantai);
    return $db ?? denah_cocokkan(denah_bawaan($gedung['nama_gedung'], $lantai, $ruanganLantai), $ruanganLantai);
}

/** Ruangan pada lantai itu yang belum punya posisi di denah */
function denah_belum_ditempatkan(array $gedung, int $lantai, array $ruanganLantai): array
{
    $layout = denah_layout($gedung, $lantai, $ruanganLantai);
    $dipakai = [];
    foreach (['kiri', 'kanan'] as $sisi) {
        foreach ($layout[$sisi] as $c) {
            if ($c['ruangan_id']) {
                $dipakai[$c['ruangan_id']] = true;
            }
        }
    }
    return array_values(array_filter($ruanganLantai, fn($r) => !isset($dipakai[(int) $r['id']])));
}

/** Salin tata letak bawaan ke database supaya bisa diedit admin */
function denah_inisialisasi(array $gedung, int $lantai): bool
{
    global $conn;
    if (!denah_tabel_ada()) {
        return false;
    }
    $gid = (int) $gedung['id'];
    if (denah_muat_db($gid, $lantai)) {
        return true;
    }
    $ruangan = db_all('SELECT id, nama_ruangan FROM ruangan WHERE gedung_id = ? AND lantai = ?', 'ii', [$gid, $lantai]);
    $layout  = denah_cocokkan(denah_bawaan($gedung['nama_gedung'], $lantai, $ruangan), $ruangan);
    $tipe    = ['room' => 'ruangan', 'fas' => 'fasilitas', 'kosong' => 'kosong'];
    try {
        $conn->begin_transaction();
        foreach (['kiri', 'kanan'] as $sisi) {
            foreach ($layout[$sisi] as $i => $c) {
                db_exec(
                    'INSERT INTO denah_sel (gedung_id, lantai, sisi, urutan, span, tipe, label, ikon, ruangan_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
                    'iisiisssi',
                    [$gid, $lantai, $sisi, $i + 1, $c['span'], $tipe[$c['tipe']],
                     $c['label'] !== '' ? $c['label'] : null, $c['ikon'] !== '' ? $c['ikon'] : null, $c['ruangan_id']]
                );
            }
        }
        db_exec('INSERT INTO denah_lantai (gedung_id, lantai, ada_masuk) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE ada_masuk = VALUES(ada_masuk)',
                'iii', [$gid, $lantai, $layout['masuk'] ? 1 : 0]);
        $conn->commit();
        return true;
    } catch (Throwable $ex) {
        $conn->rollback();
        return false;
    }
}

/**
 * Status ruangan pada tanggal tertentu.
 * return [ruangan_id => ['kosong' => n, 'total' => t, 'status' => tersedia|sebagian|penuh]]
 */
function denah_ketersediaan(int $gedungId, int $lantai, string $tanggal, array $sesiList): array
{
    $rows = db_all(
        "SELECT r.id AS ruangan_id, b.sesi_id
         FROM ruangan r
         LEFT JOIN booking b ON b.ruangan_id = r.id AND b.tanggal = ?
              AND b.status IN ('Pending','Disetujui','Selesai')
         WHERE r.gedung_id = ? AND r.lantai = ?",
        'sii',
        [$tanggal, $gedungId, $lantai]
    );
    $terpakai = [];
    foreach ($rows as $row) {
        $terpakai[(int) $row['ruangan_id']] = $terpakai[(int) $row['ruangan_id']] ?? [];
        if ($row['sesi_id'] !== null) {
            $terpakai[(int) $row['ruangan_id']][] = (int) $row['sesi_id'];
        }
    }
    $hasil = [];
    foreach ($terpakai as $ruanganId => $sesiIds) {
        $kosong = 0;
        foreach ($sesiList as $s) {
            if (!in_array((int) $s['id'], $sesiIds, true) && !sesi_lewat($s, $tanggal)) {
                $kosong++;
            }
        }
        $total = count($sesiList);
        $hasil[$ruanganId] = [
            'kosong' => $kosong,
            'total'  => $total,
            'status' => $kosong === 0 ? 'penuh' : ($kosong < $total ? 'sebagian' : 'tersedia'),
        ];
    }
    return $hasil;
}

// ------------------------------------------------------------
// Ikon kecil untuk fasilitas umum (SVG inline)
// ------------------------------------------------------------
function denah_ikon(string $nama): string
{
    $p = [
        'lift'   => '<rect x="5" y="3" width="14" height="18" rx="2"/><path d="M9 10l3-3 3 3M9 14l3 3 3-3"/>',
        'tangga' => '<path d="M4 20h4v-4h4v-4h4V8h4"/>',
        'toilet' => '<circle cx="8" cy="5" r="2"/><circle cx="16" cy="5" r="2"/><path d="M8 9v11M5 11h6M16 9v11M13 20h6l-3-9z"/>',
        'prodi'  => '<path d="M3 9l9-5 9 5-9 5zM7 12v4c0 1.5 2.2 3 5 3s5-1.5 5-3v-4"/>',
        'lab'    => '<rect x="3" y="5" width="18" height="11" rx="2"/><path d="M8 21h8M12 16v5"/>',
    ];
    return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'
        . ($p[$nama] ?? '') . '</svg>';
}

// ------------------------------------------------------------
// Pilihan gedung & lantai (tautan, bukan JavaScript)
// ------------------------------------------------------------
/** @param array $gedungList  baris gedung (id, nama_gedung) */
function render_tab_gedung(array $gedungList, int $aktifId, string $basePath, array $paramLain): void
{
    echo '<nav class="tabs" aria-label="Pilih gedung">';
    foreach ($gedungList as $g) {
        $q = array_merge($paramLain, ['gedung_id' => (int) $g['id'], 'lantai' => 1]);
        echo '<a class="tab' . ((int) $g['id'] === $aktifId ? ' aktif' : '') . '" href="' . e(url($basePath . '?' . http_build_query($q))) . '"'
            . ((int) $g['id'] === $aktifId ? ' aria-current="page"' : '') . '>' . e($g['nama_gedung']) . '</a>';
    }
    echo '</nav>';
}

function render_tab_lantai(array $lantaiList, int $aktif, string $basePath, array $paramLain): void
{
    echo '<nav class="tabs tabs-lantai" aria-label="Pilih lantai">';
    foreach ($lantaiList as $l) {
        $q = array_merge($paramLain, ['lantai' => (int) $l]);
        echo '<a class="tab' . ((int) $l === $aktif ? ' aktif' : '') . '" href="' . e(url($basePath . '?' . http_build_query($q))) . '"'
            . ((int) $l === $aktif ? ' aria-current="page"' : '') . '>Lantai ' . (int) $l . '</a>';
    }
    echo '</nav>';
}

// ------------------------------------------------------------
// Renderer denah
// ------------------------------------------------------------
function denah_url_edit(int $gedungId, int $lantai, int $sel = 0): string
{
    $q = ['gedung_id' => $gedungId, 'lantai' => $lantai, 'edit' => 1];
    if ($sel > 0) {
        $q['sel'] = $sel;
    }
    return url('pages/ruangan.php?' . http_build_query($q)) . ($sel > 0 ? '#editor' : '#denah');
}

/**
 * @param array $o  gedung (baris), lantai (int), ruangan (baris DB lantai itu),
 *                  mode ('booking'|'jelajah'|'admin'), tanggal (string|null),
 *                  ketersediaan (array), edit (bool), sel (int, sel terpilih saat edit)
 */
function render_denah(array $o): void
{
    $gedung   = $o['gedung'];
    $lantai   = (int) $o['lantai'];
    $mode     = $o['mode'] ?? 'jelajah';
    $tanggal  = $o['tanggal'] ?? null;
    $avail    = $o['ketersediaan'] ?? [];
    $ruangan  = $o['ruangan'];
    $edit     = !empty($o['edit']);

    $petaId = [];
    foreach ($ruangan as $r) {
        $petaId[(int) $r['id']] = $r;
    }
    $layout   = denah_layout($gedung, $lantai, $ruangan);
    $dipakai  = [];
    $masuk    = !empty($layout['masuk']);
    $awalKoridor = $masuk ? 2 : 1;

    echo '<div class="denah-bungkus' . ($edit ? ' denah-edit' : '') . '" id="denah">';
    echo '<div class="denah-judul"><strong>' . e($gedung['nama_gedung']) . '</strong><span>Lantai ' . $lantai
        . ($tanggal ? ' &middot; ' . e(tgl_indo($tanggal)) : '') . ($edit ? ' &middot; Mode edit' : '') . '</span></div>';
    echo '<div class="denah" style="--baris:' . (int) $layout['baris'] . '" role="group" aria-label="Denah ' . e($gedung['nama_gedung']) . ' lantai ' . $lantai . '">';

    foreach (['kiri' => 1, 'kanan' => 3] as $sisi => $kolom) {
        $baris = 1;
        foreach ($layout[$sisi] as $c) {
            $gaya  = 'grid-column:' . $kolom . ';grid-row:' . $baris . ' / span ' . $c['span'];
            $baris += $c['span'];
            $r = ($c['tipe'] === 'room' && $c['ruangan_id']) ? ($petaId[$c['ruangan_id']] ?? null) : null;
            if ($r) {
                $dipakai[(int) $r['id']] = true;
            }

            if ($edit) {
                echo denah_sel_edit($c, $r, $gaya, $o);
            } elseif ($c['tipe'] === 'kosong' || ($c['tipe'] === 'room' && !$r && $c['label'] === '')) {
                echo '<div class="sel sel-kosong" style="' . $gaya . '" aria-hidden="true"></div>';
            } elseif ($c['tipe'] === 'fas') {
                echo '<div class="sel sel-fas" style="' . $gaya . '">' . denah_ikon($c['ikon']) . '<span>' . e($c['label']) . '</span></div>';
            } else {
                echo denah_sel_ruangan($c['label'], $r, $gaya, $o, $avail);
            }
        }
        if ($baris - 1 < $layout['baris']) {         // sisi yang lebih pendek diisi area kosong
            echo '<div class="sel sel-kosong" style="grid-column:' . $kolom . ';grid-row:' . $baris . ' / -1" aria-hidden="true"></div>';
        }
    }

    if ($masuk) {
        echo '<div class="sel-masuk" style="grid-column:2;grid-row:1" aria-label="Pintu masuk"><span>MASUK</span><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 4v14M6 13l6 6 6-6"/></svg></div>';
    }
    echo '<div class="koridor" style="grid-column:2;grid-row:' . $awalKoridor . ' / -1"><span>KORIDOR</span></div>';
    echo '</div>';   // .denah

    // Ruangan terdaftar di lantai ini tetapi belum punya posisi pada denah
    $lain = array_filter($ruangan, fn($r) => !isset($dipakai[(int) $r['id']]));
    if ($lain) {
        echo '<div class="denah-lain"><small>Ruangan lain di lantai ini'
            . ($mode === 'admin' ? ' (belum ditempatkan di denah)' : '') . '</small><div class="denah-lain-daftar">';
        foreach ($lain as $r) {
            echo denah_sel_ruangan($r['nama_ruangan'], $r, '', $o, $avail);
        }
        echo '</div></div>';
    }

    echo '<ul class="legenda">';
    if ($mode === 'booking') {
        echo '<li><i class="lg lg-tersedia"></i>Tersedia</li><li><i class="lg lg-sebagian"></i>Sebagian sesi terisi</li><li><i class="lg lg-penuh"></i>Terisi</li>';
    } else {
        echo '<li><i class="lg lg-ruang"></i>Ruang kelas</li>';
    }
    if ($edit) {
        echo '<li><i class="lg lg-slot"></i>Slot kosong (klik untuk mengisi)</li>';
    }
    echo '<li><i class="lg lg-fas"></i>Fasilitas umum</li></ul>';
    echo '</div>';   // .denah-bungkus
}

/** Satu kotak ruangan pada denah (mode booking / jelajah / admin) */
function denah_sel_ruangan(string $label, ?array $r, string $gaya, array $o, array $avail): string
{
    $mode    = $o['mode'] ?? 'jelajah';
    $gedung  = $o['gedung'];
    $lantai  = (int) $o['lantai'];
    $tanggal = $o['tanggal'] ?? null;
    $style   = $gaya !== '' ? ' style="' . $gaya . '"' : '';

    // Ruangan ada di denah tetapi belum diinput admin
    if (!$r) {
        if ($mode === 'admin') {
            $href = url('pages/ruangan_tambah.php?' . http_build_query(['gedung_id' => (int) $gedung['id'], 'lantai' => $lantai, 'nama' => $label]));
            return '<a class="sel sel-ruang sel-belum" href="' . e($href) . '"' . $style . '><b>' . e($label) . '</b><small>+ Tambahkan</small></a>';
        }
        return '<div class="sel sel-ruang sel-belum"' . $style . '><b>' . e($label) . '</b><small>Belum tersedia</small></div>';
    }

    $id = (int) $r['id'];
    if ($mode === 'booking' && $tanggal) {
        $a      = $avail[$id] ?? ['status' => 'tersedia', 'kosong' => 0, 'total' => 0];
        $status = $a['status'];
        $teks   = ['tersedia' => 'Tersedia', 'sebagian' => 'Sebagian terisi', 'penuh' => 'Terisi'][$status];
        $info   = $status === 'penuh' ? 'Semua sesi terisi' : $a['kosong'] . ' dari ' . $a['total'] . ' sesi kosong';
        $isi    = '<b>' . e($r['nama_ruangan']) . '</b><em>' . $teks . '</em><small>' . $info . '</small>';
        if ($status === 'penuh') {
            return '<div class="sel sel-ruang st-penuh"' . $style . ' aria-label="' . e($r['nama_ruangan'] . ': terisi') . '">' . $isi . '</div>';
        }
        $href = url('pages/booking_tambah.php?' . http_build_query([
            'step' => 'sesi', 'tanggal' => $tanggal, 'gedung_id' => (int) $gedung['id'], 'lantai' => $lantai, 'ruangan_id' => $id,
        ]));
        return '<a class="sel sel-ruang st-' . $status . '" href="' . e($href) . '"' . $style . '>' . $isi . '</a>';
    }

    // Mode jelajah / admin: klik membawa ke kartu ruangan di daftar
    $isi = '<b>' . e($r['nama_ruangan']) . '</b><small>' . (int) $r['kapasitas'] . ' orang</small>';
    return '<a class="sel sel-ruang" href="#ruang-' . $id . '"' . $style . '>' . $isi . '</a>';
}

/** Kotak pada mode edit admin: semua kotak bisa diklik untuk diatur */
function denah_sel_edit(array $c, ?array $r, string $gaya, array $o): string
{
    $gedung = $o['gedung'];
    $href   = e(denah_url_edit((int) $gedung['id'], (int) $o['lantai'], (int) $c['id']));
    $aktif  = ((int) ($o['sel'] ?? 0) === (int) $c['id']) ? ' dipilih' : '';
    $style  = ' style="' . $gaya . '"';
    if ($c['tipe'] === 'fas') {
        return '<a class="sel sel-fas sel-edit' . $aktif . '" href="' . $href . '"' . $style . '>' . denah_ikon($c['ikon']) . '<span>' . e($c['label']) . '</span></a>';
    }
    if ($c['tipe'] === 'room' && $r) {
        return '<a class="sel sel-ruang sel-edit' . $aktif . '" href="' . $href . '"' . $style . '><b>' . e($r['nama_ruangan']) . '</b><small>Ubah</small></a>';
    }
    $ket = ($c['tipe'] === 'room' && $c['label'] !== '') ? 'Isi: ' . $c['label'] : 'Isi slot';
    return '<a class="sel sel-slot' . $aktif . '" href="' . $href . '"' . $style . '><b>+</b><small>' . e($ket) . '</small></a>';
}

// ------------------------------------------------------------
// Panel edit denah (khusus admin): alat, pilihan kotak, dan formulir
// ------------------------------------------------------------
function denah_hidden(string $aksi, int $gedungId, int $lantai, array $extra = []): string
{
    $h = csrf_field() . '<input type="hidden" name="aksi" value="' . e($aksi) . '">'
       . '<input type="hidden" name="gedung_id" value="' . $gedungId . '"><input type="hidden" name="lantai" value="' . $lantai . '">';
    foreach ($extra as $k => $v) {
        $h .= '<input type="hidden" name="' . e($k) . '" value="' . e($v) . '">';
    }
    return $h;
}

function render_denah_editor(array $gedung, int $lantai, array $ruanganLantai, int $selId): void
{
    $gid    = (int) $gedung['id'];
    $aksi   = e(url('pages/denah_aksi.php'));
    $layout = denah_muat_db($gid, $lantai);
    if (!$layout) {
        return;
    }
    $semua = array_merge($layout['kiri'], $layout['kanan']);
    $cell = null;
    foreach (['kiri', 'kanan'] as $sisi) {
        foreach ($layout[$sisi] as $i => $c) {
            if ((int) $c['id'] === $selId) {
                $cell = $c + ['sisi' => $sisi, 'no' => $i + 1];
            }
        }
    }
    $dipakai = [];
    foreach ($semua as $c) {
        if ($c['ruangan_id']) {
            $dipakai[$c['ruangan_id']] = (int) $c['id'];
        }
    }

    echo '<div class="denah-tools card">';
    echo '<form method="post" action="' . $aksi . '">' . denah_hidden('tambah_baris', $gid, $lantai)
        . '<button type="submit" class="btn btn-sm btn-primary">+ Tambah baris (2 slot)</button></form>';
    echo '<form method="post" action="' . $aksi . '">' . denah_hidden('masuk', $gid, $lantai)
        . '<button type="submit" class="btn btn-sm btn-ghost">Pintu masuk: ' . (!empty($layout['masuk']) ? 'Ada (klik untuk hapus)' : 'Tidak ada (klik untuk tambah)') . '</button></form>';
    echo '<form method="post" action="' . $aksi . '" onsubmit="return confirm(\'Kembalikan denah lantai ini ke tata letak bawaan? Penempatan ruangan akan diatur ulang.\')">'
        . denah_hidden('reset', $gid, $lantai) . '<button type="submit" class="btn btn-sm btn-danger">Kembalikan ke bawaan</button></form>';
    echo '<a class="btn btn-sm btn-ghost" href="' . e(url('pages/ruangan.php?' . http_build_query(['gedung_id' => $gid, 'lantai' => $lantai]))) . '">Selesai edit</a>';
    echo '</div>';

    if (!$cell) {
        echo '<p class="muted denah-petunjuk">Klik salah satu kotak pada denah (terutama kotak putus-putus bertanda +) untuk mengisinya dengan ruangan yang sudah dibuat, fasilitas umum, atau mengosongkannya.</p>';
        return;
    }

    // Ruangan yang boleh dipilih: lantai ini, belum ditempatkan (atau sedang dipakai kotak ini)
    $pilihan = array_filter($ruanganLantai, fn($r) => !isset($dipakai[(int) $r['id']]) || $dipakai[(int) $r['id']] === (int) $cell['id']);
    $tipeAktif = $cell['tipe'] === 'fas' ? 'fasilitas' : ($cell['tipe'] === 'room' ? 'ruangan' : 'kosong');
    $ikonList = ['' => 'Tanpa ikon', 'lift' => 'Lift', 'tangga' => 'Tangga', 'toilet' => 'Toilet', 'prodi' => 'Prodi / kantor', 'lab' => 'Komputer / lab'];

    echo '<div class="card editor-sel" id="editor">';
    echo '<h3>Atur kotak <small>kolom ' . e($cell['sisi']) . ', baris ke-' . (int) $cell['no'] . '</small></h3>';
    echo '<form method="post" action="' . $aksi . '" class="form">' . denah_hidden('simpan_sel', $gid, $lantai, ['sel_id' => $cell['id']]);
    echo '<div class="tp-pilih" role="radiogroup" aria-label="Isi kotak">';
    foreach (['ruangan' => 'Ruangan', 'fasilitas' => 'Fasilitas umum', 'kosong' => 'Kosong'] as $v => $t) {
        echo '<input type="radio" class="tp-radio" name="tipe" id="tp-' . $v . '" value="' . $v . '"' . ($tipeAktif === $v ? ' checked' : '') . '>'
           . '<label for="tp-' . $v . '">' . $t . '</label>';
    }
    echo '<div class="tp-grup grup-ruangan"><label for="ruangan_id">Pilih ruangan yang sudah dibuat</label>'
       . '<select id="ruangan_id" name="ruangan_id"><option value="0">-- Slot ruangan kosong --</option>';
    foreach ($pilihan as $r) {
        echo '<option value="' . (int) $r['id'] . '"' . ((int) $cell['ruangan_id'] === (int) $r['id'] ? ' selected' : '') . '>'
            . e($r['nama_ruangan'] . ' (' . $r['kapasitas'] . ' orang)') . '</option>';
    }
    echo '</select><small>' . ($pilihan ? 'Hanya ruangan lantai ini yang belum ditempatkan.' : 'Semua ruangan lantai ini sudah ditempatkan.')
       . ' <a href="' . e(url('pages/ruangan_tambah.php?' . http_build_query(['gedung_id' => $gid, 'lantai' => $lantai, 'nama' => $cell['label']]))) . '">+ Buat ruangan baru</a></small></div>';
    echo '<div class="tp-grup grup-fasilitas"><label for="label_fas">Nama fasilitas</label>'
       . '<input type="text" id="label_fas" name="label_fas" maxlength="50" placeholder="contoh: MUSHOLA" value="' . e($cell['tipe'] === 'fas' ? $cell['label'] : '') . '">'
       . '<label for="ikon">Ikon</label><select id="ikon" name="ikon">';
    foreach ($ikonList as $v => $t) {
        echo '<option value="' . $v . '"' . ($cell['ikon'] === $v ? ' selected' : '') . '>' . $t . '</option>';
    }
    echo '</select></div>';
    echo '<div class="tp-grup grup-kosong"><small>Kotak akan menjadi area kosong (slot putus-putus yang bisa diisi lagi nanti).</small></div>';
    echo '</div>';
    echo '<div class="form-grup"><label for="span">Tinggi kotak</label><select id="span" name="span">';
    foreach ([1 => '1 baris', 2 => '2 baris', 3 => '3 baris'] as $v => $t) {
        echo '<option value="' . $v . '"' . ((int) $cell['span'] === $v ? ' selected' : '') . '>' . $t . '</option>';
    }
    echo '</select></div>';
    echo '<div class="form-aksi"><button type="submit" class="btn btn-primary">Simpan kotak</button>'
       . '<a class="btn btn-ghost" href="' . e(denah_url_edit($gid, $lantai)) . '">Batal</a></div></form>';

    echo '<div class="editor-lain">';
    foreach (['naik' => '&uarr; Naik', 'turun' => '&darr; Turun'] as $arah => $t) {
        echo '<form method="post" action="' . $aksi . '">' . denah_hidden('geser', $gid, $lantai, ['sel_id' => $cell['id'], 'arah' => $arah])
           . '<button type="submit" class="btn btn-sm btn-ghost">' . $t . '</button></form>';
    }
    echo '<form method="post" action="' . $aksi . '" onsubmit="return confirm(\'Hapus kotak ini dari denah? (Data ruangan tidak ikut terhapus)\')">'
       . denah_hidden('hapus_sel', $gid, $lantai, ['sel_id' => $cell['id']]) . '<button type="submit" class="btn btn-sm btn-danger">Hapus kotak</button></form>';
    echo '</div></div>';
}
