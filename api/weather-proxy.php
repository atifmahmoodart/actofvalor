<?php
/**
 * Weather Proxy
 * Fetches weather alerts and current conditions from NWS (no API key required)
 * This proxy is needed to avoid CORS issues when fetching RSS feeds and API data
 */

header('Access-Control-Allow-Origin: *');

$url = isset($_GET['url']) ? $_GET['url'] : '';

if (empty($url)) {
    http_response_code(400);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Missing URL parameter';
    exit;
}

// Validate URL is from NWS
if (strpos($url, 'alerts.weather.gov') === false && strpos($url, 'api.weather.gov') === false) {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Invalid URL';
    exit;
}

// Determine content type based on URL
$isJson = strpos($url, 'api.weather.gov') !== false;

// Set content type header first
if ($isJson) {
    header('Content-Type: application/json; charset=utf-8');
} else {
    header('Content-Type: application/xml; charset=utf-8');
}

// Fetch the weather data
$ch = curl_init($url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 10);
curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (compatible; Act of Valor Weather Alerts)');
// NWS API requires Accept header
if ($isJson) {
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Accept: application/geo+json']);
}

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$error = curl_error($ch);
curl_close($ch);

if ($httpCode === 200 && $response !== false && empty($error) && strlen($response) > 0) {
    // Output the actual response from weather API
    echo $response;
} else {
    // On failure, return empty but valid Atom feed matching NWS format exactly
    // Build XML as single string to ensure no whitespace issues
    $emptyFeed = '<?xml version="1.0" encoding="UTF-8"?>' . "\n" .
                 '<feed xmlns="http://www.w3.org/2005/Atom" xmlns:cap="urn:oasis:names:tc:emergency:cap:1.2">' . "\n" .
                 '<id>weather-alerts-empty</id>' . "\n" .
                 '<title>Weather Alerts</title>' . "\n" .
                 '<updated>' . date('c') . '</updated>' . "\n" .
                 '<author><name>NWS</name></author>' . "\n" .
                 '</feed>';
    echo $emptyFeed;
}
?>
