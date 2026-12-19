<?php
require_once __DIR__ . '/../includes/init.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

if (!is_login()) {
    http_response_code(401);
    echo json_encode(['error' => 'Silakan login kembali.']);
    exit;
}

$tanggal = trim($_GET['tanggal'] ?? '');
$gedungId = filter_var($_GET['gedung_id'] ?? null, FILTER_VALIDATE_INT);
$lantai = filter_var($_GET['lantai'] ?? null, FILTER_VALIDATE_INT);

if (!valid_date($tanggal) || !$gedungId || !$lantai) {
    http_response_code(400);
    echo json_encode(['error' => 'Parameter tanggal, gedung, atau lantai tidak valid.']);
    exit;
}

$totalSesi = (int) db_val('SELECT COUNT(*) FROM sesi');
$rows = db_all(
    "SELECT r.id,
            COUNT(DISTINCT CASE WHEN b.status IN ('Pending','Disetujui','Selesai') THEN b.sesi_id END) AS terisi
     FROM ruangan r
     LEFT JOIN booking b ON b.ruangan_id = r.id AND b.tanggal = ?
     WHERE r.gedung_id = ? AND r.lantai = ?
     GROUP BY r.id",
    'sii',
    [$tanggal, $gedungId, $lantai]
);

$hasil = [];
foreach ($rows as $row) {
    $terisi = (int) $row['terisi'];
    $hasil[(string) $row['id']] = [
        'terisi' => $terisi,
        'total' => $totalSesi,
        'status' => $terisi >= $totalSesi ? 'penuh' : ($terisi > 0 ? 'sebagian' : 'tersedia')
    ];
}
echo json_encode(['tanggal' => $tanggal, 'rooms' => $hasil], JSON_UNESCAPED_UNICODE);
