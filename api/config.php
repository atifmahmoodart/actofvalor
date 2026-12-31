<?php
/**
 * Public Configuration Endpoint
 * Provides necessary public keys and environment flags to the frontend
 */

header('Content-Type: application/json');
require_once __DIR__ . '/../config/database.php';

echo json_encode([
    'is_production' => defined('IS_PRODUCTION') ? IS_PRODUCTION : false
]);
