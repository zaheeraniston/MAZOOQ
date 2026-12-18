<?php
/**
 * India Post Real-Time Tracking Webhook Endpoint (Approach Doc Section 1.8)
 * Receives POST JSON events from India Post and syncs shipment + order status.
 */
require_once __DIR__ . '/../includes/indiapost.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'GET' || $_SERVER['REQUEST_METHOD'] === 'HEAD') {
    echo json_encode(['success' => true, 'message' => 'MAZOOQ India Post Webhook is active']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method Not Allowed']);
    exit;
}

$client = new IndiaPostClient();
$expectedSecret = $client->setting('indiapost_webhook_secret', '');
if ($expectedSecret !== '') {
    $provided = $_SERVER['HTTP_X_WEBHOOK_SECRET'] ?? ($_GET['secret'] ?? '');
    if (!hash_equals($expectedSecret, (string)$provided)) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Invalid webhook secret']);
        exit;
    }
}

$raw = file_get_contents('php://input');
if (trim((string)$raw) === '') {
    echo json_encode(['success' => true, 'message' => 'MAZOOQ India Post Webhook ready']);
    exit;
}
$data = json_decode((string)$raw, true);
if (!is_array($data)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid JSON payload']);
    exit;
}

$articleNo = trim((string)($data['article_number'] ?? ''));
$eventCode = trim((string)($data['event_code'] ?? ''));
$eventDesc = trim((string)($data['event_description'] ?? $eventCode));
$eventOffice = trim((string)($data['event_office_name'] ?? ''));
$eventDate = trim((string)($data['event_date'] ?? date('Y-m-d')));
$eventTime = trim((string)($data['event_time'] ?? date('H:i:s')));
$nonDelReason = trim((string)($data['non_delivery_reason'] ?? ''));
$sourceIp = $_SERVER['REMOTE_ADDR'] ?? '';

$eventAt = date('Y-m-d H:i:s', strtotime(trim("$eventDate $eventTime")) ?: time());

db()->prepare("INSERT INTO indiapost_webhook_logs (article_number, event_code, event_description, event_office_name, source_ip, payload_json, processed) VALUES (?, ?, ?, ?, ?, ?, 0)")
    ->execute([$articleNo, $eventCode, $eventDesc, $eventOffice, $sourceIp, $raw]);
$logId = (int)db()->lastInsertId();

if ($articleNo !== '') {
    $stmt = db()->prepare("SELECT * FROM indiapost_shipments WHERE barcode_no = ? LIMIT 1");
    $stmt->execute([$articleNo]);
    $ship = $stmt->fetch();

    if ($ship) {
        $hist = json_decode((string)($ship['tracking_history_json'] ?? ''), true);
        if (!is_array($hist)) $hist = ['tracking_details' => []];
        if (!isset($hist['tracking_details']) || !is_array($hist['tracking_details'])) {
            $hist['tracking_details'] = [];
        }
        array_unshift($hist['tracking_details'], [
            'date' => $eventDate . 'T' . $eventTime,
            'time' => $eventTime,
            'office' => $eventOffice,
            'officeid' => (string)($data['event_office_facility_id'] ?? ''),
            'event' => $eventDesc,
            'event_code' => $eventCode,
            'remarks' => $nonDelReason,
            'rts' => stripos($eventCode, 'RTS') !== false || stripos($eventDesc, 'return') !== false,
        ]);

        $isDelivered = stripos($eventCode, 'DELIV') !== false || (stripos($eventDesc, 'delivered') !== false && stripos($eventDesc, 'not delivered') === false);
        $isRts = stripos($eventCode, 'RTS') !== false;
        $bStatus = $isRts ? 'rts' : ($isDelivered ? 'delivered' : 'booked');

        db()->prepare("UPDATE indiapost_shipments SET last_event_code=?, last_event_desc=?, last_event_office=?, last_event_at=?, booking_status=?, tracking_history_json=? WHERE id=?")
            ->execute([$eventCode, $eventDesc, $eventOffice, $eventAt, $bStatus, json_encode($hist), (int)$ship['id']]);
    }

    $client->syncOrderFromEvent($articleNo, "$eventCode $eventDesc", $eventOffice, '', stripos($eventCode, 'RTS') !== false);
    db()->prepare("UPDATE indiapost_webhook_logs SET processed = 1 WHERE id = ?")->execute([$logId]);
}

echo json_encode(['success' => true, 'message' => 'Webhook processed', 'article_number' => $articleNo]);
