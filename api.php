<?php
require_once __DIR__ . '/config.php';

header('Content-Type: application/json; charset=utf-8');

$method = $_SERVER['REQUEST_METHOD'];

// 1. GET: Ambil jadwal aktif atau data panel admin / export CSV
if ($method === 'GET') {
    $scope = $_GET['scope'] ?? 'active';

    if ($scope === 'admin') {
        if (empty($_SESSION['studio_pras_admin'])) {
            http_response_code(401);
            echo json_encode(['ok' => false, 'message' => 'Belum login admin.']);
            exit;
        }

        if (isset($_GET['export']) && $_GET['export'] === 'csv') {
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="studio-pras-cash.csv"');
            $out = fopen('php://output', 'w');
            fputcsv($out, [
                'Kode Booking',
                'Nama Pemesan',
                'WhatsApp',
                'Ruangan',
                'Tanggal',
                'Jam Mulai',
                'Durasi (Jam)',
                'Total Cash (IDR)',
                'Pembayaran',
                'Status',
                'Catatan',
            ]);

            $resCsv = mysqli_query($conn, 'SELECT * FROM bookings ORDER BY booking_date DESC, id DESC');
            while ($row = mysqli_fetch_assoc($resCsv)) {
                fputcsv($out, [
                    $row['booking_code'],
                    $row['customer_name'],
                    $row['whatsapp'],
                    strtoupper($row['room_type']),
                    $row['booking_date'],
                    $row['start_time'],
                    $row['duration_hours'],
                    $row['total_price'],
                    strtoupper($row['payment_method']),
                    $row['status'],
                    $row['notes'] ?? '-',
                ]);
            }
            fclose($out);
            exit;
        }

        $bookings = [];
        $res = mysqli_query($conn, 'SELECT * FROM bookings ORDER BY booking_date DESC, id DESC');
        while ($row = mysqli_fetch_assoc($res)) {
            $row['id'] = (int) $row['id'];
            $row['price_per_hour'] = (int) $row['price_per_hour'];
            $row['duration_hours'] = (int) $row['duration_hours'];
            $row['total_price'] = (int) $row['total_price'];
            $bookings[] = $row;
        }

        $rTotal = mysqli_fetch_assoc(mysqli_query($conn, 'SELECT COUNT(*) AS c FROM bookings'));
        $rPending = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM bookings WHERE status = 'pending'"));
        $rCash = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COALESCE(SUM(total_price), 0) AS s FROM bookings WHERE status IN ('confirmed', 'completed')"));

        echo json_encode([
            'ok' => true,
            'bookings' => $bookings,
            'stats' => [
                'total' => (int) ($rTotal['c'] ?? 0),
                'pending' => (int) ($rPending['c'] ?? 0),
                'cash_revenue' => (int) ($rCash['s'] ?? 0),
            ],
        ]);
        exit;
    }

    $slots = [];
    $res = mysqli_query(
        $conn,
        "SELECT id, booking_code, customer_name, room_type, booking_date, start_time, duration_hours, total_price, status FROM bookings WHERE status IN ('pending', 'confirmed') ORDER BY booking_date ASC, start_time ASC"
    );
    while ($row = mysqli_fetch_assoc($res)) {
        $row['id'] = (int) $row['id'];
        $row['duration_hours'] = (int) $row['duration_hours'];
        $row['total_price'] = (int) $row['total_price'];
        $slots[] = $row;
    }

    echo json_encode([
        'ok' => true,
        'slots' => $slots,
        'studio' => $STUDIO_INFO,
        'rooms' => $ROOMS,
    ]);
    exit;
}

