<?php
/**
 * Veloura — Admin Reservations API
 * 
 * GET    → Fetch all reservations (with optional filters)
 * PATCH  → Update reservation status
 * DELETE → Delete a reservation
 */

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, PATCH, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

require_once __DIR__ . '/config.php';

try {
    $pdo = getDBConnection();
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database connection failed.']);
    exit;
}

// ── GET: Fetch reservations ──
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $where = [];
    $params = [];

    // Filter by status
    if (!empty($_GET['status']) && in_array($_GET['status'], ['pending', 'confirmed', 'cancelled'])) {
        $where[] = 'status = :status';
        $params[':status'] = $_GET['status'];
    }

    // Filter by date range
    if (!empty($_GET['from'])) {
        $where[] = 'reservation_date >= :from_date';
        $params[':from_date'] = $_GET['from'];
    }
    if (!empty($_GET['to'])) {
        $where[] = 'reservation_date <= :to_date';
        $params[':to_date'] = $_GET['to'];
    }

    // Search by name or email
    if (!empty($_GET['search'])) {
        $where[] = '(first_name LIKE :search OR last_name LIKE :search2 OR email LIKE :search3)';
        $searchTerm = '%' . $_GET['search'] . '%';
        $params[':search'] = $searchTerm;
        $params[':search2'] = $searchTerm;
        $params[':search3'] = $searchTerm;
    }

    $sql = "SELECT * FROM reservations";
    if (!empty($where)) {
        $sql .= ' WHERE ' . implode(' AND ', $where);
    }
    $sql .= ' ORDER BY created_at DESC';

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $reservations = $stmt->fetchAll();

    // Get summary counts
    $countStmt = $pdo->query("SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
        SUM(CASE WHEN status = 'confirmed' THEN 1 ELSE 0 END) as confirmed,
        SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END) as cancelled,
        SUM(CASE WHEN reservation_date = CURDATE() THEN 1 ELSE 0 END) as today
    FROM reservations");
    $counts = $countStmt->fetch();

    echo json_encode([
        'success' => true,
        'data' => $reservations,
        'summary' => $counts
    ]);
    exit;
}

// ── PATCH: Update reservation status ──
if ($_SERVER['REQUEST_METHOD'] === 'PATCH') {
    $data = json_decode(file_get_contents('php://input'), true);

    if (empty($data['id']) || empty($data['status'])) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'ID and status are required.']);
        exit;
    }

    if (!in_array($data['status'], ['pending', 'confirmed', 'cancelled'])) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid status value.']);
        exit;
    }

    $stmt = $pdo->prepare("UPDATE reservations SET status = :status WHERE id = :id");
    $stmt->execute([':status' => $data['status'], ':id' => (int) $data['id']]);

    if ($stmt->rowCount() > 0) {
        echo json_encode(['success' => true, 'message' => 'Reservation updated.']);
    } else {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Reservation not found.']);
    }
    exit;
}

// ── DELETE: Remove reservation ──
if ($_SERVER['REQUEST_METHOD'] === 'DELETE') {
    $data = json_decode(file_get_contents('php://input'), true);

    if (empty($data['id'])) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'ID is required.']);
        exit;
    }

    $stmt = $pdo->prepare("DELETE FROM reservations WHERE id = :id");
    $stmt->execute([':id' => (int) $data['id']]);

    if ($stmt->rowCount() > 0) {
        echo json_encode(['success' => true, 'message' => 'Reservation deleted.']);
    } else {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Reservation not found.']);
    }
    exit;
}

http_response_code(405);
echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
