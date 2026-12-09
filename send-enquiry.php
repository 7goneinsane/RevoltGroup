
<?php
declare(strict_types=1);

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require __DIR__ . '/vendor/autoload.php';

header('Content-Type: application/json; charset=UTF-8');

// Replace with your actual Netlify site origin.
// Add your custom domain as another allowed origin if required.
$allowedOrigins = [
    // 'https://YOUR-SITE-NAME.netlify.app',
    // 'https://www.yourdomain.co.nz'
    'http://localhost',
    'http://localhost:5500',
    'http://localhost:8080',
    'https://your-actual-site.netlify.app',
    'https://www.yourdomain.co.nz',
    'http://127.0.0.1:5500',
];

$origin = $_SERVER['HTTP_ORIGIN'] ?? '';

if (in_array($origin, $allowedOrigins, true)) {
    header("Access-Control-Allow-Origin: $origin");
    header('Vary: Origin');
}

header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

function respond(int $status, array $data): void {
    http_response_code($status);
    echo json_encode($data);
    exit;
}

if (!in_array($origin, $allowedOrigins, true)) {
    respond(403, [
        'success' => false,
        'message' => 'Request origin not allowed.'
    ]);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respond(405, [
        'success' => false,
        'message' => 'Method not allowed.'
    ]);
}

$input = json_decode(file_get_contents('php://input'), true);

if (!is_array($input)) {
    respond(400, [
        'success' => false,
        'message' => 'Invalid form submission.'
    ]);
}

// Honeypot spam check
if (!empty($input['website'])) {
    respond(200, [
        'success' => true,
        'message' => 'Enquiry received.'
    ]);
}

$firstName = trim($input['first_name'] ?? '');
$lastName  = trim($input['last_name'] ?? '');
$phone     = trim($input['phone'] ?? '');
$email     = trim($input['email'] ?? '');
$service   = trim($input['service'] ?? '');
$message   = trim($input['message'] ?? '');

if (
    $firstName === '' ||
    $lastName === '' ||
    $phone === '' ||
    $service === '' ||
    $message === ''
) {
    respond(422, [
        'success' => false,
        'message' => 'Please complete all required fields.'
    ]);
}

if (
    mb_strlen($firstName) > 100 ||
    mb_strlen($lastName) > 100 ||
    mb_strlen($phone) > 30 ||
    mb_strlen($service) > 100 ||
    mb_strlen($message) > 5000
) {
    respond(422, [
        'success' => false,
        'message' => 'One or more fields are too long.'
    ]);
}

if (!preg_match('/^[0-9+\s().-]{7,30}$/', $phone)) {
    respond(422, [
        'success' => false,
        'message' => 'Please enter a valid phone number.'
    ]);
}

if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    respond(422, [
        'success' => false,
        'message' => 'Please enter a valid email address.'
    ]);
}

// Configure these as environment variables on your PHP host.
$smtpUsername = getenv('demoshah113@gmail.com');
$smtpPassword = getenv('yyicgykkpwcfwkvh');

if (!$smtpUsername || !$smtpPassword) {
    error_log('Gmail SMTP credentials are not configured.');
    respond(500, [
        'success' => false,
        'message' => 'Email service is not configured. Please contact us directly.'
    ]);
}

$mail = new PHPMailer(true);

try {
    $mail->isSMTP();
    $mail->Host       = 'smtp.gmail.com';
    $mail->SMTPAuth   = true;
    $mail->Username   = 'demoshah113@gmail.com';
    $mail->Password   = 'yyic gykk pwcf wkvh';
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port       = 587;
    $mail->CharSet    = 'UTF-8';

    // Gmail authenticated account is the sender.
    $mail->setFrom($smtpUsername, 'Revolt Group Website');

    // Business enquiry recipient.
    $mail->addAddress('demoshah113@gmail.com', 'Revolt Group');

    // Customer email is used only as Reply-To.
    if ($email !== '') {
        $mail->addReplyTo($email, $firstName . ' ' . $lastName);
    }

    $mail->isHTML(true);
    $mail->Subject = 'New Website Enquiry - Revolt Group';

    $safeFirstName = htmlspecialchars($firstName, ENT_QUOTES, 'UTF-8');
    $safeLastName  = htmlspecialchars($lastName, ENT_QUOTES, 'UTF-8');
    $safePhone     = htmlspecialchars($phone, ENT_QUOTES, 'UTF-8');
    $safeEmail     = htmlspecialchars($email ?: 'Not provided', ENT_QUOTES, 'UTF-8');
    $safeService   = htmlspecialchars($service, ENT_QUOTES, 'UTF-8');
    $safeMessage   = nl2br(htmlspecialchars($message, ENT_QUOTES, 'UTF-8'));

    $mail->Body = "
        <h2>New Website Enquiry</h2>
        <p><strong>Business:</strong> Revolt Group Electrical &amp; Ventilation Ltd</p>
        <table cellpadding='8' cellspacing='0' border='1'
               style='border-collapse:collapse;border-color:#ddd'>
            <tr><td><strong>First Name</strong></td><td>{$safeFirstName}</td></tr>
            <tr><td><strong>Last Name</strong></td><td>{$safeLastName}</td></tr>
            <tr><td><strong>Phone</strong></td><td>{$safePhone}</td></tr>
            <tr><td><strong>Email</strong></td><td>{$safeEmail}</td></tr>
            <tr><td><strong>Service</strong></td><td>{$safeService}</td></tr>
            <tr><td><strong>Message</strong></td><td>{$safeMessage}</td></tr>
        </table>
        <p>Sent from the Revolt Group website contact form.</p>
    ";

    $mail->AltBody =
        "New Revolt Group enquiry\n\n" .
        "Name: $firstName $lastName\n" .
        "Phone: $phone\n" .
        "Email: " . ($email ?: 'Not provided') . "\n" .
        "Service: $service\n\n" .
        "Message:\n$message";

    $mail->send();

    respond(200, [
        'success' => true,
        'message' => 'Your enquiry has been sent successfully.'
    ]);

} catch (Exception $e) {
    error_log('Revolt Group email error: ' . $mail->ErrorInfo);

    respond(500, [
        'success' => false,
        'message' => 'We could not send your enquiry. Please try again or contact us directly.'
    ]);
}
