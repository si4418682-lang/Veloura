<?php
/**
 * Veloura — Reservation API Endpoint
 * 
 * Accepts POST requests with reservation data.
 * Validates input, inserts into MySQL, returns JSON response.
 */

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Handle preflight CORS request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

// Only accept POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'success' => false,
        'message' => 'Method not allowed. Use POST.'
    ]);
    exit;
}

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/mailer.php';

// Read JSON body
$rawInput = file_get_contents('php://input');
$data = json_decode($rawInput, true);

if (!$data) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'Invalid request body. Expected JSON.'
    ]);
    exit;
}

// ── VALIDATION ──
$required = ['firstName', 'lastName', 'email', 'date', 'service', 'guests', 'experience'];
$errors = [];

foreach ($required as $field) {
    if (empty(trim($data[$field] ?? ''))) {
        $errors[] = ucfirst(preg_replace('/([A-Z])/', ' $1', $field)) . ' is required.';
    }
}

// Validate email format
if (!empty($data['email']) && !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
    $errors[] = 'Please provide a valid email address.';
}

// Validate date is not in the past
if (!empty($data['date'])) {
    $reservationDate = strtotime($data['date']);
    $today = strtotime(date('Y-m-d'));
    if ($reservationDate < $today) {
        $errors[] = 'Reservation date cannot be in the past.';
    }
}

if (!empty($errors)) {
    http_response_code(422);
    echo json_encode([
        'success' => false,
        'message' => $errors[0],
        'errors'  => $errors
    ]);
    exit;
}

// ── SANITIZE ──
$firstName       = htmlspecialchars(trim($data['firstName']), ENT_QUOTES, 'UTF-8');
$lastName        = htmlspecialchars(trim($data['lastName']), ENT_QUOTES, 'UTF-8');
$email           = filter_var(trim($data['email']), FILTER_SANITIZE_EMAIL);
$phone           = htmlspecialchars(trim($data['phone'] ?? ''), ENT_QUOTES, 'UTF-8');
$date            = $data['date']; // Already validated
$service         = htmlspecialchars(trim($data['service']), ENT_QUOTES, 'UTF-8');
$guests          = htmlspecialchars(trim($data['guests']), ENT_QUOTES, 'UTF-8');
$experience      = htmlspecialchars(trim($data['experience']), ENT_QUOTES, 'UTF-8');
$specialRequests = htmlspecialchars(trim($data['specialRequests'] ?? ''), ENT_QUOTES, 'UTF-8');

// ── INSERT INTO DATABASE ──
try {
    $pdo = getDBConnection();

    $stmt = $pdo->prepare("
        INSERT INTO reservations 
            (first_name, last_name, email, phone, reservation_date, service, guests, experience, special_requests, status)
        VALUES 
            (:first_name, :last_name, :email, :phone, :reservation_date, :service, :guests, :experience, :special_requests, 'pending')
    ");

    $stmt->execute([
        ':first_name'        => $firstName,
        ':last_name'         => $lastName,
        ':email'             => $email,
        ':phone'             => $phone,
        ':reservation_date'  => $date,
        ':service'           => $service,
        ':guests'            => $guests,
        ':experience'        => $experience,
        ':special_requests'  => $specialRequests,
    ]);

    $reservationId = $pdo->lastInsertId();

    // ── SEND EMAILS ──
    $emailData = [
        'firstName'       => $firstName,
        'lastName'        => $lastName,
        'email'           => $email,
        'phone'           => $phone,
        'date'            => $date,
        'service'         => $service,
        'guests'          => $guests,
        'experience'      => $experience,
        'specialRequests' => $specialRequests,
    ];

    // Send confirmation email to customer
    $customerEmailSent = sendCustomerConfirmation($emailData);

    // Send booking alert to restaurant owner
    $ownerEmailSent = sendOwnerAlert($emailData, (int) $reservationId);

    http_response_code(201);
    echo json_encode([
        'success'         => true,
        'message'         => 'Reservation received successfully.',
        'reservationId'   => (int) $reservationId,
        'emailSent'       => $customerEmailSent,
        'ownerNotified'   => $ownerEmailSent
    ]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'We could not process your reservation at this time. Please try again or contact us directly.'
    ]);
}
