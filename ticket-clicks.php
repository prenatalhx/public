<?php
// Počítadlo kliknutí na tlačítka s lístky
$clicksFile = 'ticket_clicks.txt';
$logFile = 'ticket_clicks_log.json';
$detailsFile = 'ticket_clicks_details.json';

// Získej info
$today = date('Y-m-d');
$timestamp = date('Y-m-d H:i:s');
$hour = (int)date('G');
$ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
$userAgent = $_SERVER['HTTP_USER_AGENT'] ?? 'unknown';
$referrer = $_SERVER['HTTP_REFERER'] ?? 'direct';

// Parse User Agent pro device/browser/OS
function parseUserAgent($ua) {
    $device = 'Desktop';
    $browser = 'Unknown';
    $os = 'Unknown';

    // Device detection
    if (preg_match('/mobile|android|iphone|ipad|ipod/i', $ua)) {
        if (preg_match('/ipad/i', $ua)) {
            $device = 'Tablet';
        } else {
            $device = 'Mobile';
        }
    } elseif (preg_match('/tablet/i', $ua)) {
        $device = 'Tablet';
    }

    // Browser detection
    if (preg_match('/edg/i', $ua)) {
        $browser = 'Edge';
    } elseif (preg_match('/chrome/i', $ua)) {
        $browser = 'Chrome';
    } elseif (preg_match('/safari/i', $ua)) {
        $browser = 'Safari';
    } elseif (preg_match('/firefox/i', $ua)) {
        $browser = 'Firefox';
    } elseif (preg_match('/opera|opr/i', $ua)) {
        $browser = 'Opera';
    }

    // OS detection
    if (preg_match('/windows/i', $ua)) {
        $os = 'Windows';
    } elseif (preg_match('/mac/i', $ua)) {
        $os = 'macOS';
    } elseif (preg_match('/linux/i', $ua)) {
        $os = 'Linux';
    } elseif (preg_match('/android/i', $ua)) {
        $os = 'Android';
    } elseif (preg_match('/ios|iphone|ipad/i', $ua)) {
        $os = 'iOS';
    }

    return ['device' => $device, 'browser' => $browser, 'os' => $os];
}

$deviceInfo = parseUserAgent($userAgent);

// Pokud soubor neexistuje, vytvoř ho
if (!file_exists($clicksFile)) {
    file_put_contents($clicksFile, '0');
}

if (!file_exists($logFile)) {
    file_put_contents($logFile, '[]');
}

if (!file_exists($detailsFile)) {
    file_put_contents($detailsFile, '[]');
}

// Přečti aktuální počet
$clicks = (int)file_get_contents($clicksFile);
$logData = json_decode(file_get_contents($logFile), true) ?? [];
$detailsData = json_decode(file_get_contents($detailsFile), true) ?? [];

// Pokud je to POST request, zvyš počet
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $clicks++;
    file_put_contents($clicksFile, $clicks);

    // LOG: Zaznamenej kliknutí s detaily
    $todayLogExists = false;
    foreach ($logData as $key => $entry) {
        if ($entry['date'] === $today) {
            $logData[$key]['total_clicks'] = $clicks;
            $logData[$key]['daily_clicks']++;
            $logData[$key]['last_click'] = $timestamp;
            $todayLogExists = true;
            break;
        }
    }

    // Pokud záznam pro dnešek neexistuje, vytvoř ho
    if (!$todayLogExists) {
        $logData[] = [
            'date' => $today,
            'total_clicks' => $clicks,
            'daily_clicks' => 1,
            'first_click' => $timestamp,
            'last_click' => $timestamp
        ];
    }

    // Ulož log (uchovej pouze posledních 90 dní)
    $logData = array_slice($logData, -90);
    file_put_contents($logFile, json_encode($logData, JSON_PRETTY_PRINT));

    // DETAILNÍ LOG: Zaznamenej každý klik s plnými detaily
    $detailsData[] = [
        'id' => uniqid(),
        'timestamp' => $timestamp,
        'date' => $today,
        'hour' => $hour,
        'ip' => $ip,
        'referrer' => $referrer,
        'device' => $deviceInfo['device'],
        'browser' => $deviceInfo['browser'],
        'os' => $deviceInfo['os'],
        'user_agent' => $userAgent
    ];

    // Uchovej pouze posledních 500 detailních záznamů
    $detailsData = array_slice($detailsData, -500);
    file_put_contents($detailsFile, json_encode($detailsData, JSON_PRETTY_PRINT));
}

// Vrať počet jako JSON
header('Content-Type: application/json');
echo json_encode(['clicks' => $clicks]);
?>
