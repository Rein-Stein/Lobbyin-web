<?php
require_once __DIR__ . '/../includes/init.php';
require_admin();
flash('info', 'Persetujuan admin sudah tidak digunakan. Booking dikonfirmasi otomatis jika jadwal tersedia.');
redirect('pages/booking_kelola.php');
