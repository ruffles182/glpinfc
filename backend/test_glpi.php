<?php
header('Content-Type: application/json; charset=utf-8');
require_once 'config.php';

$ch = curl_init();

curl_setopt($ch, CURLOPT_URL, GLPI_URL . '/initSession');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Content-Type: application/json',
    'Authorization: user_token ' . GLPI_USER_TOKEN,
    'App-Token: ' . GLPI_APP_TOKEN
]);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

if (curl_errno($ch)) {
    echo json_encode([
        'ok' => false,
        'curl_error' => curl_error($ch)
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    curl_close($ch);
    exit;
}

curl_close($ch);

echo json_encode([
    'ok' => $httpCode < 300,
    'http_code' => $httpCode,
    'glpi_url' => GLPI_URL,
    'response' => json_decode($response, true),
    'raw' => $response
], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
