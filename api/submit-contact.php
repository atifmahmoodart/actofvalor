<?php
/**
 * Contact Form Submission Handler
 * Processes form submissions and stores them in the database
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
    ]);
    session_start();
}

require_once __DIR__ . '/../config/database.php';

// Initialize response
$response = ['success' => false, 'message' => ''];

try {
    // Get and sanitize input data
    $first_name = isset($_POST['first_name']) ? trim($_POST['first_name']) : '';
    $last_name = isset($_POST['last_name']) ? trim($_POST['last_name']) : '';
    $phone = isset($_POST['phone']) ? trim($_POST['phone']) : '';
    $email = isset($_POST['email']) ? trim($_POST['email']) : '';
    $service = isset($_POST['service']) ? trim($_POST['service']) : '';
    $message = isset($_POST['message']) ? trim($_POST['message']) : '';
    
    // Validation
    $errors = [];
    
    if (empty($first_name)) {
        $errors[] = 'First name is required';
    }
    
    if (empty($last_name)) {
        $errors[] = 'Last name is required';
    }
    
    if (empty($phone)) {
        $errors[] = 'Phone number is required';
    }
    
    if (empty($email)) {
        $errors[] = 'Email is required';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Invalid email format';
    }
    
    if (empty($service)) {
        $errors[] = 'Service selection is required';
    }
    
    if (!empty($errors)) {
        $response['message'] = implode(', ', $errors);
        echo json_encode($response);
        exit;
    }

    // Honeypot check (silently reject bots)
    $honeypot = isset($_POST['website']) ? trim($_POST['website']) : '';
    if ($honeypot !== '') {
        echo json_encode(['success' => false, 'message' => 'Unable to process your request.']);
        exit;
    }

    // Math CAPTCHA Verification (single-use, expiring)
    $expected_answer = isset($_SESSION['contact_captcha_answer']) ? $_SESSION['contact_captcha_answer'] : null;
    $captcha_expires = isset($_SESSION['contact_captcha_expires']) ? (int)$_SESSION['contact_captcha_expires'] : 0;

    // Immediately invalidate session value to prevent replay attacks
    unset($_SESSION['contact_captcha_answer'], $_SESSION['contact_captcha_expires']);

    $raw_captcha_answer = isset($_POST['captcha_answer']) ? trim($_POST['captcha_answer']) : '';

    if ($expected_answer === null || $captcha_expires < time()) {
        echo json_encode(['success' => false, 'message' => 'Security check expired. Please solve the new math question.']);
        exit;
    }

    if ($raw_captcha_answer === '' || !preg_match('/^\d+$/', $raw_captcha_answer) || (int)$raw_captcha_answer !== (int)$expected_answer) {
        echo json_encode(['success' => false, 'message' => 'Incorrect security check answer. Please try again.']);
        exit;
    }
    
    // Get additional data
    $ip_address = $_SERVER['REMOTE_ADDR'] ?? '';
    $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';
    
    // Get database connection
    $pdo = getDBConnection();
    
    // Check for duplicate submission within the last 5 minutes
    $stmt = $pdo->prepare("
        SELECT id FROM contact_submissions 
        WHERE email = :email 
        AND phone = :phone 
        AND service = :service 
        AND created_at > DATE_SUB(NOW(), INTERVAL 5 MINUTE)
        LIMIT 1
    ");
    
    $stmt->execute([
        ':email' => $email,
        ':phone' => $phone,
        ':service' => $service
    ]);
    
    if ($stmt->fetch()) {
        // Log the duplicate attempt (optional)
        error_log("Duplicate submission prevented for: $email, $service");
        
        // Return success message to user as if it was submitted to avoid confusion or multiple retries
        echo json_encode(['success' => true, 'message' => 'Thank you! Your request has been received.']);
        exit;
    }
    
    // Insert into database
    $stmt = $pdo->prepare("
        INSERT INTO contact_submissions 
        (first_name, last_name, phone, email, service, message, ip_address, user_agent) 
        VALUES (:first_name, :last_name, :phone, :email, :service, :message, :ip_address, :user_agent)
    ");
    
    $stmt->execute([
        ':first_name' => $first_name,
        ':last_name' => $last_name,
        ':phone' => $phone,
        ':email' => $email,
        ':service' => $service,
        ':message' => $message,
        ':ip_address' => $ip_address,
        ':user_agent' => $user_agent
    ]);
    
    $response['success'] = true;
    $response['message'] = 'Thank you! Your request has been submitted successfully. We will contact you soon.';
    
} catch (Exception $e) {
    error_log("Contact form error: " . $e->getMessage());
    // Return detailed error temporarily for debugging
    $response['message'] = 'Error: ' . $e->getMessage();
}

echo json_encode($response);

