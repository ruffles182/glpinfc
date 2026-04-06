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

function glpiRequest($method, $endpoint, $headers = [], $body = null) {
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

    if ($body !== null) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }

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

function createComputerNote($computerId, $content, $sessionToken) {
    $payload = [
        'input' => [
            'itemtype' => 'Computer',
            'items_id' => (int)$computerId,
            'content' => $content
        ]
    ];

    list($httpCode, $decoded, $raw) = glpiRequest(
        'POST',
        '/Notepad',
        [
            'Session-Token: ' . $sessionToken
        ],
        $payload
    );

    if ($httpCode < 200 || $httpCode >= 300) {
        $extra = ['http_code' => $httpCode];

        if (defined('GLPI_DEBUG') && GLPI_DEBUG) {
            $extra['raw'] = $raw;
            $extra['decoded'] = $decoded;
            $extra['payload'] = $payload;
        }

        fail('No se pudo crear la nota en GLPI', $extra, 500);
    }

    return $decoded;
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

$computerId = (int)($input['computer_id'] ?? 0);
$content = trim((string)($input['content'] ?? ''));

if ($computerId <= 0) {
    fail('Falta computer_id válido', [], 400);
}

if ($content === '') {
    fail('La nota está vacía', [], 400);
}

$sessionToken = initSession();

$result = createComputerNote($computerId, $content, $sessionToken);

killSession($sessionToken);

respond([
    'ok' => true,
    'message' => 'Nota agregada correctamente',
    'result' => $result
]);