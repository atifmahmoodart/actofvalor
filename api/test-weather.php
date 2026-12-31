<?php
error_reporting(E_ALL);
ini_set('display_errors', 0);

echo "Testing weather-proxy.php\n\n";

// Simulate the GET request
$_GET['url'] = 'https://alerts.weather.gov/cap/wwaatmget.php?x=GAC057&y=0';

echo "URL from GET: " . $_GET['url'] . "\n";
echo "URL contains alerts.weather.gov: " . (strpos($_GET['url'], 'alerts.weather.gov') !== false ? 'YES' : 'NO') . "\n\n";

// Test cURL
$ch = curl_init($_GET['url']);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 10);
curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (compatible; Act of Valor Weather Alerts)');
$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$error = curl_error($ch);
curl_close($ch);

echo "cURL HTTP Code: $httpCode\n";
echo "cURL Error: " . ($error ?: 'None') . "\n";
echo "Response length: " . strlen($response) . "\n";
if ($response) {
    echo "First 200 chars of response:\n" . substr($response, 0, 200) . "\n";
}
?>
