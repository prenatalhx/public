<?php
// Počítadlo návštěv - max 1x denně z jedné IP
$counterFile = 'counter.txt';
$ipsFile = 'visitor_ips.json';
$logFile = 'visitor_log.json';
$detailsFile = 'visitor_details.json';

// Získej IP adresu návštěvníka
$ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
$today = date('Y-m-d');
$timestamp = date('Y-m-d H:i:s');
$hour = (int)date('G');

// Získej User Agent info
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

// Získej referrer source
function getReferrerSource($ref) {
    if (empty($ref) || $ref === 'direct') return 'Direct';

    if (strpos($ref, 'facebook.com') !== false || strpos($ref, 'fb.com') !== false) return 'Facebook';
    if (strpos($ref, 'instagram.com') !== false) return 'Instagram';
    if (strpos($ref, 'google.com') !== false || strpos($ref, 'google.cz') !== false) return 'Google';
    if (strpos($ref, 't.co') !== false || strpos($ref, 'twitter.com') !== false) return 'Twitter';
    if (strpos($ref, 'youtube.com') !== false) return 'YouTube';

    $host = parse_url($ref, PHP_URL_HOST);
    return $host ?: 'Other';
}

$source = getReferrerSource($referrer);

// Pokud soubor neexistuje, vytvoř ho
if (!file_exists($counterFile)) {
    file_put_contents($counterFile, '0');
}

if (!file_exists($ipsFile)) {
    file_put_contents($ipsFile, '{}');
}

if (!file_exists($logFile)) {
    file_put_contents($logFile, '[]');
}

if (!file_exists($detailsFile)) {
    file_put_contents($detailsFile, '[]');
}

// Přečti data
$count = (int)file_get_contents($counterFile);
$ipsData = json_decode(file_get_contents($ipsFile), true) ?? [];
$logData = json_decode(file_get_contents($logFile), true) ?? [];
$detailsData = json_decode(file_get_contents($detailsFile), true) ?? [];

// Vyčisti staré záznamy (starší než dnes)
$ipsData = array_filter($ipsData, function($date) use ($today) {
    return $date === $today;
});

// Zkontroluj, jestli IP už dnes navštívila
$shouldCount = !isset($ipsData[$ip]) || $ipsData[$ip] !== $today;
$isReturning = isset($ipsData[$ip]);

// LOG: Aktualizuj denní statistiku (VŽDY - i pro opakované návštěvy)
$todayLogExists = false;
foreach ($logData as $key => $entry) {
    if ($entry['date'] === $today) {
        if ($shouldCount) {
            $logData[$key]['total_count']++;
            $logData[$key]['daily_visits']++;
        }
        $logData[$key]['total_pageviews'] = ($logData[$key]['total_pageviews'] ?? 0) + 1;
        $logData[$key]['last_update'] = $timestamp;
        $todayLogExists = true;
        break;
    }
}

// Pokud záznam pro dnešek neexistuje, vytvoř ho
if (!$todayLogExists) {
    $logData[] = [
        'date' => $today,
        'total_count' => $shouldCount ? 1 : 0,
        'daily_visits' => $shouldCount ? 1 : 0,
        'total_pageviews' => 1,
        'first_visit' => $timestamp,
        'last_update' => $timestamp
    ];
}

// Ulož log (uchovej pouze posledních 90 dní)
$logData = array_slice($logData, -90);
file_put_contents($logFile, json_encode($logData, JSON_PRETTY_PRINT));

// DETAILNÍ LOG: Zaznamenej každou návštěvu s plnými detaily (VŽDY - i opakované)
$detailsData[] = [
    'timestamp' => $timestamp,
    'date' => $today,
    'hour' => $hour,
    'ip' => $ip,
    'source' => $source,
    'referrer' => $referrer,
    'device' => $deviceInfo['device'],
    'browser' => $deviceInfo['browser'],
    'os' => $deviceInfo['os'],
    'is_returning' => $isReturning
];

// Uchovej pouze posledních 1000 detailních záznamů
$detailsData = array_slice($detailsData, -1000);
file_put_contents($detailsFile, json_encode($detailsData, JSON_PRETTY_PRINT));

if ($shouldCount) {
    // Zvyš počet a zaznamenaj IP
    $count++;
    $ipsData[$ip] = $today;

    // Ulož
    file_put_contents($counterFile, $count);
    file_put_contents($ipsFile, json_encode($ipsData));
}

// Vrať počet jako JSON
header('Content-Type: application/json');
echo json_encode(['count' => $count]);
?>
