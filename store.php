<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, private');
header('X-Content-Type-Options: nosniff');

function respond(int $status, array $payload): void
{
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

$host = strtolower((string)($_SERVER['HTTP_HOST'] ?? ''));
$host = preg_replace('/:\\d+$/', '', $host) ?? $host;
$remote = strtolower((string)($_SERVER['REMOTE_ADDR'] ?? ''));
$localHosts = ['localhost', '127.0.0.1', '[::1]', '::1'];
if (!in_array($host, $localHosts, true) || !in_array($remote, ['127.0.0.1', '::1', '::ffff:127.0.0.1'], true)) {
    respond(403, ['ok' => false, 'error' => 'Esta conexão de demonstração aceita apenas acessos locais.']);
}

$tables = ['users', 'doctors', 'appointments', 'favorites', 'messages', 'payments'];
$storePath = dirname(__DIR__) . '/storage/haname.json';
$storageDir = dirname($storePath);
if (!is_dir($storageDir) && !mkdir($storageDir, 0770, true) && !is_dir($storageDir)) {
    respond(500, ['ok' => false, 'error' => 'Não foi possível preparar o armazenamento JSON local.']);
}
if (!is_writable($storageDir)) {
    respond(500, ['ok' => false, 'error' => 'A pasta de armazenamento precisa permitir gravação local.']);
}

function readDatabase(string $path, array $tables): array
{
    $empty = array_fill_keys($tables, []);
    $empty['preferences'] = [];
    if (!is_file($path)) {
        return ['initialized' => false, 'data' => $empty, 'updatedAt' => null];
    }
    $handle = fopen($path, 'rb');
    if ($handle === false) {
        respond(500, ['ok' => false, 'error' => 'Não foi possível ler o arquivo JSON local.']);
    }
    flock($handle, LOCK_SH);
    $raw = stream_get_contents($handle);
    flock($handle, LOCK_UN);
    fclose($handle);
    $decoded = json_decode((string)$raw, true);
    if (!is_array($decoded) || !isset($decoded['data']) || !is_array($decoded['data'])) {
        respond(500, ['ok' => false, 'error' => 'O JSON local está inválido; restaure uma cópia antes de continuar.']);
    }
    $data = $empty;
    foreach ($tables as $table) {
        if (isset($decoded['data'][$table]) && is_array($decoded['data'][$table])) {
            $data[$table] = $decoded['data'][$table];
        }
    }
    if (isset($decoded['data']['preferences']) && is_array($decoded['data']['preferences'])) {
        $data['preferences'] = $decoded['data']['preferences'];
    }
    return ['initialized' => true, 'data' => $data, 'updatedAt' => $decoded['updatedAt'] ?? null];
}

$method = strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET'));
if ($method === 'GET') {
    $state = readDatabase($storePath, $tables);
    respond(200, ['ok' => true, 'version' => 1, 'initialized' => $state['initialized'], 'updatedAt' => $state['updatedAt'], 'data' => $state['data']]);
}

if ($method !== 'PUT') {
    header('Allow: GET, PUT');
    respond(405, ['ok' => false, 'error' => 'Método não permitido.']);
}

$length = (int)($_SERVER['CONTENT_LENGTH'] ?? 0);
if ($length > 4 * 1024 * 1024) {
    respond(413, ['ok' => false, 'error' => 'O JSON ultrapassa o limite local de 4 MiB.']);
}
$raw = file_get_contents('php://input', false, null, 0, 4 * 1024 * 1024 + 1);
if ($raw === false || strlen($raw) > 4 * 1024 * 1024) {
    respond(413, ['ok' => false, 'error' => 'O JSON está ausente ou é muito grande.']);
}
$payload = json_decode($raw, true);
if (!is_array($payload) || !isset($payload['data']) || !is_array($payload['data'])) {
    respond(400, ['ok' => false, 'error' => 'Envie um objeto JSON contendo data.']);
}
$state = readDatabase($storePath, $tables);
$data = $state['data'];
foreach ($tables as $table) {
    if (array_key_exists($table, $payload['data'])) {
        if (!is_array($payload['data'][$table])) {
            respond(400, ['ok' => false, 'error' => 'Cada tabela precisa ser uma lista JSON.']);
        }
        $data[$table] = $payload['data'][$table];
    }
}
if (array_key_exists('preferences', $payload['data'])) {
    if (!is_array($payload['data']['preferences'])) {
        respond(400, ['ok' => false, 'error' => 'preferences precisa ser um objeto JSON.']);
    }
    $preferences = [];
    foreach ($payload['data']['preferences'] as $key => $value) {
        if (!is_string($key) || strlen($key) > 128) {
            respond(400, ['ok' => false, 'error' => 'Chave de preferência inválida.']);
        }
        if ($key === 'apiEndpoint' || $key === 'apiDisabled') {
            continue;
        }
        $preferences[$key] = $value;
    }
    $data['preferences'] = $preferences;
}
$record = ['version' => 1, 'updatedAt' => gmdate('c'), 'data' => $data];
$json = json_encode($record, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
if ($json === false) {
    respond(400, ['ok' => false, 'error' => 'Não foi possível serializar os dados JSON.']);
}
$handle = fopen($storePath, 'c+b');
if ($handle === false) {
    respond(500, ['ok' => false, 'error' => 'Não foi possível abrir o armazenamento JSON para gravação.']);
}
if (!flock($handle, LOCK_EX)) {
    fclose($handle);
    respond(503, ['ok' => false, 'error' => 'O armazenamento JSON está ocupado. Tente novamente.']);
}
$contents = $json . PHP_EOL;
$bytes = ftruncate($handle, 0) && rewind($handle) ? fwrite($handle, $contents) : false;
$written = $bytes === strlen($contents) && fflush($handle);
flock($handle, LOCK_UN);
fclose($handle);
@chmod($storePath, 0660);
if (!$written) {
    respond(500, ['ok' => false, 'error' => 'Falha ao gravar o arquivo JSON local.']);
}
respond(200, ['ok' => true, 'version' => 1, 'updatedAt' => $record['updatedAt']]);
