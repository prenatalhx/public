<?php
// Endpoint pro příjem engagement metrik
$engagementFile = 'engagement_log.json';

// Získej data
$input = file_get_contents('php://input');
$data = json_decode($input, true);

if (!$data) {
    http_response_code(400);
    exit();
}

// Přidej metadata
$data['timestamp'] = date('Y-m-d H:i:s');
$data['date'] = date('Y-m-d');
$data['ip'] = $_SERVER['REMOTE_ADDR'] ?? 'unknown';

// Načti existující data
if (!file_exists($engagementFile)) {
    file_put_contents($engagementFile, '[]');
}

$engagementData = json_decode(file_get_contents($engagementFile), true) ?? [];

// Přidej nový záznam
$engagementData[] = $data;

// Uchovej pouze posledních 1000 záznamů
$engagementData = array_slice($engagementData, -1000);

// Ulož
file_put_contents($engagementFile, json_encode($engagementData, JSON_PRETTY_PRINT));

// Vrať success
header('Content-Type: application/json');
echo json_encode(['success' => true]);
?>
