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
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);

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

    $endpoint = '/search/Computer'
        . '?criteria[0][field]=' . urlencode($fieldId)
        . '&criteria[0][searchtype]=contains'
        . '&criteria[0][value]=' . urlencode($serial)
        . '&forcedisplay[0]=2';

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

function formatDateMx($dateString) {
    if (empty($dateString)) return '';
    $ts = strtotime($dateString);
    if (!$ts) return $dateString;
    return date('d/m/Y H:i', $ts);
}

function extractNoteDate($note) {
    $candidates = [
        'date_mod',
        'date_creation',
        'date',
        'date_update'
    ];

    foreach ($candidates as $key) {
        if (!empty($note[$key])) {
            return $note[$key];
        }
    }

    return '';
}

function extractNoteAuthor($note) {
    $candidates = [
        'users_id',
        'users_id_lastupdater',
        'users_id_editor'
    ];

    foreach ($candidates as $key) {
        if (isset($note[$key]) && $note[$key] !== '' && $note[$key] !== null) {
            return (string)$note[$key];
        }
    }

    return '';
}

function buildGlpiUiUrl($computerId) {
    // Convierte: http://IP/apirest.php  ->  http://IP/front/computer.form.php?id=123
    $base = preg_replace('#/apirest\.php$#', '', rtrim(GLPI_URL, '/'));
    return $base . '/front/computer.form.php?id=' . urlencode($computerId);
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

// 4. Extraer notas como ARRAY y ordenarlas (más reciente primero)
$notes = [];

if (isset($computer['_notes']) && is_array($computer['_notes'])) {
    foreach (array_reverse($computer['_notes']) as $note) {
        $content = trim((string)($note['content'] ?? ''));

        if ($content === '') {
            continue;
        }

        $rawDate = extractNoteDate($note);
        $author = extractNoteAuthor($note);

        $notes[] = [
            'id' => $note['id'] ?? null,
            'content' => $content,
            'raw_date' => $rawDate,
            'date' => formatDateMx($rawDate),
            'author' => $author
        ];
    }
}

// Ordenar: más reciente arriba
// usort($notes, function ($a, $b) {
//     $timeA = !empty($a['raw_date']) ? strtotime($a['raw_date']) : 0;
//     $timeB = !empty($b['raw_date']) ? strtotime($b['raw_date']) : 0;

//     if ($timeA === $timeB) {
//         return 0;
//     }

//     return ($timeA < $timeB) ? 1 : -1;
// });

// Compatibilidad con tu frontend viejo: seguimos generando texto plano
$notesText = '';
if (!empty($notes)) {
    $notesText = implode("\n\n", array_map(function ($n) {
        return $n['content'];
    }, $notes));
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
        'notes' => $notesText, // compatibilidad
        'glpi_url' => buildGlpiUiUrl($computer['id'] ?? $computerId)
    ],
    'notes' => $notes, // nuevo formato recomendado
    'raw' => $computer
]);