// 2. POST: Buat reservasi baru atau aksi admin
if ($method === 'POST') {
    $raw = file_get_contents('php://input');
    $input = json_decode($raw, true);
    if (!is_array($input)) {
        $input = $_POST;
    }

    $action = (string) ($input['action'] ?? 'create_booking');

    if ($action === 'admin_login') {
        $pin = (string) ($input['pin'] ?? '');
        if ($pin === $STUDIO_INFO['admin_pin']) {
            $_SESSION['studio_pras_admin'] = true;
            echo json_encode(['ok' => true, 'message' => 'Login admin berhasil.']);
        } else {
            http_response_code(401);
            echo json_encode(['ok' => false, 'message' => 'PIN Admin salah (gunakan PIN 1234).']);
        }
        exit;
    }

    if ($action === 'admin_logout') {
        unset($_SESSION['studio_pras_admin']);
        echo json_encode(['ok' => true, 'message' => 'Logout admin berhasil.']);
        exit;
    }

    if ($action === 'update_status') {
        if (empty($_SESSION['studio_pras_admin'])) {
            http_response_code(401);
            echo json_encode(['ok' => false, 'message' => 'Akses admin ditolak.']);
            exit;
        }

        $id = (int) ($input['id'] ?? 0);
        $status = (string) ($input['status'] ?? '');

        if ($id <= 0 || !in_array($status, ['pending', 'confirmed', 'completed', 'cancelled'], true)) {
            http_response_code(422);
            echo json_encode(['ok' => false, 'message' => 'Data status tidak valid.']);
            exit;
        }

        $stmt = mysqli_prepare($conn, 'UPDATE bookings SET status = ? WHERE id = ?');
        mysqli_stmt_bind_param($stmt, 'si', $status, $id);
        $ok = mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        echo json_encode([
            'ok' => $ok,
            'message' => $ok ? 'Status reservasi diperbarui.' : 'Gagal memperbarui status.',
        ]);
        exit;
    }

    if ($action === 'delete') {
        if (empty($_SESSION['studio_pras_admin'])) {
            http_response_code(401);
            echo json_encode(['ok' => false, 'message' => 'Akses admin ditolak.']);
            exit;
        }

        $id = (int) ($input['id'] ?? 0);
        if ($id <= 0) {
            http_response_code(422);
            echo json_encode(['ok' => false, 'message' => 'ID reservasi tidak valid.']);
            exit;
        }

        $stmt = mysqli_prepare($conn, 'DELETE FROM bookings WHERE id = ?');
        mysqli_stmt_bind_param($stmt, 'i', $id);
        $ok = mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        echo json_encode([
            'ok' => $ok,
            'message' => $ok ? 'Reservasi dihapus.' : 'Gagal menghapus reservasi.',
        ]);
        exit;
    }

    // Default: create_booking
    $customerName = trim((string) ($input['customer_name'] ?? ''));
    $whatsappRaw = trim((string) ($input['whatsapp'] ?? ''));
    $whatsapp = preg_replace('/[^0-9]/', '', $whatsappRaw);
    $roomType = (string) ($input['room_type'] ?? 'reguler');
    $bookingDate = (string) ($input['booking_date'] ?? '');
    $startTime = trim((string) ($input['start_time'] ?? ''));
    $durationHours = (int) ($input['duration_hours'] ?? 0);
    $notes = trim((string) ($input['notes'] ?? ''));

    if ($customerName === '' || $whatsapp === '') {
        http_response_code(422);
        echo json_encode(['ok' => false, 'message' => 'Nama pemesan dan nomor WhatsApp wajib diisi.']);
        exit;
    }

    if (!array_key_exists($roomType, $ROOMS)) {
        http_response_code(422);
        echo json_encode(['ok' => false, 'message' => 'Tipe ruangan tidak valid.']);
        exit;
    }

    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $bookingDate) || $bookingDate < date('Y-m-d')) {
        http_response_code(422);
        echo json_encode(['ok' => false, 'message' => 'Tanggal booking tidak valid atau sudah lewat.']);
        exit;
    }

    if (!preg_match('/^\d{2}:\d{2}$/', $startTime)) {
        http_response_code(422);
        echo json_encode(['ok' => false, 'message' => 'Format jam mulai harus HH:MM.']);
        exit;
    }

    if ($durationHours < 1 || $durationHours > 12) {
        http_response_code(422);
        echo json_encode(['ok' => false, 'message' => 'Durasi harus antara 1 sampai 12 jam.']);
        exit;
    }

    $reqStart = timeToMinutes($startTime);
    $reqEnd = $reqStart + ($durationHours * 60);

    $stmtCheck = mysqli_prepare(
        $conn,
        "SELECT booking_code, start_time, duration_hours FROM bookings WHERE room_type = ? AND booking_date = ? AND status IN ('pending', 'confirmed')"
    );
    mysqli_stmt_bind_param($stmtCheck, 'ss', $roomType, $bookingDate);
    mysqli_stmt_execute($stmtCheck);
    $resCheck = mysqli_stmt_get_result($stmtCheck);

    while ($row = mysqli_fetch_assoc($resCheck)) {
        $exStart = timeToMinutes($row['start_time']);
        $exEnd = $exStart + ((int) $row['duration_hours'] * 60);
        if ($reqStart < $exEnd && $reqEnd > $exStart) {
            mysqli_stmt_close($stmtCheck);
            http_response_code(409);
            echo json_encode([
                'ok' => false,
                'message' => "Jadwal bentrok dengan {$row['booking_code']} ({$row['start_time']} selama {$row['duration_hours']} jam) pada ruangan yang sama.",
            ]);
            exit;
        }
    }
    mysqli_stmt_close($stmtCheck);

    $pricePerHour = (int) $ROOMS[$roomType]['price'];
    $totalPrice = $pricePerHour * $durationHours;
    $bookingCode = 'PRS-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));
    $paymentMethod = 'cash';
    $status = 'pending';
    $notesNullable = $notes !== '' ? $notes : null;

    $stmtInsert = mysqli_prepare(
        $conn,
        "INSERT INTO bookings (booking_code, customer_name, whatsapp, room_type, price_per_hour, booking_date, start_time, duration_hours, total_price, payment_method, status, notes) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
    );
    mysqli_stmt_bind_param(
        $stmtInsert,
        'ssssississss',
        $bookingCode,
        $customerName,
        $whatsapp,
        $roomType,
        $pricePerHour,
        $bookingDate,
        $startTime,
        $durationHours,
        $totalPrice,
        $paymentMethod,
        $status,
        $notesNullable
    );

    if (!mysqli_stmt_execute($stmtInsert)) {
        $err = mysqli_stmt_error($stmtInsert);
        mysqli_stmt_close($stmtInsert);
        http_response_code(500);
        echo json_encode(['ok' => false, 'message' => 'Gagal menyimpan ke database: ' . $err]);
        exit;
    }

    $newId = (int) mysqli_insert_id($conn);
    mysqli_stmt_close($stmtInsert);

    echo json_encode([
        'ok' => true,
        'message' => "Reservasi {$bookingCode} berhasil disimpan. Pembayaran dilakukan secara Cash saat tiba di studio.",
        'booking' => [
            'id' => $newId,
            'booking_code' => $bookingCode,
            'customer_name' => $customerName,
            'whatsapp' => $whatsapp,
            'room_type' => $roomType,
            'room_name' => $ROOMS[$roomType]['name'],
            'price_per_hour' => $pricePerHour,
            'booking_date' => $bookingDate,
            'start_time' => $startTime,
            'duration_hours' => $durationHours,
            'total_price' => $totalPrice,
            'payment_method' => 'cash',
            'status' => $status,
            'notes' => $notesNullable,
            'studio_address' => $STUDIO_INFO['address'],
            'wa_admin_display' => $STUDIO_INFO['wa_display'],
            'wa_admin_intl' => $STUDIO_INFO['wa_intl'],
        ],
    ]);
    exit;
}

http_response_code(405);
echo json_encode(['ok' => false, 'message' => 'Method tidak diizinkan.']);