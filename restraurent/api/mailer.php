<?php
/**
 * Veloura — Mailer Configuration & Email Templates
 * 
 * Uses PHPMailer to send:
 *  1. Confirmation email to customer
 *  2. Booking alert email to restaurant owner
 * 
 * ─── SETUP INSTRUCTIONS ───
 * Update SMTP settings below with your Gmail App Password or other SMTP provider.
 * For Gmail: Enable 2FA → Generate App Password → Use it as MAIL_PASS.
 */

require_once __DIR__ . '/PHPMailer/PHPMailer.php';
require_once __DIR__ . '/PHPMailer/SMTP.php';
require_once __DIR__ . '/PHPMailer/Exception.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

// ─── SMTP CONFIGURATION ───
// ⚠️ UPDATE THESE WITH YOUR ACTUAL CREDENTIALS
define('MAIL_HOST',       'smtp.gmail.com');
define('MAIL_PORT',       587);
define('MAIL_USERNAME',   'si4418682@gmail.com');
define('MAIL_PASSWORD',   'dmkp fliw szpk nsvf');
define('MAIL_FROM_EMAIL', 'si4418682@gmail.com');
define('MAIL_FROM_NAME',  'Veloura Dining');

// Restaurant owner's email for booking alerts
define('OWNER_EMAIL',     'si4418682@gmail.com');
define('OWNER_NAME',      'Veloura Management');

/**
 * Create a configured PHPMailer instance
 */
function createMailer(): PHPMailer {
    $mail = new PHPMailer(true);
    $mail->isSMTP();
    $mail->Host       = MAIL_HOST;
    $mail->SMTPAuth   = true;
    $mail->Username   = MAIL_USERNAME;
    $mail->Password   = MAIL_PASSWORD;
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port       = MAIL_PORT;
    $mail->setFrom(MAIL_FROM_EMAIL, MAIL_FROM_NAME);
    $mail->isHTML(true);
    $mail->CharSet = 'UTF-8';
    return $mail;
}

/**
 * Send confirmation email to the customer
 */
function sendCustomerConfirmation(array $data): bool {
    try {
        $mail = createMailer();
        $mail->addAddress($data['email'], $data['firstName'] . ' ' . $data['lastName']);
        $mail->Subject = '✦ Your Veloura Reservation — ' . formatEmailDate($data['date']);
        $mail->Body = getCustomerEmailTemplate($data);
        $mail->AltBody = getCustomerPlainText($data);
        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log('Veloura Mailer Error (Customer): ' . $e->getMessage());
        return false;
    }
}

/**
 * Send booking alert to the restaurant owner
 */
function sendOwnerAlert(array $data, int $reservationId): bool {
    try {
        $mail = createMailer();
        $mail->addAddress(OWNER_EMAIL, OWNER_NAME);
        $mail->Subject = '🔔 New Reservation #' . $reservationId . ' — ' . $data['firstName'] . ' ' . $data['lastName'];
        $mail->Body = getOwnerEmailTemplate($data, $reservationId);
        $mail->AltBody = getOwnerPlainText($data, $reservationId);
        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log('Veloura Mailer Error (Owner): ' . $e->getMessage());
        return false;
    }
}

function formatEmailDate(string $date): string {
    return date('l, F j, Y', strtotime($date));
}

// ─────────────────────────────────────
// EMAIL TEMPLATES
// ─────────────────────────────────────

