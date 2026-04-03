<?php
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/config.php';

function respond($data, $code = 200) {
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function fail($message, $extra = [], $code = 500) {
    $payload = array_merge([
        'ok' => false,
        'message' => $message
    ], $extra);

    respond($payload, $code);
}

function glpiRequest($method, $endpoint, $headers = []) {
    $ch = curl_init();

    if ($ch === false) {
        fail('No se pudo inicializar cURL');
    }

    $allHeaders = array_merge([
        'Content-Type: application/json',
        'App-Token: ' . GLPI_APP_TOKEN
    ], $headers);

    curl_setopt($ch, CURLOPT_URL, GLPI_URL . $endpoint);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
    curl_setopt($ch, CURLOPT_HTTPHEADER, $allHeaders);
    curl_setopt($ch, CURLOPT_TIMEOUT, 20);

    $raw = curl_exec($ch);

    if ($raw === false) {
        $err = curl_error($ch);
        $errno = curl_errno($ch);
        curl_close($ch);

        fail('Error cURL al consultar GLPI', [
            'curl_errno' => $errno,
            'curl_error' => $err
        ]);
    }

    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    $decoded = json_decode($raw, true);

    return [$httpCode, $decoded, $raw];
}

function initSession() {
    list($httpCode, $decoded, $raw) = glpiRequest(
        'GET',
        '/initSession',
        ['Authorization: user_token ' . GLPI_USER_TOKEN]
    );

    if ($httpCode < 200 || $httpCode >= 300 || !is_array($decoded) || empty($decoded['session_token'])) {
        $extra = ['http_code' => $httpCode];

        if (defined('GLPI_DEBUG') && GLPI_DEBUG) {
            $extra['raw'] = $raw;
            $extra['decoded'] = $decoded;
        }

        fail('No se pudo iniciar sesión en GLPI', $extra);
    }

    return $decoded['session_token'];
}

function killSession($sessionToken) {
    glpiRequest('GET', '/killSession', [
        'Session-Token: ' . $sessionToken
    ]);
}

function searchComputerBySerial($serial, $sessionToken) {
    $fieldId = GLPI_COMPUTER_SERIAL_FIELD_ID;

    // Solo buscamos para obtener el ID del equipo
    $endpoint = '/search/Computer'
        . '?criteria[0][field]=' . urlencode($fieldId)
        . '&criteria[0][searchtype]=contains'
        . '&criteria[0][value]=' . urlencode($serial)
        . '&forcedisplay[0]=2'; // Solo necesitamos el ID

    list($httpCode, $decoded, $raw) = glpiRequest('GET', $endpoint, [
        'Session-Token: ' . $sessionToken
    ]);

    if ($httpCode < 200 || $httpCode >= 300 || !is_array($decoded)) {
        $extra = ['http_code' => $httpCode];

        if (defined('GLPI_DEBUG') && GLPI_DEBUG) {
            $extra['raw'] = $raw;
            $extra['decoded'] = $decoded;
            $extra['endpoint'] = $endpoint;
        }

        fail('Error buscando equipo en GLPI', $extra);
    }

    return $decoded;
}

function getComputerDetails($computerId, $sessionToken) {
    // Usamos getMultipleItems con with_notes=true
    $endpoint = '/Computer/' . urlencode($computerId) . '?with_notes=true';

    list($httpCode, $decoded, $raw) = glpiRequest('GET', $endpoint, [
        'Session-Token: ' . $sessionToken
    ]);

    if ($httpCode < 200 || $httpCode >= 300 || !is_array($decoded)) {
        $extra = ['http_code' => $httpCode];

        if (defined('GLPI_DEBUG') && GLPI_DEBUG) {
            $extra['raw'] = $raw;
            $extra['decoded'] = $decoded;
        }

        fail('Error obteniendo detalles del equipo', $extra);
    }

    return $decoded;
}

function getManufacturerName($manufacturerId, $sessionToken) {
    if (!$manufacturerId) return null;

    list($httpCode, $decoded, $raw) = glpiRequest('GET', '/Manufacturer/' . urlencode($manufacturerId), [
        'Session-Token: ' . $sessionToken
    ]);

    if ($httpCode >= 200 && $httpCode < 300 && is_array($decoded)) {
        return $decoded['name'] ?? null;
    }

    return null;
}

function getComputerModelName($modelId, $sessionToken) {
    if (!$modelId) return null;

    list($httpCode, $decoded, $raw) = glpiRequest('GET', '/ComputerModel/' . urlencode($modelId), [
        'Session-Token: ' . $sessionToken
    ]);

    if ($httpCode >= 200 && $httpCode < 300 && is_array($decoded)) {
        return $decoded['name'] ?? null;
    }

    return null;
}

function getStateName($stateId, $sessionToken) {
    if (!$stateId) return null;

    list($httpCode, $decoded, $raw) = glpiRequest('GET', '/State/' . urlencode($stateId), [
        'Session-Token: ' . $sessionToken
    ]);

    if ($httpCode >= 200 && $httpCode < 300 && is_array($decoded)) {
        return $decoded['name'] ?? null;
    }

    return null;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    fail('Método no permitido', [], 405);
}

$rawInput = file_get_contents('php://input');

if ($rawInput === false || trim($rawInput) === '') {
    fail('Body vacío', [], 400);
}

$input = json_decode($rawInput, true);

if (!is_array($input)) {
    fail('JSON inválido', [
        'raw_input' => $rawInput
    ], 400);
}

$serial = trim($input['serial'] ?? '');

if ($serial === '') {
    fail('Falta serial', [], 400);
}

$sessionToken = initSession();

// 1. Buscar el equipo por serial
$searchResult = searchComputerBySerial($serial, $sessionToken);

$rows = $searchResult['data'] ?? [];

if (empty($rows)) {
    killSession($sessionToken);
    respond([
        'ok' => true,
        'found' => false,
        'serial' => $serial,
        'message' => 'No se encontró equipo en GLPI'
    ]);
}

$first = $rows[0];
$computerId = $first['2'] ?? null;

if (!$computerId) {
    killSession($sessionToken);
    fail('Se encontró resultado, pero no se pudo extraer el ID del equipo');
}

// 2. Obtener detalles completos con notas
$computer = getComputerDetails($computerId, $sessionToken);

// 3. Resolver nombres de relaciones
$manufacturerName = getManufacturerName($computer['manufacturers_id'] ?? null, $sessionToken);
$modelName = getComputerModelName($computer['computermodels_id'] ?? null, $sessionToken);
$stateName = getStateName($computer['states_id'] ?? null, $sessionToken);

// 4. Extraer notas si existen
$notes = '';
if (isset($computer['_notes']) && is_array($computer['_notes'])) {
    $notesArray = [];
    foreach ($computer['_notes'] as $note) {
        if (isset($note['content'])) {
            $notesArray[] = $note['content'];
        }
    }
    $notes = implode("\n\n", $notesArray);
}

killSession($sessionToken);

respond([
    'ok' => true,
    'found' => true,
    'serial' => $serial,
    'computer' => [
        'id' => $computer['id'] ?? null,
        'name' => $computer['name'] ?? null,
        'serial' => $computer['serial'] ?? $serial,
        'manufacturer' => $manufacturerName,
        'model' => $modelName,
        'state' => $stateName,
        'notes' => $notes
    ],
    'raw' => $computer
]);