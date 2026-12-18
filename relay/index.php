<?php
// Wake Up Muse 中継受け口
// 外の仕組みが合言葉付きで知らせを送り、スペース側が合言葉付きで取りに来る。
// 合言葉そのものは置かない。スペースが最初に合言葉の要約（sha256）を
// 登録して鍵をかけ、それ以降の登録は断る。
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, X-Wake-Secret');
if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) === 'OPTIONS') {
    http_response_code(204);
    exit;
}

$dataFile = __DIR__ . '/data.php';

function load_state(string $dataFile): array {
    if (!is_file($dataFile)) {
        return ['secretHash' => null, 'notices' => []];
    }
    $raw = (string) file_get_contents($dataFile);
    $pos = strpos($raw, "\n");
    if ($pos === false) {
        return ['secretHash' => null, 'notices' => []];
    }
    $state = json_decode(substr($raw, $pos + 1), true);
    if (!is_array($state) || !isset($state['notices']) || !is_array($state['notices'])) {
        return ['secretHash' => null, 'notices' => []];
    }
    return $state;
}

function save_state(string $dataFile, array $state): bool {
    $body = "<?php exit; ?>\n" . json_encode($state, JSON_UNESCAPED_UNICODE);
    return file_put_contents($dataFile, $body, LOCK_EX) !== false;
}

function reply(int $status, array $body): void {
    http_response_code($status);
    echo json_encode($body, JSON_UNESCAPED_UNICODE);
    exit;
}

function request_body(): array {
    $raw = (string) file_get_contents('php://input');
    if ($raw === '') {
        return [];
    }
    $body = json_decode($raw, true);
    return is_array($body) ? $body : [];
}

function secret_ok(array $state): bool {
    if (empty($state['secretHash']) || !is_string($state['secretHash'])) {
        return false;
    }
    $given = (string) ($_SERVER['HTTP_X_WAKE_SECRET'] ?? '');
    if ($given === '') {
        return false;
    }
    return hash_equals($state['secretHash'], hash('sha256', $given));
}

$action = (string) ($_GET['action'] ?? 'health');
$method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
$state = load_state($dataFile);

if ($action === 'health') {
    reply(200, ['ok' => true, 'paired' => !empty($state['secretHash']), 'waiting' => count($state['notices'])]);
}

if ($action === 'pair') {
    if ($method !== 'POST') {
        reply(405, ['ok' => false, 'error' => 'method_not_allowed']);
    }
    if (!empty($state['secretHash'])) {
        reply(409, ['ok' => false, 'error' => 'already_paired']);
    }
    $body = request_body();
    $hash = strtolower(trim((string) ($body['secretHash'] ?? '')));
    if (!preg_match('/^[0-9a-f]{64}$/', $hash)) {
        reply(400, ['ok' => false, 'error' => 'secret_hash_required']);
    }
    $state['secretHash'] = $hash;
    if (!save_state($dataFile, $state)) {
        reply(500, ['ok' => false, 'error' => 'save_failed']);
    }
    reply(200, ['ok' => true, 'paired' => true]);
}

if ($action === 'post') {
    if ($method !== 'POST') {
        reply(405, ['ok' => false, 'error' => 'method_not_allowed']);
    }
    if (!secret_ok($state)) {
        reply(403, ['ok' => false, 'error' => 'secret_mismatch']);
    }
    $body = request_body();
    $noticeKey = trim((string) ($body['noticeKey'] ?? ''));
    $title = trim((string) ($body['title'] ?? ''));
    $text = trim((string) ($body['body'] ?? ''));
    if ($noticeKey === '' || $title === '') {
        reply(400, ['ok' => false, 'error' => 'notice_key_and_title_required']);
    }
    foreach ($state['notices'] as $notice) {
        if (($notice['noticeKey'] ?? '') === $noticeKey) {
            reply(200, ['ok' => true, 'accepted' => true, 'duplicate' => true]);
        }
    }
    $state['notices'][] = [
        'noticeKey' => $noticeKey,
        'title' => $title,
        'body' => $text,
        'receivedAt' => gmdate('c'),
    ];
    if (!save_state($dataFile, $state)) {
        reply(500, ['ok' => false, 'error' => 'save_failed']);
    }
    reply(200, ['ok' => true, 'accepted' => true, 'duplicate' => false]);
}

if ($action === 'fetch') {
    if (!secret_ok($state)) {
        reply(403, ['ok' => false, 'error' => 'secret_mismatch']);
    }
    reply(200, ['ok' => true, 'notices' => array_values($state['notices'])]);
}

if ($action === 'ack') {
    if ($method !== 'POST') {
        reply(405, ['ok' => false, 'error' => 'method_not_allowed']);
    }
    if (!secret_ok($state)) {
        reply(403, ['ok' => false, 'error' => 'secret_mismatch']);
    }
    $body = request_body();
    $keys = $body['noticeKeys'] ?? [];
    if (!is_array($keys)) {
        reply(400, ['ok' => false, 'error' => 'notice_keys_required']);
    }
    $remove = array_fill_keys(array_map('strval', $keys), true);
    $before = count($state['notices']);
    $state['notices'] = array_values(array_filter($state['notices'], function ($notice) use ($remove) {
        return !isset($remove[(string) ($notice['noticeKey'] ?? '')]);
    }));
    if (!save_state($dataFile, $state)) {
        reply(500, ['ok' => false, 'error' => 'save_failed']);
    }
    reply(200, ['ok' => true, 'removed' => $before - count($state['notices'])]);
}


reply(404, ['ok' => false, 'error' => 'unknown_action']);
