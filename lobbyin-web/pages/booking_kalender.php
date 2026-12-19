<?php
require_once __DIR__ . '/../includes/init.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

$respond = static function (int $status, array $data): void {
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
};

if (!is_login()) {
    $respond(401, ['error' => 'Silakan login kembali untuk melihat jadwal.']);
}

$roomId = (int) ($_GET['ruangan_id'] ?? 0);
$start = substr((string) ($_GET['start'] ?? ''), 0, 10);
$end = substr((string) ($_GET['end'] ?? ''), 0, 10);
if (!valid_date($start) || !valid_date($end) || $start >= $end) {
    $respond(400, ['error' => 'Rentang tanggal kalender tidak valid.']);
}

$rangeDays = (int) ((strtotime($end) - strtotime($start)) / 86400);
if ($rangeDays > 62) {
    $respond(400, ['error' => 'Rentang kalender terlalu panjang.']);
}

$whereRoom = '';
$types = 'ss';
$params = [$start, $end];
if ($roomId > 0) {
    if (!db_one('SELECT id FROM ruangan WHERE id = ?', 'i', [$roomId])) {
        $respond(404, ['error' => 'Ruangan tidak ditemukan.']);
    }
    $whereRoom = ' AND b.ruangan_id = ?';
    $types .= 'i';
    $params[] = $roomId;
}

$bookings = db_all(
    "SELECT b.tanggal, r.id AS ruangan_id, r.nama_ruangan, g.nama_gedung, s.nama_sesi, s.jam_mulai, s.jam_selesai
     FROM booking b
     JOIN ruangan r ON r.id = b.ruangan_id
     JOIN gedung g ON g.id = r.gedung_id
     JOIN sesi s ON s.id = b.sesi_id
     WHERE b.tanggal >= ? AND b.tanggal < ?
       AND b.status IN ('Pending', 'Disetujui', 'Selesai')" . $whereRoom . "
     ORDER BY b.tanggal, s.jam_mulai, r.nama_ruangan",
    $types,
    $params
);

$events = [];
foreach ($bookings as $booking) {
    $events[] = [
        'title' => $booking['nama_ruangan'] . ' · ' . $booking['nama_sesi'],
        'start' => $booking['tanggal'],
        'allDay' => true,
        'display' => 'list-item',
        'color' => '#dc3545',
        'extendedProps' => [
            'roomId' => (int) $booking['ruangan_id'],
            'building' => $booking['nama_gedung'],
            'time' => substr($booking['jam_mulai'], 0, 5) . '–' . substr($booking['jam_selesai'], 0, 5),
        ],
    ];
}

$respond(200, $events);