function getCustomerEmailTemplate(array $d): string {
    $date = formatEmailDate($d['date']);
    $name = htmlspecialchars($d['firstName']);
    $fullName = htmlspecialchars($d['firstName'] . ' ' . $d['lastName']);
    $email = htmlspecialchars($d['email']);
    $phone = htmlspecialchars($d['phone'] ?: '—');
    $service = htmlspecialchars($d['service']);
    $guests = htmlspecialchars($d['guests']);
    $experience = htmlspecialchars($d['experience']);
    $special = htmlspecialchars($d['specialRequests'] ?: 'None');

    return <<<HTML
<!DOCTYPE html>
<html><head><meta charset="UTF-8"></head>
<body style="margin:0;padding:0;background:#080808;font-family:'Helvetica Neue',Arial,sans-serif;">
<table width="100%" cellpadding="0" cellspacing="0" style="background:#080808;padding:40px 20px;">
<tr><td align="center">
<table width="600" cellpadding="0" cellspacing="0" style="background:#111;border:1px solid rgba(255,255,255,0.07);">
    <!-- Header -->
    <tr><td style="padding:50px 40px 30px;text-align:center;border-bottom:1px solid rgba(255,255,255,0.07);">
        <div style="font-size:28px;color:#C9A84C;letter-spacing:8px;font-weight:300;">VELOURA</div>
        <div style="font-size:10px;color:#7a7065;letter-spacing:5px;margin-top:8px;">THE ART OF FINE DINING</div>
    </td></tr>
    <!-- Body -->
    <tr><td style="padding:40px;">
        <div style="font-size:10px;color:#C9A84C;letter-spacing:4px;text-transform:uppercase;margin-bottom:16px;">Reservation Confirmation</div>
        <div style="font-size:24px;color:#fff;font-weight:300;margin-bottom:8px;">Dear {$name},</div>
        <p style="color:#c8bfb0;font-size:14px;line-height:1.8;margin:16px 0;">
            Thank you for choosing Veloura. We are delighted to confirm that your reservation request has been received and is being reviewed by our team.
        </p>
        <!-- Details Card -->
        <table width="100%" cellpadding="0" cellspacing="0" style="background:rgba(201,168,76,0.05);border:1px solid rgba(201,168,76,0.15);margin:24px 0;">
            <tr><td style="padding:24px;">
                <div style="font-size:10px;color:#C9A84C;letter-spacing:4px;margin-bottom:16px;">BOOKING DETAILS</div>
                <table width="100%" cellpadding="0" cellspacing="0">
                    <tr><td style="padding:8px 0;color:#7a7065;font-size:11px;letter-spacing:2px;text-transform:uppercase;width:130px;">Guest</td><td style="padding:8px 0;color:#fff;font-size:14px;">{$fullName}</td></tr>
                    <tr><td colspan="2" style="border-bottom:1px solid rgba(255,255,255,0.05);"></td></tr>
                    <tr><td style="padding:8px 0;color:#7a7065;font-size:11px;letter-spacing:2px;text-transform:uppercase;">Date</td><td style="padding:8px 0;color:#C9A84C;font-size:14px;font-weight:500;">{$date}</td></tr>
                    <tr><td colspan="2" style="border-bottom:1px solid rgba(255,255,255,0.05);"></td></tr>
                    <tr><td style="padding:8px 0;color:#7a7065;font-size:11px;letter-spacing:2px;text-transform:uppercase;">Service</td><td style="padding:8px 0;color:#fff;font-size:14px;">{$service}</td></tr>
                    <tr><td colspan="2" style="border-bottom:1px solid rgba(255,255,255,0.05);"></td></tr>
                    <tr><td style="padding:8px 0;color:#7a7065;font-size:11px;letter-spacing:2px;text-transform:uppercase;">Party Size</td><td style="padding:8px 0;color:#fff;font-size:14px;">{$guests}</td></tr>
                    <tr><td colspan="2" style="border-bottom:1px solid rgba(255,255,255,0.05);"></td></tr>
                    <tr><td style="padding:8px 0;color:#7a7065;font-size:11px;letter-spacing:2px;text-transform:uppercase;">Experience</td><td style="padding:8px 0;color:#fff;font-size:14px;">{$experience}</td></tr>
                </table>
            </td></tr>
        </table>
        <p style="color:#c8bfb0;font-size:14px;line-height:1.8;margin:16px 0;">
            Our team will confirm your reservation within <strong style="color:#C9A84C;">24 hours</strong>. If you need to modify or cancel, please contact us directly.
        </p>
        <p style="color:#7a7065;font-size:13px;line-height:1.7;margin-top:24px;">
            ✦ 12 Rue de la Paix, Paris 75001<br>
            ✦ +33 1 42 86 87 00<br>
            ✦ reservations@velouradining.com
        </p>
    </td></tr>
    <!-- Footer -->
    <tr><td style="padding:30px 40px;text-align:center;border-top:1px solid rgba(255,255,255,0.07);">
        <div style="font-size:11px;color:#7a7065;">© 2025 Veloura Dining. All rights reserved.</div>
    </td></tr>
</table>
</td></tr></table>
</body></html>
HTML;
}

