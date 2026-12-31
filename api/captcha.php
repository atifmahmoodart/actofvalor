<?php
/**
 * Self-hosted Math CAPTCHA Endpoint
 * Generates a simple addition challenge and stores the expected answer
 * in the PHP session with a 10-minute expiration.
 */

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
    ]);
    session_start();
}

header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Cache-Control: post-check=0, pre-check=0', false);
header('Pragma: no-cache');
header('Expires: 0');

$a = random_int(1, 9);
$b = random_int(1, 9);

$_SESSION['contact_captcha_answer'] = $a + $b;
$_SESSION['contact_captcha_expires'] = time() + 600; // 10 minutes

echo json_encode([
    'question' => $a . ' + ' . $b,
]);
