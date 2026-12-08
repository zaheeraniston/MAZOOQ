<?php
require_once __DIR__ . '/../includes/functions.php';
header('Content-Type: application/json');

function b64url_encode(string $bin): string {
    return rtrim(strtr(base64_encode($bin), '+/', '-_'), '=');
}

$input = json_decode(file_get_contents('php://input'), true) ?: [];
$action = $_GET['action'] ?? $input['action'] ?? '';
$host = explode(':', $_SERVER['HTTP_HOST'] ?? 'localhost')[0];

if ($action === 'reg_challenge') {
    if (empty($_SESSION['salesman_id'])) {
        http_response_code(401);
        echo json_encode(['ok' => false, 'error' => 'Please login first']);
        exit;
    }
    $sid = (int)$_SESSION['salesman_id'];
    $s = db()->query("SELECT id, name, phone, salesman_code FROM salesmen WHERE id = $sid")->fetch();
    $challenge = b64url_encode(random_bytes(32));
    $_SESSION['webauthn_reg_challenge'] = $challenge;
    echo json_encode([
        'ok' => true,
        'challenge' => $challenge,
        'rp' => ['name' => 'MAZOOQ Partner', 'id' => $host],
        'user' => [
            'id' => b64url_encode('mzp_' . $s['id']),
            'name' => $s['phone'],
            'displayName' => $s['name'] . ' (' . $s['salesman_code'] . ')'
        ]
    ]);
    exit;
}

if ($action === 'register') {
    if (empty($_SESSION['salesman_id'])) {
        http_response_code(401);
        echo json_encode(['ok' => false, 'error' => 'Unauthorized']);
        exit;
    }
    $credId = trim((string)($input['credential_id'] ?? ''));
    $clientJson = base64_decode(strtr((string)($input['client_data_json'] ?? ''), '-_', '+/'));
    $clientData = json_decode($clientJson, true);
    $expectedCh = $_SESSION['webauthn_reg_challenge'] ?? '';

    if ($credId === '' || empty($clientData['challenge']) || $expectedCh === '' || !hash_equals($expectedCh, $clientData['challenge'])) {
        echo json_encode(['ok' => false, 'error' => 'Biometric challenge verification failed']);
        exit;
    }
    unset($_SESSION['webauthn_reg_challenge']);
    $sid = (int)$_SESSION['salesman_id'];
    $label = substr(trim((string)($input['device_label'] ?? 'Biometric Device')), 0, 120);
    db()->prepare("INSERT INTO partner_biometrics (salesman_id, credential_id, device_label) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE salesman_id = VALUES(salesman_id), device_label = VALUES(device_label)")
        ->execute([$sid, $credId, $label]);
    echo json_encode(['ok' => true, 'message' => 'Biometric login enabled for your Partner ID!']);
    exit;
}

if ($action === 'disable') {
    if (empty($_SESSION['salesman_id'])) {
        http_response_code(401);
        echo json_encode(['ok' => false]);
        exit;
    }
    $sid = (int)$_SESSION['salesman_id'];
    db()->prepare("DELETE FROM partner_biometrics WHERE salesman_id = ?")->execute([$sid]);
    echo json_encode(['ok' => true]);
    exit;
}

if ($action === 'login_challenge') {
    $credId = trim((string)($input['credential_id'] ?? ''));
    $stmt = db()->prepare("SELECT pb.credential_id, s.id, s.is_active FROM partner_biometrics pb JOIN salesmen s ON s.id = pb.salesman_id WHERE pb.credential_id = ? LIMIT 1");
    $stmt->execute([$credId]);
    $row = $stmt->fetch();
    if (!$row || !$row['is_active']) {
        echo json_encode(['ok' => false, 'error' => 'No active biometric profile found for this device.']);
        exit;
    }
    $challenge = b64url_encode(random_bytes(32));
    $_SESSION['webauthn_login_challenge'] = $challenge;
    echo json_encode(['ok' => true, 'challenge' => $challenge, 'rpId' => $host]);
    exit;
}

if ($action === 'verify_login') {
    $credId = trim((string)($input['credential_id'] ?? ''));
    $clientJson = base64_decode(strtr((string)($input['client_data_json'] ?? ''), '-_', '+/'));
    $clientData = json_decode($clientJson, true);
    $expectedCh = $_SESSION['webauthn_login_challenge'] ?? '';

    if ($credId === '' || empty($clientData['challenge']) || $expectedCh === '' || !hash_equals($expectedCh, $clientData['challenge'])) {
        echo json_encode(['ok' => false, 'error' => 'Biometric verification expired or invalid']);
        exit;
    }
    unset($_SESSION['webauthn_login_challenge']);

    $stmt = db()->prepare("SELECT s.* FROM partner_biometrics pb JOIN salesmen s ON s.id = pb.salesman_id WHERE pb.credential_id = ? AND s.is_active = 1 LIMIT 1");
    $stmt->execute([$credId]);
    $s = $stmt->fetch();
    if (!$s) {
        echo json_encode(['ok' => false, 'error' => 'Partner account not found or suspended']);
        exit;
    }
    $_SESSION['salesman_id'] = (int)$s['id'];
    $_SESSION['salesman_name'] = $s['name'];
    echo json_encode(['ok' => true, 'redirect' => BASE_URL . '/partner/index.php']);
    exit;
}

echo json_encode(['ok' => false, 'error' => 'Invalid action']);