function getOwnerEmailTemplate(array $d, int $id): string {
    $date = formatEmailDate($d['date']);
    $name = htmlspecialchars($d['firstName'] . ' ' . $d['lastName']);
    $email = htmlspecialchars($d['email']);
    $phone = htmlspecialchars($d['phone'] ?: '—');
    $service = htmlspecialchars($d['service']);
    $guests = htmlspecialchars($d['guests']);
    $experience = htmlspecialchars($d['experience']);
    $special = htmlspecialchars($d['specialRequests'] ?: 'None');
    $time = date('H:i, M j, Y');

    return <<<HTML
<!DOCTYPE html>
<html><head><meta charset="UTF-8"></head>
<body style="margin:0;padding:0;background:#080808;font-family:'Helvetica Neue',Arial,sans-serif;">
<table width="100%" cellpadding="0" cellspacing="0" style="background:#080808;padding:40px 20px;">
<tr><td align="center">
<table width="600" cellpadding="0" cellspacing="0" style="background:#111;border:1px solid rgba(255,255,255,0.07);">
    <tr><td style="padding:40px 40px 20px;border-bottom:1px solid rgba(255,255,255,0.07);">
        <div style="font-size:22px;color:#C9A84C;letter-spacing:6px;font-weight:300;">VELOURA</div>
        <div style="font-size:10px;color:#7a7065;letter-spacing:4px;margin-top:6px;">BOOKING ALERT</div>
    </td></tr>
    <tr><td style="padding:30px 40px;">
        <div style="font-size:18px;color:#fff;font-weight:300;margin-bottom:6px;">New Reservation #{$id}</div>
        <div style="font-size:12px;color:#7a7065;margin-bottom:24px;">Received at {$time}</div>
        <table width="100%" cellpadding="0" cellspacing="0" style="background:rgba(201,168,76,0.05);border:1px solid rgba(201,168,76,0.15);">
            <tr><td style="padding:20px;">
                <table width="100%" cellpadding="0" cellspacing="0">
                    <tr><td style="padding:6px 0;color:#7a7065;font-size:11px;letter-spacing:2px;width:140px;">GUEST</td><td style="padding:6px 0;color:#fff;font-size:14px;">{$name}</td></tr>
                    <tr><td colspan="2" style="border-bottom:1px solid rgba(255,255,255,0.05);"></td></tr>
                    <tr><td style="padding:6px 0;color:#7a7065;font-size:11px;letter-spacing:2px;">EMAIL</td><td style="padding:6px 0;color:#C9A84C;font-size:14px;">{$email}</td></tr>
                    <tr><td colspan="2" style="border-bottom:1px solid rgba(255,255,255,0.05);"></td></tr>
                    <tr><td style="padding:6px 0;color:#7a7065;font-size:11px;letter-spacing:2px;">PHONE</td><td style="padding:6px 0;color:#fff;font-size:14px;">{$phone}</td></tr>
                    <tr><td colspan="2" style="border-bottom:1px solid rgba(255,255,255,0.05);"></td></tr>
                    <tr><td style="padding:6px 0;color:#7a7065;font-size:11px;letter-spacing:2px;">DATE</td><td style="padding:6px 0;color:#C9A84C;font-size:14px;font-weight:500;">{$date}</td></tr>
                    <tr><td colspan="2" style="border-bottom:1px solid rgba(255,255,255,0.05);"></td></tr>
                    <tr><td style="padding:6px 0;color:#7a7065;font-size:11px;letter-spacing:2px;">SERVICE</td><td style="padding:6px 0;color:#fff;font-size:14px;">{$service}</td></tr>
                    <tr><td colspan="2" style="border-bottom:1px solid rgba(255,255,255,0.05);"></td></tr>
                    <tr><td style="padding:6px 0;color:#7a7065;font-size:11px;letter-spacing:2px;">GUESTS</td><td style="padding:6px 0;color:#fff;font-size:14px;">{$guests}</td></tr>
                    <tr><td colspan="2" style="border-bottom:1px solid rgba(255,255,255,0.05);"></td></tr>
                    <tr><td style="padding:6px 0;color:#7a7065;font-size:11px;letter-spacing:2px;">EXPERIENCE</td><td style="padding:6px 0;color:#fff;font-size:14px;">{$experience}</td></tr>
                    <tr><td colspan="2" style="border-bottom:1px solid rgba(255,255,255,0.05);"></td></tr>
                    <tr><td style="padding:6px 0;color:#7a7065;font-size:11px;letter-spacing:2px;">SPECIAL REQ.</td><td style="padding:6px 0;color:#fff;font-size:14px;">{$special}</td></tr>
                </table>
            </td></tr>
        </table>
        <p style="color:#c8bfb0;font-size:13px;line-height:1.7;margin-top:20px;">
            Please review and confirm this reservation via the <strong style="color:#C9A84C;">Admin Dashboard</strong>.
        </p>
    </td></tr>
    <tr><td style="padding:20px 40px;text-align:center;border-top:1px solid rgba(255,255,255,0.07);">
        <div style="font-size:11px;color:#7a7065;">Veloura Dining — Internal Notification</div>
    </td></tr>
</table>
</td></tr></table>
</body></html>
HTML;
}

function getCustomerPlainText(array $d): string {
    $date = formatEmailDate($d['date']);
    return "VELOURA — Reservation Confirmation\n\n"
        . "Dear {$d['firstName']},\n\n"
        . "Thank you for choosing Veloura. Your reservation request has been received.\n\n"
        . "BOOKING DETAILS:\n"
        . "Guest: {$d['firstName']} {$d['lastName']}\n"
        . "Date: {$date}\n"
        . "Service: {$d['service']}\n"
        . "Guests: {$d['guests']}\n"
        . "Experience: {$d['experience']}\n\n"
        . "We will confirm within 24 hours.\n\n"
        . "12 Rue de la Paix, Paris 75001\n"
        . "+33 1 42 86 87 00\n"
        . "reservations@velouradining.com\n";
}

function getOwnerPlainText(array $d, int $id): string {
    $date = formatEmailDate($d['date']);
    return "VELOURA — New Reservation Alert\n\n"
        . "Reservation #{$id}\n\n"
        . "Guest: {$d['firstName']} {$d['lastName']}\n"
        . "Email: {$d['email']}\n"
        . "Phone: " . ($d['phone'] ?: '—') . "\n"
        . "Date: {$date}\n"
        . "Service: {$d['service']}\n"
        . "Guests: {$d['guests']}\n"
        . "Experience: {$d['experience']}\n"
        . "Special Requests: " . ($d['specialRequests'] ?: 'None') . "\n\n"
        . "Please confirm via Admin Dashboard.\n";
}
