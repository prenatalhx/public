<?php
// Skrytá statistika - přístupná pouze přímým linkem
session_start();

// Heslo pro přístup
define('STATS_PASSWORD', 'gr00v3');

// Zpracování přihlášení
$loginError = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['password'])) {
    if ($_POST['password'] === STATS_PASSWORD) {
        $_SESSION['stats_authenticated'] = true;
        header('Location: ' . $_SERVER['PHP_SELF']);
        exit();
    } else {
        $loginError = 'Nesprávné heslo';
    }
}

// Zpracování odhlášení
if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: ' . $_SERVER['PHP_SELF']);
    exit();
}

// Kontrola přihlášení
$isAuthenticated = isset($_SESSION['stats_authenticated']) && $_SESSION['stats_authenticated'] === true;

// Komentáře - zpracování
$commentsFile = 'stats_comments.json';
if (!file_exists($commentsFile)) {
    file_put_contents($commentsFile, '[]');
}

$comments = json_decode(file_get_contents($commentsFile), true) ?? [];

// Přidání komentáře
if ($isAuthenticated && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_comment'])) {
    $name = trim($_POST['name'] ?? '');
    $message = trim($_POST['message'] ?? '');
    $isImportant = isset($_POST['is_important']) && $_POST['is_important'] === '1';

    if (!empty($name) && !empty($message)) {
        $newComment = [
            'id' => uniqid(),
            'name' => htmlspecialchars($name),
            'message' => htmlspecialchars($message),
            'timestamp' => date('Y-m-d H:i:s'),
            'ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown',
            'is_important' => $isImportant
        ];

        $comments[] = $newComment;
        file_put_contents($commentsFile, json_encode($comments, JSON_PRETTY_PRINT));

        header('Location: ' . $_SERVER['PHP_SELF']);
        exit();
    }
}

// Smazání komentáře
if ($isAuthenticated && isset($_GET['delete_comment'])) {
    $deleteId = $_GET['delete_comment'];
    $comments = array_filter($comments, function($comment) use ($deleteId) {
        return $comment['id'] !== $deleteId;
    });
    $comments = array_values($comments); // Reindex array
    file_put_contents($commentsFile, json_encode($comments, JSON_PRETTY_PRINT));

    header('Location: ' . $_SERVER['PHP_SELF']);
    exit();
}

// Announcements - zpracování
$announcementsFile = 'stats_announcements.json';
if (!file_exists($announcementsFile)) {
    file_put_contents($announcementsFile, '[]');
}

$announcements = json_decode(file_get_contents($announcementsFile), true) ?? [];

// Přidání komentáře do aktualit
if ($isAuthenticated && isset($_GET['add_to_announcements'])) {
    $commentId = $_GET['add_to_announcements'];

    // Najdi komentář
    $foundComment = null;
    foreach ($comments as $comment) {
        if ($comment['id'] === $commentId) {
            $foundComment = $comment;
            break;
        }
    }

    if ($foundComment) {
        $newAnnouncement = [
            'id' => uniqid(),
            'title' => '📢 Poznámka: ' . $foundComment['name'],
            'content' => $foundComment['message'],
            'timestamp' => date('Y-m-d H:i:s'),
            'source' => 'comment',
            'comment_id' => $commentId
        ];

        // Přidej na začátek pole (nejnovější nahoře)
        array_unshift($announcements, $newAnnouncement);
        file_put_contents($announcementsFile, json_encode($announcements, JSON_PRETTY_PRINT));
    }

    header('Location: ' . $_SERVER['PHP_SELF']);
    exit();
}

// Smazání aktuality
if ($isAuthenticated && isset($_GET['delete_announcement'])) {
    $deleteId = $_GET['delete_announcement'];
    $announcements = array_filter($announcements, function($announcement) use ($deleteId) {
        return $announcement['id'] !== $deleteId;
    });
    $announcements = array_values($announcements); // Reindex array
    file_put_contents($announcementsFile, json_encode($announcements, JSON_PRETTY_PRINT));

    header('Location: ' . $_SERVER['PHP_SELF']);
    exit();
}

$visitorLog = json_decode(file_get_contents('visitor_log.json'), true) ?? [];
$ticketLog = json_decode(file_get_contents('ticket_clicks_log.json'), true) ?? [];

// Načti pokročilá data
$visitorDetails = file_exists('visitor_details.json') ? json_decode(file_get_contents('visitor_details.json'), true) ?? [] : [];
$ticketClicksDetails = file_exists('ticket_clicks_details.json') ? json_decode(file_get_contents('ticket_clicks_details.json'), true) ?? [] : [];
$engagementLog = file_exists('engagement_log.json') ? json_decode(file_get_contents('engagement_log.json'), true) ?? [] : [];
$zunClicksLog = file_exists('zun_clicks_log.json') ? json_decode(file_get_contents('zun_clicks_log.json'), true) ?? [] : [];
$zunClicksDetails = file_exists('zun_clicks_details.json') ? json_decode(file_get_contents('zun_clicks_details.json'), true) ?? [] : [];

// Festival date
$festivalDate = strtotime('2026-04-25');
$today = date('Y-m-d');
$daysUntilFestival = floor(($festivalDate - time()) / 86400);

// Vypočítej pokročilé statistiky
$totalVisitors = 0;
$totalPageviews = 0;
$totalTicketClicks = 0;
$totalZunClicks = 0;
$todayVisitors = 0;
$todayPageviews = 0;
$todayClicks = 0;
$todayZunClicks = 0;
$avgDailyVisits = 0;
$avgDailyClicks = 0;
$peakDay = ['date' => '', 'visits' => 0];
$bestConversionDay = ['date' => '', 'rate' => 0];
$last7DaysVisits = 0;
$last7DaysClicks = 0;
$last30DaysVisits = 0;
$last30DaysClicks = 0;
$weekdayStats = [];

if (!empty($visitorLog)) {
    $lastEntry = end($visitorLog);
    $totalVisitors = $lastEntry['total_count'];

    $totalDailyVisits = 0;
    foreach ($visitorLog as $entry) {
        $dailyVisits = $entry['daily_visits'] ?? 0;
        $dailyPageviews = $entry['total_pageviews'] ?? 0;
        $totalDailyVisits += $dailyVisits;
        $totalPageviews += $dailyPageviews;

        // Peak day
        if ($dailyVisits > $peakDay['visits']) {
            $peakDay = ['date' => $entry['date'], 'visits' => $dailyVisits];
        }

        // Today
        if ($entry['date'] === $today) {
            $todayVisitors = $dailyVisits;
            $todayPageviews = $dailyPageviews;
        }

        // Last 7 days
        $daysAgo = (strtotime($today) - strtotime($entry['date'])) / 86400;
        if ($daysAgo <= 7) {
            $last7DaysVisits += $dailyVisits;
        }
        if ($daysAgo <= 30) {
            $last30DaysVisits += $dailyVisits;
        }

        // Weekday analysis
        $weekday = date('N', strtotime($entry['date'])); // 1=Mon, 7=Sun
        if (!isset($weekdayStats[$weekday])) {
            $weekdayStats[$weekday] = ['visits' => 0, 'clicks' => 0, 'count' => 0];
        }
        $weekdayStats[$weekday]['visits'] += $dailyVisits;
        $weekdayStats[$weekday]['count']++;
    }

    $avgDailyVisits = count($visitorLog) > 0 ? round($totalDailyVisits / count($visitorLog), 1) : 0;
}

if (!empty($ticketLog)) {
    $lastEntry = end($ticketLog);
    $totalTicketClicks = $lastEntry['total_clicks'];

    $totalDailyClicks = 0;
    foreach ($ticketLog as $entry) {
        $dailyClicks = $entry['daily_clicks'] ?? 0;
        $totalDailyClicks += $dailyClicks;

        if ($entry['date'] === $today) {
            $todayClicks = $dailyClicks;
        }

        // Last 7/30 days
        $daysAgo = (strtotime($today) - strtotime($entry['date'])) / 86400;
        if ($daysAgo <= 7) {
            $last7DaysClicks += $dailyClicks;
        }
        if ($daysAgo <= 30) {
            $last30DaysClicks += $dailyClicks;
        }

        // Best conversion day
        $dateVisits = 0;
        foreach ($visitorLog as $vEntry) {
            if ($vEntry['date'] === $entry['date']) {
                $dateVisits = $vEntry['daily_visits'] ?? 0;
                break;
            }
        }

        if ($dateVisits > 0) {
            $dayConversion = ($dailyClicks / $dateVisits) * 100;
            if ($dayConversion > $bestConversionDay['rate']) {
                $bestConversionDay = ['date' => $entry['date'], 'rate' => round($dayConversion, 2)];
            }
        }

        // Weekday clicks
        $weekday = date('N', strtotime($entry['date']));
        if (isset($weekdayStats[$weekday])) {
            $weekdayStats[$weekday]['clicks'] += $dailyClicks;
        }
    }

    $avgDailyClicks = count($ticketLog) > 0 ? round($totalDailyClicks / count($ticketLog), 1) : 0;
}

// ZUN clicks statistiky
if (!empty($zunClicksLog)) {
    $lastEntry = end($zunClicksLog);
    $totalZunClicks = $lastEntry['total_clicks'];

    foreach ($zunClicksLog as $entry) {
        $dailyClicks = $entry['daily_clicks'] ?? 0;

        if ($entry['date'] === $today) {
            $todayZunClicks = $dailyClicks;
        }
    }
}

$conversionRate = $totalVisitors > 0 ? round(($totalTicketClicks / $totalVisitors) * 100, 2) : 0;
$zunClickRate = $totalVisitors > 0 ? round(($totalZunClicks / $totalVisitors) * 100, 2) : 0;
$last7DaysConversion = $last7DaysVisits > 0 ? round(($last7DaysClicks / $last7DaysVisits) * 100, 2) : 0;

// Growth rate (last 7 days vs previous 7 days)
$growthRate = 0;
if (count($visitorLog) >= 14) {
    $recent7 = array_slice($visitorLog, -7);
    $previous7 = array_slice($visitorLog, -14, 7);

    $recent7Total = array_sum(array_column($recent7, 'daily_visits'));
    $previous7Total = array_sum(array_column($previous7, 'daily_visits'));

    if ($previous7Total > 0) {
        $growthRate = round((($recent7Total - $previous7Total) / $previous7Total) * 100, 1);
    }
}

// Prediction
$daysTracked = count($visitorLog);
$projectedTotalVisitors = 0;
$projectedTicketClicks = 0;

if ($daysTracked > 0 && $daysUntilFestival > 0) {
    $dailyAvgVisits = $totalVisitors / $daysTracked;
    $dailyAvgClicks = $totalTicketClicks / $daysTracked;

    $projectedTotalVisitors = round($totalVisitors + ($dailyAvgVisits * $daysUntilFestival));
    $projectedTicketClicks = round($totalTicketClicks + ($dailyAvgClicks * $daysUntilFestival));
}

// ===== POKROČILÉ METRIKY =====

// Audio přehrávač metriky - CELKOVĚ
$audioStats = [
    'totalSessions' => 0,
    'sessionsWithAudio' => 0,
    'autoStarted' => 0,
    'manualStarted' => 0,
    'totalPlayClicks' => 0,
    'totalStopClicks' => 0,
    'totalNextClicks' => 0,
    'totalMuteClicks' => 0,
    'totalVolumeChanges' => 0,
    'totalPlayTime' => 0,
    'totalTracksPlayed' => 0,
    'totalAdsPlayed' => 0,
    'avgPlayTimePerSession' => 0,
    'avgTracksPerSession' => 0,
    'usageRate' => 0
];

// Audio přehrávač metriky - DNES
$audioStatsToday = [
    'totalSessions' => 0,
    'sessionsWithAudio' => 0,
    'autoStarted' => 0,
    'manualStarted' => 0,
    'totalPlayClicks' => 0,
    'totalStopClicks' => 0,
    'totalNextClicks' => 0,
    'totalMuteClicks' => 0,
    'totalVolumeChanges' => 0,
    'totalPlayTime' => 0,
    'totalTracksPlayed' => 0,
    'totalAdsPlayed' => 0,
    'avgPlayTimePerSession' => 0,
    'avgTracksPerSession' => 0,
    'usageRate' => 0
];

$today = date('Y-m-d');

foreach ($engagementLog as $session) {
    $sessionDate = $session['date'] ?? '';
    $isToday = ($sessionDate === $today);

    // CELKOVÉ statistiky
    $audioStats['totalSessions']++;
    if ($isToday) {
        $audioStatsToday['totalSessions']++;
    }

    // Pokud uživatel použil audio
    if (isset($session['audioWasUsed']) && $session['audioWasUsed']) {
        // CELKOVÉ
        $audioStats['sessionsWithAudio']++;
        $audioStats['totalPlayClicks'] += $session['audioPlayClicks'] ?? 0;
        $audioStats['totalStopClicks'] += $session['audioStopClicks'] ?? 0;
        $audioStats['totalNextClicks'] += $session['audioNextClicks'] ?? 0;
        $audioStats['totalMuteClicks'] += $session['audioMuteClicks'] ?? 0;
        $audioStats['totalVolumeChanges'] += $session['audioVolumeChanges'] ?? 0;
        $audioStats['totalPlayTime'] += $session['audioTotalPlayTime'] ?? 0;
        $audioStats['totalTracksPlayed'] += $session['audioTracksPlayed'] ?? 0;
        $audioStats['totalAdsPlayed'] += $session['audioAdsPlayed'] ?? 0;

        if (isset($session['audioAutoStarted']) && $session['audioAutoStarted']) {
            $audioStats['autoStarted']++;
        } else {
            $audioStats['manualStarted']++;
        }

        // DNES
        if ($isToday) {
            $audioStatsToday['sessionsWithAudio']++;
            $audioStatsToday['totalPlayClicks'] += $session['audioPlayClicks'] ?? 0;
            $audioStatsToday['totalStopClicks'] += $session['audioStopClicks'] ?? 0;
            $audioStatsToday['totalNextClicks'] += $session['audioNextClicks'] ?? 0;
            $audioStatsToday['totalMuteClicks'] += $session['audioMuteClicks'] ?? 0;
            $audioStatsToday['totalVolumeChanges'] += $session['audioVolumeChanges'] ?? 0;
            $audioStatsToday['totalPlayTime'] += $session['audioTotalPlayTime'] ?? 0;
            $audioStatsToday['totalTracksPlayed'] += $session['audioTracksPlayed'] ?? 0;
            $audioStatsToday['totalAdsPlayed'] += $session['audioAdsPlayed'] ?? 0;

            if (isset($session['audioAutoStarted']) && $session['audioAutoStarted']) {
                $audioStatsToday['autoStarted']++;
            } else {
                $audioStatsToday['manualStarted']++;
            }
        }
    }
}

// Průměry CELKOVĚ
if ($audioStats['sessionsWithAudio'] > 0) {
    $audioStats['avgPlayTimePerSession'] = round($audioStats['totalPlayTime'] / $audioStats['sessionsWithAudio'], 1);
    $audioStats['avgTracksPerSession'] = round($audioStats['totalTracksPlayed'] / $audioStats['sessionsWithAudio'], 1);
}

if ($audioStats['totalSessions'] > 0) {
    $audioStats['usageRate'] = round(($audioStats['sessionsWithAudio'] / $audioStats['totalSessions']) * 100, 1);
}

// Formátování času CELKOVĚ
$audioStats['totalPlayTimeFormatted'] = gmdate("H:i:s", $audioStats['totalPlayTime']);
$audioStats['avgPlayTimeFormatted'] = gmdate("i:s", $audioStats['avgPlayTimePerSession']);

// Průměry DNES
if ($audioStatsToday['sessionsWithAudio'] > 0) {
    $audioStatsToday['avgPlayTimePerSession'] = round($audioStatsToday['totalPlayTime'] / $audioStatsToday['sessionsWithAudio'], 1);
    $audioStatsToday['avgTracksPerSession'] = round($audioStatsToday['totalTracksPlayed'] / $audioStatsToday['sessionsWithAudio'], 1);
}

if ($audioStatsToday['totalSessions'] > 0) {
    $audioStatsToday['usageRate'] = round(($audioStatsToday['sessionsWithAudio'] / $audioStatsToday['totalSessions']) * 100, 1);
}

// Formátování času DNES
$audioStatsToday['totalPlayTimeFormatted'] = gmdate("H:i:s", $audioStatsToday['totalPlayTime']);
$audioStatsToday['avgPlayTimeFormatted'] = gmdate("i:s", $audioStatsToday['avgPlayTimePerSession']);

// ===== MENU METRIKY =====

// Menu statistiky - CELKOVĚ
$menuStats = [
    'totalSessions' => 0,
    'sessionsWithMenu' => 0,
    'totalMenuOpened' => 0,
    'totalMenuClicks' => 0,
    'menuItems' => [],
    'avgClicksPerSession' => 0,
    'usageRate' => 0
];

// Menu statistiky - DNES
$menuStatsToday = [
    'totalSessions' => 0,
    'sessionsWithMenu' => 0,
    'totalMenuOpened' => 0,
    'totalMenuClicks' => 0,
    'menuItems' => [],
    'avgClicksPerSession' => 0,
    'usageRate' => 0
];

foreach ($engagementLog as $session) {
    $sessionDate = $session['date'] ?? '';
    $isToday = ($sessionDate === $today);

    // CELKOVÉ statistiky
    $menuStats['totalSessions']++;
    if ($isToday) {
        $menuStatsToday['totalSessions']++;
    }

    // Pokud uživatel použil menu
    if (isset($session['menuClicks']) && $session['menuClicks'] > 0) {
        // CELKOVÉ
        $menuStats['sessionsWithMenu']++;
        $menuStats['totalMenuOpened'] += $session['menuOpened'] ?? 0;
        $menuStats['totalMenuClicks'] += $session['menuClicks'] ?? 0;

        // Jednotlivé položky menu
        if (isset($session['menuItemsClicked']) && is_array($session['menuItemsClicked'])) {
            foreach ($session['menuItemsClicked'] as $item => $count) {
                if (!isset($menuStats['menuItems'][$item])) {
                    $menuStats['menuItems'][$item] = 0;
                }
                $menuStats['menuItems'][$item] += $count;
            }
        }

        // DNES
        if ($isToday) {
            $menuStatsToday['sessionsWithMenu']++;
            $menuStatsToday['totalMenuOpened'] += $session['menuOpened'] ?? 0;
            $menuStatsToday['totalMenuClicks'] += $session['menuClicks'] ?? 0;

            // Jednotlivé položky menu pro dnes
            if (isset($session['menuItemsClicked']) && is_array($session['menuItemsClicked'])) {
                foreach ($session['menuItemsClicked'] as $item => $count) {
                    if (!isset($menuStatsToday['menuItems'][$item])) {
                        $menuStatsToday['menuItems'][$item] = 0;
                    }
                    $menuStatsToday['menuItems'][$item] += $count;
                }
            }
        }
    }
}

// Průměry a usage rate CELKOVĚ
if ($menuStats['sessionsWithMenu'] > 0) {
    $menuStats['avgClicksPerSession'] = round($menuStats['totalMenuClicks'] / $menuStats['sessionsWithMenu'], 1);
}

if ($menuStats['totalSessions'] > 0) {
    $menuStats['usageRate'] = round(($menuStats['sessionsWithMenu'] / $menuStats['totalSessions']) * 100, 1);
}

// Seřadit položky menu podle kliknutí (sestupně)
arsort($menuStats['menuItems']);

// Průměry a usage rate DNES
if ($menuStatsToday['sessionsWithMenu'] > 0) {
    $menuStatsToday['avgClicksPerSession'] = round($menuStatsToday['totalMenuClicks'] / $menuStatsToday['sessionsWithMenu'], 1);
}

if ($menuStatsToday['totalSessions'] > 0) {
    $menuStatsToday['usageRate'] = round(($menuStatsToday['sessionsWithMenu'] / $menuStatsToday['totalSessions']) * 100, 1);
}

// Seřadit položky menu podle kliknutí (sestupně)
arsort($menuStatsToday['menuItems']);

// IP adresy podle počtu přehraných tracků
$ipAudioActivity = [];
foreach ($engagementLog as $session) {
    $ip = $session['ip'] ?? 'Unknown';
    $tracksPlayed = $session['audioTracksPlayed'] ?? 0;

    if ($tracksPlayed > 0) {
        if (!isset($ipAudioActivity[$ip])) {
            $ipAudioActivity[$ip] = [
                'tracksPlayed' => 0,
                'adsPlayed' => 0,
                'playTime' => 0,
                'sessions' => 0,
                'playClicks' => 0,
                'nextClicks' => 0,
                'lastActivity' => $session['timestamp'] ?? 'N/A'
            ];
        }

        $ipAudioActivity[$ip]['tracksPlayed'] += $tracksPlayed;
        $ipAudioActivity[$ip]['adsPlayed'] += $session['audioAdsPlayed'] ?? 0;
        $ipAudioActivity[$ip]['playTime'] += $session['audioTotalPlayTime'] ?? 0;
        $ipAudioActivity[$ip]['sessions']++;
        $ipAudioActivity[$ip]['playClicks'] += $session['audioPlayClicks'] ?? 0;
        $ipAudioActivity[$ip]['nextClicks'] += $session['audioNextClicks'] ?? 0;
    }
}

// Filtruj IP s více než 2 tracky
$activeIPs = array_filter($ipAudioActivity, function($data) {
    return $data['tracksPlayed'] > 2;
});

// Seřaď podle počtu přehraných tracků (sestupně)
uasort($activeIPs, function($a, $b) {
    return $b['tracksPlayed'] - $a['tracksPlayed'];
});

// IP Geolocation - načti cache a přidej geolokaci k aktivním IP
$geoCacheFile = 'ip_geo_cache.json';
$geoCache = [];

if (file_exists($geoCacheFile)) {
    $geoCache = json_decode(file_get_contents($geoCacheFile), true) ?? [];
}

// Funkce pro získání geolokace IP adresy
function getIpGeoLocation($ip, &$geoCache, $geoCacheFile) {
    // Pokud je IP v cache, vrať to
    if (isset($geoCache[$ip])) {
        return $geoCache[$ip];
    }

    // Pokud je IP lokální nebo nevalidní, vrať fallback
    if ($ip === 'Unknown' || filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
        return [
            'city' => 'Local/Private',
            'region' => 'N/A',
            'country' => 'N/A',
            'countryCode' => '',
            'isp' => 'N/A',
            'as' => 'N/A'
        ];
    }

    // Zavolej API pro geolokaci
    $apiUrl = "http://ip-api.com/json/{$ip}?fields=status,message,country,countryCode,region,regionName,city,isp,org,as";

    // Kontrola, zda je curl dostupný
    if (!function_exists('curl_init')) {
        error_log("GEO ERROR: curl is not available");
        return [
            'city' => 'cURL nedostupný',
            'region' => 'N/A',
            'country' => 'N/A',
            'countryCode' => '',
            'isp' => 'N/A',
            'as' => 'N/A'
        ];
    }

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $apiUrl);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 5);
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);

    error_log("GEO API call for $ip: HTTP $httpCode, Response length: " . strlen($response) . ", Error: $curlError");

    if ($response && $httpCode === 200) {
        $data = json_decode($response, true);

        if ($data && isset($data['status']) && $data['status'] === 'success') {
            $geoInfo = [
                'city' => $data['city'] ?? 'N/A',
                'region' => $data['regionName'] ?? 'N/A',
                'country' => $data['country'] ?? 'N/A',
                'countryCode' => $data['countryCode'] ?? '',
                'isp' => $data['isp'] ?? 'N/A',
                'as' => $data['as'] ?? 'N/A'
            ];

            // Ulož do cache
            $geoCache[$ip] = $geoInfo;
            file_put_contents($geoCacheFile, json_encode($geoCache, JSON_PRETTY_PRINT));

            return $geoInfo;
        }
    }

    // Fallback pokud API selže
    $fallback = [
        'city' => 'N/A',
        'region' => 'N/A',
        'country' => 'N/A',
        'countryCode' => '',
        'isp' => 'N/A',
        'as' => 'N/A'
    ];

    $geoCache[$ip] = $fallback;
    file_put_contents($geoCacheFile, json_encode($geoCache, JSON_PRETTY_PRINT));

    return $fallback;
}

// Funkce pro emoji vlajky
function getCountryFlag($countryCode) {
    $flags = [
        'CZ' => '🇨🇿',
        'SK' => '🇸🇰',
        'US' => '🇺🇸',
        'GB' => '🇬🇧',
        'DE' => '🇩🇪',
        'PL' => '🇵🇱',
        'AT' => '🇦🇹',
        'FR' => '🇫🇷',
        'IT' => '🇮🇹',
        'ES' => '🇪🇸',
        'NL' => '🇳🇱',
        'BE' => '🇧🇪',
        'CH' => '🇨🇭',
        'RU' => '🇷🇺',
        'UA' => '🇺🇦',
        'CA' => '🇨🇦',
        'AU' => '🇦🇺'
    ];

    return $flags[$countryCode] ?? '🌍';
}

// Přidej geolokaci k aktivním IP
$geoDebug = [];
foreach ($activeIPs as $ip => &$data) {
    $geoResult = getIpGeoLocation($ip, $geoCache, $geoCacheFile);
    $data['geo'] = $geoResult;
    $geoDebug[$ip] = [
        'has_geo' => !empty($geoResult),
        'city' => $geoResult['city'] ?? 'missing',
        'isp' => $geoResult['isp'] ?? 'missing'
    ];
}
unset($data); // Uvolni referenci

// Debug - zapiš do logu
if (!empty($geoDebug)) {
    error_log("GEO DEBUG: " . print_r($geoDebug, true));
}

// Referrer sources
$sources = [];
foreach ($visitorDetails as $visit) {
    $source = $visit['source'] ?? 'Unknown';
    $sources[$source] = ($sources[$source] ?? 0) + 1;
}
arsort($sources);
$topSource = !empty($sources) ? array_key_first($sources) : 'N/A';

// Device breakdown
$devices = [];
foreach ($visitorDetails as $visit) {
    $device = $visit['device'] ?? 'Unknown';
    $devices[$device] = ($devices[$device] ?? 0) + 1;
}

// Browser breakdown
$browsers = [];
foreach ($visitorDetails as $visit) {
    $browser = $visit['browser'] ?? 'Unknown';
    $browsers[$browser] = ($browsers[$browser] ?? 0) + 1;
}

// OS breakdown
$operatingSystems = [];
foreach ($visitorDetails as $visit) {
    $os = $visit['os'] ?? 'Unknown';
    $operatingSystems[$os] = ($operatingSystems[$os] ?? 0) + 1;
}

// Hodinová analýza
$hourlyVisits = array_fill(0, 24, 0);
foreach ($visitorDetails as $visit) {
    $hour = $visit['hour'] ?? 0;
    $hourlyVisits[$hour]++;
}
$peakHour = array_search(max($hourlyVisits), $hourlyVisits);

// Engagement metriky
$avgTimeOnPage = 0;
$avgScrollDepth = 0;
$bounceRate = 0;

if (!empty($engagementLog)) {
    $totalTime = 0;
    $totalScroll = 0;
    $bounces = 0;

    foreach ($engagementLog as $entry) {
        $totalTime += $entry['timeOnPage'] ?? 0;
        $totalScroll += $entry['maxScroll'] ?? 0;

        if (($entry['timeOnPage'] ?? 0) < 10 && !($entry['hasScrolled'] ?? false)) {
            $bounces++;
        }
    }

    $avgTimeOnPage = round($totalTime / count($engagementLog));
    $avgScrollDepth = round($totalScroll / count($engagementLog));
    $bounceRate = round(($bounces / count($engagementLog)) * 100, 1);
}

// Nejnavštěvovanější sekce
$sectionViews = [];
foreach ($engagementLog as $entry) {
    $sections = $entry['sections'] ?? [];
    foreach ($sections as $section) {
        $sectionViews[$section] = ($sectionViews[$section] ?? 0) + 1;
    }
}
arsort($sectionViews);

// Returning visitors
$returningCount = 0;
foreach ($visitorDetails as $visit) {
    if ($visit['is_returning'] ?? false) {
        $returningCount++;
    }
}
$returningRate = count($visitorDetails) > 0 ? round(($returningCount / count($visitorDetails)) * 100, 1) : 0;

// Detailní analýza kliků na lístky
$ticketClicksByHour = array_fill(0, 24, 0);
$ticketClicksByDevice = [];
$uniqueTicketIPs = [];

foreach ($ticketClicksDetails as $click) {
    $hour = $click['hour'] ?? 0;
    $ticketClicksByHour[$hour]++;

    $device = $click['device'] ?? 'Unknown';
    $ticketClicksByDevice[$device] = ($ticketClicksByDevice[$device] ?? 0) + 1;

    $ip = $click['ip'] ?? 'unknown';
    if (!in_array($ip, $uniqueTicketIPs)) {
        $uniqueTicketIPs[] = $ip;
    }
}

$duplicateClicks = count($ticketClicksDetails) - count($uniqueTicketIPs);
$duplicateClicksRate = count($ticketClicksDetails) > 0 ? round(($duplicateClicks / count($ticketClicksDetails)) * 100, 1) : 0;

$lastUpdate = date('d.m.Y H:i:s');
?>
<!DOCTYPE html>
<html lang="cs">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>GR◎◎VOLVER - Statistiky kampaně</title>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: linear-gradient(135deg, #1a0f2e 0%, #0a0a0f 100%);
            color: #F5F3EE;
            padding: 2rem;
            min-height: 100vh;
        }

        .container {
            max-width: 1400px;
            margin: 0 auto;
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 3rem;
            flex-wrap: wrap;
            gap: 1rem;
        }

        h1 {
            color: #C9A227;
            font-size: 2rem;
        }

        .header-actions {
            display: flex;
            gap: 1rem;
        }

        .btn {
            background: rgba(201, 162, 39, 0.2);
            color: #C9A227;
            border: 1px solid #C9A227;
            padding: 0.6rem 1.2rem;
            border-radius: 8px;
            cursor: pointer;
            font-size: 0.9rem;
            text-decoration: none;
            transition: all 0.3s;
        }

        .btn:hover {
            background: rgba(201, 162, 39, 0.3);
            transform: translateY(-2px);
        }

        .subtitle {
            color: rgba(245, 243, 238, 0.6);
            margin-bottom: 1rem;
            font-size: 0.9rem;
        }

        .last-update {
            color: rgba(245, 243, 238, 0.4);
            font-size: 0.8rem;
            margin-bottom: 2rem;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 1.2rem;
            margin-bottom: 3rem;
        }

        .stat-card {
            background: rgba(255, 255, 255, 0.05);
            padding: 1.5rem;
            border-radius: 10px;
            border: 1px solid rgba(201, 162, 39, 0.3);
            transition: all 0.3s;
        }

        .stat-card:hover {
            background: rgba(255, 255, 255, 0.08);
            border-color: #C9A227;
        }

        .stat-card.highlight {
            border: 2px solid #C9A227;
            background: rgba(201, 162, 39, 0.1);
        }

        .stat-label {
            color: rgba(245, 243, 238, 0.6);
            font-size: 0.8rem;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 0.5rem;
        }

        .stat-value {
            color: #C9A227;
            font-size: 2.2rem;
            font-weight: bold;
        }

        .stat-value.small {
            font-size: 1.8rem;
        }

        .stat-meta {
            color: rgba(245, 243, 238, 0.5);
            font-size: 0.75rem;
            margin-top: 0.5rem;
        }

        .growth-positive {
            color: #2EE6FF;
        }

        .growth-negative {
            color: #FF2E7A;
        }

        .section-title {
            color: #C9A227;
            font-size: 1.4rem;
            margin: 3rem 0 1.5rem 0;
            padding-bottom: 0.5rem;
            border-bottom: 2px solid rgba(201, 162, 39, 0.3);
        }

        .charts-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .chart-container {
            background: rgba(255, 255, 255, 0.05);
            padding: 1.5rem;
            border-radius: 15px;
            border: 1px solid rgba(201, 162, 39, 0.2);
        }

        .chart-container.full-width {
            grid-column: 1 / -1;
        }

        .chart-title {
            color: #C9A227;
            font-size: 1.1rem;
            margin-bottom: 1.2rem;
        }

        @media (max-width: 968px) {
            .charts-grid {
                grid-template-columns: 1fr;
            }
        }

        /* Announcement Box */
        .announcement-box {
            background: linear-gradient(135deg, rgba(201, 162, 39, 0.15) 0%, rgba(255, 46, 122, 0.1) 100%);
            padding: 1.5rem;
            border-radius: 15px;
            margin-bottom: 2rem;
            border: 2px solid #C9A227;
            box-shadow: 0 5px 20px rgba(201, 162, 39, 0.3);
            position: relative;
        }

        .announcement-box:hover .announcement-delete-btn {
            opacity: 1;
        }

        .announcement-delete-btn {
            position: absolute;
            top: 10px;
            right: 10px;
            background: rgba(255, 46, 122, 0.8);
            color: #fff;
            border: none;
            border-radius: 50%;
            width: 30px;
            height: 30px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            opacity: 0;
            transition: all 0.3s ease;
            font-size: 1.2rem;
            line-height: 1;
            text-decoration: none;
        }

        .announcement-delete-btn:hover {
            background: #FF2E7A;
            transform: scale(1.1);
        }

        .announcement-title {
            color: #C9A227;
            font-size: 1.1rem;
            font-weight: bold;
            margin-bottom: 0.8rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .announcement-content {
            color: rgba(245, 243, 238, 0.9);
            line-height: 1.6;
            font-size: 0.95rem;
        }

        .announcement-timestamp {
            color: rgba(245, 243, 238, 0.5);
            font-size: 0.8rem;
            margin-top: 0.8rem;
            font-style: italic;
        }

        /* Version History */
        .version-history {
            background: rgba(255, 255, 255, 0.03);
            padding: 2rem;
            border-radius: 15px;
            margin-top: 2rem;
            border: 1px solid rgba(201, 162, 39, 0.15);
        }

        .version-item {
            padding: 1.2rem;
            margin-bottom: 1rem;
            background: rgba(255, 255, 255, 0.05);
            border-radius: 10px;
            border-left: 3px solid rgba(201, 162, 39, 0.5);
        }

        .version-item:last-child {
            margin-bottom: 0;
        }

        .version-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 0.8rem;
            flex-wrap: wrap;
            gap: 0.5rem;
        }

        .version-number {
            color: #C9A227;
            font-weight: bold;
            font-size: 1rem;
        }

        .version-date {
            color: rgba(245, 243, 238, 0.5);
            font-size: 0.85rem;
        }

        .version-changes {
            color: rgba(245, 243, 238, 0.7);
            line-height: 1.6;
            font-size: 0.9rem;
        }

        .version-changes ul {
            margin: 0.5rem 0 0 1.2rem;
            padding: 0;
        }

        .version-changes li {
            margin-bottom: 0.3rem;
        }

        /* Comments Section */
        .comments-section {
            background: rgba(255, 255, 255, 0.05);
            padding: 2rem;
            border-radius: 15px;
            margin-bottom: 2rem;
            border: 1px solid rgba(201, 162, 39, 0.2);
        }

        .comment-form {
            display: flex;
            flex-direction: column;
            gap: 1rem;
            margin-bottom: 2rem;
            padding-bottom: 2rem;
            border-bottom: 1px solid rgba(201, 162, 39, 0.2);
        }

        .comment-input {
            background: rgba(255, 255, 255, 0.1);
            border: 1px solid rgba(201, 162, 39, 0.3);
            color: #F5F3EE;
            padding: 0.8rem;
            border-radius: 8px;
            font-size: 0.95rem;
            outline: none;
            transition: all 0.3s;
        }

        .comment-textarea {
            background: rgba(255, 255, 255, 0.1);
            border: 1px solid rgba(201, 162, 39, 0.3);
            color: #F5F3EE;
            padding: 0.8rem;
            border-radius: 8px;
            font-size: 0.95rem;
            outline: none;
            transition: all 0.3s;
            resize: vertical;
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
        }

        .comment-input:focus,
        .comment-textarea:focus {
            border-color: #C9A227;
            background: rgba(255, 255, 255, 0.15);
        }

        .comment-submit {
            background: #C9A227;
            color: #0a0a0f;
            border: none;
            padding: 0.8rem 1.5rem;
            border-radius: 8px;
            font-size: 0.95rem;
            font-weight: bold;
            cursor: pointer;
            transition: all 0.3s;
            align-self: flex-start;
        }

        .comment-submit:hover {
            background: #FFD700;
            transform: translateY(-2px);
            box-shadow: 0 5px 20px rgba(201, 162, 39, 0.5);
        }

        .comments-list {
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }

        .no-comments {
            text-align: center;
            color: rgba(245, 243, 238, 0.4);
            padding: 2rem;
            font-style: italic;
        }

        .comment-item {
            background: rgba(255, 255, 255, 0.03);
            padding: 1.2rem;
            border-radius: 10px;
            border-left: 3px solid #C9A227;
            position: relative;
            transition: all 0.3s;
        }

        .comment-item:hover {
            background: rgba(255, 255, 255, 0.06);
            border-left-color: #FFD700;
        }

        .comment-item.important {
            background: linear-gradient(135deg, rgba(201, 162, 39, 0.15) 0%, rgba(255, 46, 122, 0.1) 100%);
            border: 2px solid #C9A227;
            border-left: 4px solid #FFD700;
            box-shadow: 0 4px 15px rgba(201, 162, 39, 0.3);
        }

        .comment-item.important:hover {
            background: linear-gradient(135deg, rgba(201, 162, 39, 0.2) 0%, rgba(255, 46, 122, 0.15) 100%);
            box-shadow: 0 6px 20px rgba(201, 162, 39, 0.4);
        }

        .important-badge {
            display: inline-block;
            background: #C9A227;
            color: #0a0a0f;
            padding: 0.2rem 0.6rem;
            border-radius: 5px;
            font-size: 0.75rem;
            font-weight: bold;
            margin-left: 0.5rem;
            text-transform: uppercase;
        }

        .comment-checkbox-wrapper {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .comment-checkbox {
            width: 18px;
            height: 18px;
            cursor: pointer;
            accent-color: #C9A227;
        }

        .comment-checkbox-label {
            color: rgba(245, 243, 238, 0.7);
            font-size: 0.9rem;
            cursor: pointer;
            user-select: none;
        }

        .comment-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 0.8rem;
            flex-wrap: wrap;
            gap: 0.5rem;
        }

        .comment-author {
            color: #C9A227;
            font-weight: bold;
            font-size: 0.95rem;
        }

        .comment-meta {
            display: flex;
            gap: 1rem;
            font-size: 0.8rem;
            color: rgba(245, 243, 238, 0.4);
        }

        .comment-time {
            color: rgba(245, 243, 238, 0.5);
        }

        .comment-ip {
            color: rgba(245, 243, 238, 0.3);
            font-family: monospace;
            font-size: 0.75rem;
        }

        .comment-body {
            color: rgba(245, 243, 238, 0.8);
            line-height: 1.6;
            margin-bottom: 0.8rem;
        }

        .comment-delete {
            color: #FF2E7A;
            text-decoration: none;
            font-size: 0.85rem;
            transition: all 0.3s;
            opacity: 0.6;
        }

        .comment-delete:hover {
            opacity: 1;
            text-decoration: underline;
        }

        .comment-add-to-announcements {
            color: #C9A227;
            text-decoration: none;
            font-size: 0.85rem;
            transition: all 0.3s;
            opacity: 0.6;
            margin-left: 1rem;
        }

        .comment-add-to-announcements:hover {
            opacity: 1;
            text-decoration: underline;
        }

        .comment-actions {
            margin-top: 0.8rem;
            display: flex;
            gap: 0.5rem;
        }

        /* Data Table */
        .table-container {
            background: rgba(255, 255, 255, 0.05);
            padding: 1.5rem;
            border-radius: 15px;
            margin-bottom: 2rem;
            border: 1px solid rgba(201, 162, 39, 0.2);
            overflow-x: auto;
        }

        .data-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.9rem;
        }

        .data-table thead {
            background: rgba(201, 162, 39, 0.2);
        }

        .data-table th {
            padding: 0.8rem;
            text-align: left;
            color: #C9A227;
            font-weight: bold;
            border-bottom: 2px solid rgba(201, 162, 39, 0.4);
        }

        .data-table td {
            padding: 0.8rem;
            color: rgba(245, 243, 238, 0.8);
            border-bottom: 1px solid rgba(201, 162, 39, 0.1);
        }

        .data-table tbody tr:hover {
            background: rgba(255, 255, 255, 0.05);
        }

        .data-table code {
            font-family: monospace;
            background: rgba(201, 162, 39, 0.1);
            padding: 0.2rem 0.5rem;
            border-radius: 4px;
            color: #C9A227;
            font-size: 0.85rem;
        }

        .info-text {
            color: rgba(245, 243, 238, 0.5);
            font-size: 0.85rem;
            text-align: center;
            margin-top: 3rem;
            padding-top: 2rem;
            border-top: 1px solid rgba(201, 162, 39, 0.2);
        }

        /* Login Overlay */
        .content-blur {
            filter: blur(12px);
            pointer-events: none;
            user-select: none;
        }

        .login-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.3);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 10000;
            animation: fadeIn 0.3s ease;
            backdrop-filter: blur(4px);
        }

        .login-box {
            background: linear-gradient(135deg, #1a0f2e 0%, #0a0a0f 100%);
            padding: 3rem;
            border-radius: 20px;
            border: 2px solid #C9A227;
            box-shadow: 0 20px 60px rgba(201, 162, 39, 0.4);
            text-align: center;
            max-width: 400px;
            width: 90%;
            animation: slideUp 0.4s ease;
        }

        .login-title {
            color: #C9A227;
            font-size: 1.8rem;
            margin-bottom: 0.5rem;
        }

        .login-subtitle {
            color: rgba(245, 243, 238, 0.6);
            font-size: 0.9rem;
            margin-bottom: 2rem;
        }

        .login-form {
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }

        .login-input {
            background: rgba(255, 255, 255, 0.1);
            border: 1px solid rgba(201, 162, 39, 0.3);
            color: #F5F3EE;
            padding: 1rem;
            border-radius: 10px;
            font-size: 1rem;
            text-align: center;
            outline: none;
            transition: all 0.3s;
        }

        .login-input:focus {
            border-color: #C9A227;
            background: rgba(255, 255, 255, 0.15);
        }

        .login-button {
            background: #C9A227;
            color: #0a0a0f;
            border: none;
            padding: 1rem 2rem;
            border-radius: 10px;
            font-size: 1rem;
            font-weight: bold;
            cursor: pointer;
            transition: all 0.3s;
        }

        .login-button:hover {
            background: #FFD700;
            transform: translateY(-2px);
            box-shadow: 0 5px 20px rgba(201, 162, 39, 0.5);
        }

        .login-error {
            color: #FF2E7A;
            font-size: 0.9rem;
            margin-top: 1rem;
        }

        .login-back-link {
            display: inline-block;
            margin-top: 1.5rem;
            color: rgba(245, 243, 238, 0.5);
            text-decoration: none;
            font-size: 0.9rem;
            transition: all 0.3s;
            border-bottom: 1px solid transparent;
        }

        .login-back-link:hover {
            color: #C9A227;
            border-bottom-color: #C9A227;
        }

        .logout-btn {
            background: rgba(255, 46, 122, 0.2);
            color: #FF2E7A;
            border: 1px solid #FF2E7A;
        }

        .logout-btn:hover {
            background: rgba(255, 46, 122, 0.3);
        }

        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            10%, 30%, 50%, 70%, 90% { transform: translateX(-10px); }
            20%, 40%, 60%, 80% { transform: translateX(10px); }
        }

        @keyframes errorFlash {
            0%, 100% {
                border-color: #C9A227;
                box-shadow: 0 20px 60px rgba(201, 162, 39, 0.4);
            }
            50% {
                border-color: #FF2E7A;
                box-shadow: 0 20px 60px rgba(255, 46, 122, 0.6);
            }
        }

        .login-box.error {
            animation: shake 0.5s ease-in-out, errorFlash 0.5s ease-in-out;
        }

        @media (max-width: 768px) {
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }

            .stat-value {
                font-size: 1.8rem;
            }
        }
    </style>
</head>
<body>
    <div class="container<?php echo !$isAuthenticated ? ' content-blur' : ''; ?>">
        <div class="header">
            <div>
                <h1>🎛️ GR◎◎VOLVER - Statistiky kampaně</h1>
                <p class="subtitle">Interní dashboard pro sledování výkonnosti marketingové kampaně</p>
                <p class="last-update">Poslední aktualizace: <?php echo $lastUpdate; ?></p>
            </div>
            <div class="header-actions">
                <button class="btn" onclick="window.location.reload()">🔄 Obnovit</button>
                <a href="export-stats.php" class="btn">📥 Export CSV</a>
                <a href="?logout=1" class="btn logout-btn">🚪 Odhlásit</a>
            </div>
        </div>

        <h2 class="section-title">📊 Klíčové metriky</h2>
        <div class="stats-grid">
            <div class="stat-card highlight">
                <div class="stat-label">Celkem návštěv</div>
                <div class="stat-value"><?php echo number_format($totalVisitors, 0, ',', ' '); ?></div>
                <div class="stat-meta">Unikátní IP denně</div>
            </div>
            <div class="stat-card highlight">
                <div class="stat-label">Celkem pageviews</div>
                <div class="stat-value"><?php echo number_format($totalPageviews, 0, ',', ' '); ?></div>
                <div class="stat-meta">Včetně opakovaných</div>
            </div>
            <div class="stat-card highlight">
                <div class="stat-label">Celkem kliků na lístky</div>
                <div class="stat-value"><?php echo number_format($totalTicketClicks, 0, ',', ' '); ?></div>
            </div>
            <div class="stat-card highlight">
                <div class="stat-label">Konverzní poměr</div>
                <div class="stat-value"><?php echo $conversionRate; ?>%</div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Návštěvy dnes</div>
                <div class="stat-value"><?php echo $todayVisitors; ?></div>
                <div class="stat-meta">Unikátní IP</div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Pageviews dnes</div>
                <div class="stat-value"><?php echo $todayPageviews; ?></div>
                <div class="stat-meta">Včetně opakovaných</div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Kliky dnes</div>
                <div class="stat-value"><?php echo $todayClicks; ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Celkem kliků na ZUN</div>
                <div class="stat-value"><?php echo number_format($totalZunClicks, 0, ',', ' '); ?></div>
                <div class="stat-meta"><?php echo $zunClickRate; ?>% návštěv</div>
            </div>
            <div class="stat-card">
                <div class="stat-label">ZUN kliky dnes</div>
                <div class="stat-value"><?php echo $todayZunClicks; ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Dní do festivalu</div>
                <div class="stat-value small"><?php echo $daysUntilFestival; ?> dní</div>
                <div class="stat-meta">25. dubna 2026</div>
            </div>
        </div>

        <h2 class="section-title">📈 Trendy a průměry</h2>
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-label">Ø Denní návštěvy</div>
                <div class="stat-value small"><?php echo $avgDailyVisits; ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Ø Denní kliky</div>
                <div class="stat-value small"><?php echo $avgDailyClicks; ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Růst (týden)</div>
                <div class="stat-value small <?php echo $growthRate >= 0 ? 'growth-positive' : 'growth-negative'; ?>">
                    <?php echo $growthRate > 0 ? '+' : ''; ?><?php echo $growthRate; ?>%
                </div>
                <div class="stat-meta">vs. předchozí týden</div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Peak den</div>
                <div class="stat-value small"><?php echo $peakDay['visits']; ?></div>
                <div class="stat-meta"><?php echo date('d.m.Y', strtotime($peakDay['date'])); ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Nejlepší konverze</div>
                <div class="stat-value small"><?php echo $bestConversionDay['rate']; ?>%</div>
                <div class="stat-meta"><?php echo date('d.m.Y', strtotime($bestConversionDay['date'])); ?></div>
            </div>
        </div>

        <h2 class="section-title">⏱️ Časové období</h2>
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-label">Posledních 7 dní - Návštěvy</div>
                <div class="stat-value small"><?php echo $last7DaysVisits; ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Posledních 7 dní - Kliky</div>
                <div class="stat-value small"><?php echo $last7DaysClicks; ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Konverze 7 dní</div>
                <div class="stat-value small"><?php echo $last7DaysConversion; ?>%</div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Posledních 30 dní - Návštěvy</div>
                <div class="stat-value small"><?php echo $last30DaysVisits; ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Posledních 30 dní - Kliky</div>
                <div class="stat-value small"><?php echo $last30DaysClicks; ?></div>
            </div>
        </div>

        <h2 class="section-title">🔮 Predikce do festivalu</h2>
        <div class="stats-grid">
            <div class="stat-card highlight">
                <div class="stat-label">Projektované návštěvy</div>
                <div class="stat-value"><?php echo number_format($projectedTotalVisitors, 0, ',', ' '); ?></div>
                <div class="stat-meta">Lineární projekce</div>
            </div>
            <div class="stat-card highlight">
                <div class="stat-label">Projektované kliky</div>
                <div class="stat-value"><?php echo number_format($projectedTicketClicks, 0, ',', ' '); ?></div>
                <div class="stat-meta">Do 25.4.2026</div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Zbývající dny</div>
                <div class="stat-value small"><?php echo $daysUntilFestival; ?></div>
                <div class="stat-meta">Trackováno: <?php echo $daysTracked; ?> dní</div>
            </div>
        </div>

        <h2 class="section-title">🎯 Zdroje návštěvnosti</h2>
        <div class="stats-grid">
            <div class="stat-card highlight">
                <div class="stat-label">Top zdroj</div>
                <div class="stat-value small"><?php echo $topSource; ?></div>
                <div class="stat-meta"><?php echo $sources[$topSource] ?? 0; ?> návštěv</div>
            </div>
            <?php
            $sourceCount = 0;
            foreach ($sources as $source => $count) {
                if ($sourceCount >= 5) break;
                ?>
                <div class="stat-card">
                    <div class="stat-label"><?php echo $source; ?></div>
                    <div class="stat-value small"><?php echo $count; ?></div>
                    <div class="stat-meta"><?php echo round(($count / array_sum($sources)) * 100, 1); ?>%</div>
                </div>
                <?php
                $sourceCount++;
            }
            ?>
        </div>

        <h2 class="section-title">📱 Zařízení a prohlížeče</h2>
        <div class="stats-grid">
            <?php foreach ($devices as $device => $count): ?>
                <div class="stat-card">
                    <div class="stat-label"><?php echo $device; ?></div>
                    <div class="stat-value small"><?php echo $count; ?></div>
                    <div class="stat-meta"><?php echo round(($count / array_sum($devices)) * 100, 1); ?>%</div>
                </div>
            <?php endforeach; ?>
            <?php foreach ($browsers as $browser => $count): if ($count < 3) continue; ?>
                <div class="stat-card">
                    <div class="stat-label"><?php echo $browser; ?></div>
                    <div class="stat-value small"><?php echo $count; ?></div>
                    <div class="stat-meta"><?php echo round(($count / array_sum($browsers)) * 100, 1); ?>%</div>
                </div>
            <?php endforeach; ?>
        </div>

        <h2 class="section-title">⏰ Časová analýza</h2>
        <div class="stats-grid">
            <div class="stat-card highlight">
                <div class="stat-label">Peak hodina</div>
                <div class="stat-value small"><?php echo $peakHour; ?>:00</div>
                <div class="stat-meta"><?php echo $hourlyVisits[$peakHour]; ?> návštěv</div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Ø Čas na stránce</div>
                <div class="stat-value small"><?php echo $avgTimeOnPage; ?>s</div>
                <div class="stat-meta"><?php echo gmdate('i:s', $avgTimeOnPage); ?> min</div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Ø Scroll depth</div>
                <div class="stat-value small"><?php echo $avgScrollDepth; ?>%</div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Bounce rate</div>
                <div class="stat-value small"><?php echo $bounceRate; ?>%</div>
                <div class="stat-meta">< 10s bez scrollu</div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Returning visitors</div>
                <div class="stat-value small"><?php echo $returningRate; ?>%</div>
                <div class="stat-meta"><?php echo $returningCount; ?> z <?php echo count($visitorDetails); ?></div>
            </div>
        </div>

        <h2 class="section-title">🎫 Analýza kliků na lístky</h2>
        <div class="stats-grid">
            <div class="stat-card highlight">
                <div class="stat-label">Unikátní IP</div>
                <div class="stat-value"><?php echo count($uniqueTicketIPs); ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Duplicitní kliky</div>
                <div class="stat-value small"><?php echo $duplicateClicks; ?></div>
                <div class="stat-meta"><?php echo $duplicateClicksRate; ?>% z celkových</div>
            </div>
            <?php foreach ($ticketClicksByDevice as $device => $count): ?>
                <div class="stat-card">
                    <div class="stat-label"><?php echo $device; ?> kliky</div>
                    <div class="stat-value small"><?php echo $count; ?></div>
                    <div class="stat-meta"><?php echo round(($count / array_sum($ticketClicksByDevice)) * 100, 1); ?>%</div>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- NOVÁ SEKCE: Radio GROOVOLVER Metriky -->
        <h2 class="section-title">🎵 Radio GROOVOLVER - Metriky Přehrávače</h2>

        <h3 style="color: #C9A227; margin: 1.5rem 0 1rem 0; font-size: 1.3rem;">📅 Dnes (<?php echo date('d.m.Y'); ?>)</h3>
        <div class="stats-grid">
            <div class="stat-card highlight">
                <div class="stat-label">📊 Míra Využití</div>
                <div class="stat-value"><?php echo $audioStatsToday['usageRate']; ?>%</div>
                <div class="stat-meta"><?php echo number_format($audioStatsToday['sessionsWithAudio']); ?> / <?php echo number_format($audioStatsToday['totalSessions']); ?> návštěv</div>
            </div>

            <div class="stat-card">
                <div class="stat-label">⏱️ Čas Dnes</div>
                <div class="stat-value small"><?php echo $audioStatsToday['totalPlayTimeFormatted']; ?></div>
                <div class="stat-meta">Ø <?php echo $audioStatsToday['avgPlayTimeFormatted']; ?> / session</div>
            </div>

            <div class="stat-card">
                <div class="stat-label">🎵 Tracky</div>
                <div class="stat-value small"><?php echo number_format($audioStatsToday['totalTracksPlayed']); ?></div>
                <div class="stat-meta">Ø <?php echo $audioStatsToday['avgTracksPerSession']; ?> / session</div>
            </div>

            <div class="stat-card">
                <div class="stat-label">📢 Reklamy</div>
                <div class="stat-value small"><?php echo number_format($audioStatsToday['totalAdsPlayed']); ?></div>
            </div>

            <div class="stat-card">
                <div class="stat-label">▶️ PLAY</div>
                <div class="stat-value small"><?php echo number_format($audioStatsToday['totalPlayClicks']); ?></div>
            </div>

            <div class="stat-card">
                <div class="stat-label">⏹️ STOP</div>
                <div class="stat-value small"><?php echo number_format($audioStatsToday['totalStopClicks']); ?></div>
            </div>

            <div class="stat-card">
                <div class="stat-label">⏭️ NEXT</div>
                <div class="stat-value small"><?php echo number_format($audioStatsToday['totalNextClicks']); ?></div>
            </div>

            <div class="stat-card">
                <div class="stat-label">🔇 MUTE</div>
                <div class="stat-value small"><?php echo number_format($audioStatsToday['totalMuteClicks']); ?></div>
            </div>

            <div class="stat-card">
                <div class="stat-label">🔊 Volume</div>
                <div class="stat-value small"><?php echo number_format($audioStatsToday['totalVolumeChanges']); ?></div>
            </div>

            <div class="stat-card highlight">
                <div class="stat-label">🤖 Autoplay</div>
                <div class="stat-value small"><?php echo number_format($audioStatsToday['autoStarted']); ?></div>
                <div class="stat-meta">
                    <?php echo $audioStatsToday['sessionsWithAudio'] > 0 ? round(($audioStatsToday['autoStarted'] / $audioStatsToday['sessionsWithAudio']) * 100, 1) : 0; ?>%
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-label">👆 Manuál</div>
                <div class="stat-value small"><?php echo number_format($audioStatsToday['manualStarted']); ?></div>
                <div class="stat-meta">
                    <?php echo $audioStatsToday['sessionsWithAudio'] > 0 ? round(($audioStatsToday['manualStarted'] / $audioStatsToday['sessionsWithAudio']) * 100, 1) : 0; ?>%
                </div>
            </div>
        </div>

        <h3 style="color: #C9A227; margin: 2rem 0 1rem 0; font-size: 1.3rem;">📊 Celkově (od spuštění)</h3>
        <div class="stats-grid">
            <div class="stat-card highlight">
                <div class="stat-label">📊 Míra Využití</div>
                <div class="stat-value"><?php echo $audioStats['usageRate']; ?>%</div>
                <div class="stat-meta"><?php echo number_format($audioStats['sessionsWithAudio']); ?> / <?php echo number_format($audioStats['totalSessions']); ?> návštěv</div>
            </div>

            <div class="stat-card">
                <div class="stat-label">⏱️ Celkový Čas</div>
                <div class="stat-value small"><?php echo $audioStats['totalPlayTimeFormatted']; ?></div>
                <div class="stat-meta">Ø <?php echo $audioStats['avgPlayTimeFormatted']; ?> / session</div>
            </div>

            <div class="stat-card">
                <div class="stat-label">🎵 Tracky</div>
                <div class="stat-value small"><?php echo number_format($audioStats['totalTracksPlayed']); ?></div>
                <div class="stat-meta">Ø <?php echo $audioStats['avgTracksPerSession']; ?> / session</div>
            </div>

            <div class="stat-card">
                <div class="stat-label">📢 Reklamy</div>
                <div class="stat-value small"><?php echo number_format($audioStats['totalAdsPlayed']); ?></div>
                <div class="stat-meta">
                    <?php
                    $adRatio = $audioStats['totalTracksPlayed'] > 0 ? round(($audioStats['totalAdsPlayed'] / $audioStats['totalTracksPlayed']) * 100, 1) : 0;
                    echo $adRatio;
                    ?>% podíl
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-label">▶️ PLAY</div>
                <div class="stat-value small"><?php echo number_format($audioStats['totalPlayClicks']); ?></div>
            </div>

            <div class="stat-card">
                <div class="stat-label">⏹️ STOP</div>
                <div class="stat-value small"><?php echo number_format($audioStats['totalStopClicks']); ?></div>
            </div>

            <div class="stat-card">
                <div class="stat-label">⏭️ NEXT</div>
                <div class="stat-value small"><?php echo number_format($audioStats['totalNextClicks']); ?></div>
            </div>

            <div class="stat-card">
                <div class="stat-label">🔇 MUTE</div>
                <div class="stat-value small"><?php echo number_format($audioStats['totalMuteClicks']); ?></div>
            </div>

            <div class="stat-card">
                <div class="stat-label">🔊 Volume</div>
                <div class="stat-value small"><?php echo number_format($audioStats['totalVolumeChanges']); ?></div>
            </div>

            <div class="stat-card highlight">
                <div class="stat-label">🤖 Autoplay</div>
                <div class="stat-value small"><?php echo number_format($audioStats['autoStarted']); ?></div>
                <div class="stat-meta">
                    <?php echo $audioStats['sessionsWithAudio'] > 0 ? round(($audioStats['autoStarted'] / $audioStats['sessionsWithAudio']) * 100, 1) : 0; ?>%
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-label">👆 Manuál</div>
                <div class="stat-value small"><?php echo number_format($audioStats['manualStarted']); ?></div>
                <div class="stat-meta">
                    <?php echo $audioStats['sessionsWithAudio'] > 0 ? round(($audioStats['manualStarted'] / $audioStats['sessionsWithAudio']) * 100, 1) : 0; ?>%
                </div>
            </div>
        </div>

        <!-- NOVÁ SEKCE: MENU Metriky -->
        <h2 class="section-title" style="margin-top: 3rem;">📋 MENU - Statistiky Navigace</h2>

        <h3 style="color: #C9A227; margin: 1.5rem 0 1rem 0; font-size: 1.3rem;">📅 Dnes (<?php echo date('d.m.Y'); ?>)</h3>
        <div class="stats-grid">
            <div class="stat-card highlight">
                <div class="stat-label">📊 Míra Využití Menu</div>
                <div class="stat-value"><?php echo $menuStatsToday['usageRate']; ?>%</div>
                <div class="stat-meta"><?php echo number_format($menuStatsToday['sessionsWithMenu']); ?> / <?php echo number_format($menuStatsToday['totalSessions']); ?> návštěv</div>
            </div>

            <div class="stat-card">
                <div class="stat-label">☰ Menu Otevřeno</div>
                <div class="stat-value small"><?php echo number_format($menuStatsToday['totalMenuOpened']); ?></div>
                <div class="stat-meta">celkem</div>
            </div>

            <div class="stat-card">
                <div class="stat-label">👆 Kliknutí v Menu</div>
                <div class="stat-value small"><?php echo number_format($menuStatsToday['totalMenuClicks']); ?></div>
                <div class="stat-meta">Ø <?php echo $menuStatsToday['avgClicksPerSession']; ?> / session</div>
            </div>

            <?php if (!empty($menuStatsToday['menuItems'])): ?>
                <?php $topItems = array_slice($menuStatsToday['menuItems'], 0, 3, true); ?>
                <?php foreach ($topItems as $itemName => $count): ?>
                    <div class="stat-card">
                        <div class="stat-label">🎯 <?php echo htmlspecialchars($itemName); ?></div>
                        <div class="stat-value small"><?php echo number_format($count); ?></div>
                        <div class="stat-meta">kliknutí</div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <h3 style="color: #C9A227; margin: 2rem 0 1rem 0; font-size: 1.3rem;">📊 Celkově (od spuštění)</h3>
        <div class="stats-grid">
            <div class="stat-card highlight">
                <div class="stat-label">📊 Míra Využití Menu</div>
                <div class="stat-value"><?php echo $menuStats['usageRate']; ?>%</div>
                <div class="stat-meta"><?php echo number_format($menuStats['sessionsWithMenu']); ?> / <?php echo number_format($menuStats['totalSessions']); ?> návštěv</div>
            </div>

            <div class="stat-card">
                <div class="stat-label">☰ Menu Otevřeno</div>
                <div class="stat-value small"><?php echo number_format($menuStats['totalMenuOpened']); ?></div>
                <div class="stat-meta">celkem</div>
            </div>

            <div class="stat-card">
                <div class="stat-label">👆 Kliknutí v Menu</div>
                <div class="stat-value small"><?php echo number_format($menuStats['totalMenuClicks']); ?></div>
                <div class="stat-meta">Ø <?php echo $menuStats['avgClicksPerSession']; ?> / session</div>
            </div>
        </div>

        <!-- Všechny položky menu - detailní rozpad -->
        <?php if (!empty($menuStats['menuItems'])): ?>
        <h3 style="color: #C9A227; margin: 2rem 0 1rem 0; font-size: 1.2rem;">🎯 Oblíbenost Položek Menu (Celkově)</h3>
        <div class="stats-grid">
            <?php foreach ($menuStats['menuItems'] as $itemName => $count): ?>
                <div class="stat-card">
                    <div class="stat-label">📍 <?php echo htmlspecialchars($itemName); ?></div>
                    <div class="stat-value small"><?php echo number_format($count); ?></div>
                    <div class="stat-meta">
                        <?php
                        $percentage = $menuStats['totalMenuClicks'] > 0
                            ? round(($count / $menuStats['totalMenuClicks']) * 100, 1)
                            : 0;
                        echo $percentage;
                        ?>% z celku
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <!-- IP adresy s aktivitou přehrávače -->
        <?php if (!empty($activeIPs)): ?>
        <h2 class="section-title">🎧 IP Adresy s Aktivním Přehráváním - > 2 tracky (<?php echo count($activeIPs); ?>)</h2>
        <div class="table-container" style="max-height: 500px; overflow-y: auto;">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>IP Adresa</th>
                        <th>🌍 Lokace</th>
                        <th>📡 ISP / Provider</th>
                        <th>🎵 Tracky</th>
                        <th>📢 Reklamy</th>
                        <th>⏱️ Čas</th>
                        <th>📊 Sessions</th>
                        <th>▶️ PLAY</th>
                        <th>⏭️ NEXT</th>
                        <th>⏰ Poslední aktivita</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($activeIPs as $ip => $data): ?>
                        <?php $geo = $data['geo'] ?? []; ?>
                        <tr>
                            <td>
                                <strong><?php echo htmlspecialchars($ip); ?></strong>
                                <br>
                                <a href="https://ipinfo.io/<?php echo urlencode($ip); ?>" target="_blank"
                                   style="font-size: 0.75rem; color: #C9A227; text-decoration: none; display: inline-block; margin-top: 4px;">
                                    🔍 Traceroute & Info
                                </a>
                            </td>
                            <td style="font-size: 0.9rem;">
                                <?php
                                if (empty($geo) || !isset($geo['city'])) {
                                    echo '<span style="color: rgba(255,255,255,0.5);">⏳ Načítání...</span>';
                                } else {
                                    $flag = getCountryFlag($geo['countryCode'] ?? '');
                                    $city = $geo['city'] ?? 'N/A';
                                    $region = $geo['region'] ?? 'N/A';
                                    $country = $geo['country'] ?? 'N/A';
                                    echo "$flag $city, $region, $country";
                                }
                                ?>
                            </td>
                            <td style="font-size: 0.85rem; color: rgba(255,255,255,0.8);">
                                <?php
                                if (empty($geo) || !isset($geo['isp'])) {
                                    echo '<span style="color: rgba(255,255,255,0.5);">⏳ Načítání...</span>';
                                } else {
                                    $isp = $geo['isp'] ?? 'N/A';
                                    $as = $geo['as'] ?? 'N/A';
                                    echo htmlspecialchars($isp);
                                    if ($as !== 'N/A') {
                                        echo '<br><span style="font-size: 0.75rem; color: rgba(255,255,255,0.5);">' . htmlspecialchars($as) . '</span>';
                                    }
                                }
                                ?>
                            </td>
                            <td style="color: #2196F3; font-weight: 600;"><?php echo number_format($data['tracksPlayed']); ?></td>
                            <td style="color: #FF9800;"><?php echo number_format($data['adsPlayed']); ?></td>
                            <td style="color: #4CAF50;"><?php echo gmdate("H:i:s", $data['playTime']); ?></td>
                            <td><?php echo number_format($data['sessions']); ?></td>
                            <td><?php echo number_format($data['playClicks']); ?></td>
                            <td><?php echo number_format($data['nextClicks']); ?></td>
                            <td style="font-size: 0.85rem; color: rgba(255,255,255,0.7);">
                                <?php
                                $timestamp = $data['lastActivity'];
                                if ($timestamp !== 'N/A') {
                                    echo date('d.m.Y H:i', strtotime($timestamp));
                                } else {
                                    echo 'N/A';
                                }
                                ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div style="margin: 1rem 0; padding: 1rem; background: rgba(201, 162, 39, 0.1); border-left: 4px solid #C9A227; border-radius: 8px;">
            <p style="margin: 0; color: rgba(255,255,255,0.8); font-size: 0.9rem;">
                📊 <strong>Celkem aktivních IP adres:</strong> <?php echo count($activeIPs); ?>
                | <strong>Celkem tracků přehráno:</strong> <?php echo number_format(array_sum(array_column($activeIPs, 'tracksPlayed'))); ?>
                | <strong>Celkový čas:</strong> <?php echo gmdate("H:i:s", array_sum(array_column($activeIPs, 'playTime'))); ?>
            </p>
        </div>
        <?php endif; ?>

        <?php if (!empty($sectionViews)): ?>
        <h2 class="section-title">📄 Nejnavštěvovanější sekce</h2>
        <div class="stats-grid">
            <?php
            $sectionCount = 0;
            foreach ($sectionViews as $section => $views):
                if ($sectionCount >= 6) break;
                ?>
                <div class="stat-card">
                    <div class="stat-label"><?php echo ucfirst($section); ?></div>
                    <div class="stat-value small"><?php echo $views; ?></div>
                    <div class="stat-meta"><?php echo round(($views / count($engagementLog)) * 100, 1); ?>% návštěv</div>
                </div>
                <?php
                $sectionCount++;
            endforeach;
            ?>
        </div>
        <?php endif; ?>

        <h2 class="section-title">📉 Grafy</h2>

        <!-- Hlavní grafy -->
        <div class="charts-grid">
            <div class="chart-container full-width">
                <h3 class="chart-title">📊 Kombinovaný přehled (návštěvy vs. kliky)</h3>
                <canvas id="combinedChart"></canvas>
            </div>
        </div>

        <div class="charts-grid">
            <div class="chart-container">
                <h3 class="chart-title">📈 Denní návštěvnost</h3>
                <canvas id="visitorsChart"></canvas>
            </div>

            <div class="chart-container">
                <h3 class="chart-title">🎫 Denní kliknutí na lístky</h3>
                <canvas id="ticketsChart"></canvas>
            </div>
        </div>

        <div class="charts-grid">
            <div class="chart-container">
                <h3 class="chart-title">💹 Konverzní poměr po dnech</h3>
                <canvas id="conversionChart"></canvas>
            </div>

            <div class="chart-container">
                <h3 class="chart-title">📅 Analýza podle dne v týdnu</h3>
                <canvas id="weekdayChart"></canvas>
            </div>
        </div>

        <div class="charts-grid">
            <div class="chart-container">
                <h3 class="chart-title">⏰ Hodinová aktivita</h3>
                <canvas id="hourlyChart"></canvas>
            </div>

            <div class="chart-container">
                <h3 class="chart-title">🎫 Hodinová aktivita kliků na lístky</h3>
                <canvas id="ticketHourlyChart"></canvas>
            </div>
        </div>

        <div class="charts-grid">
            <div class="chart-container">
                <h3 class="chart-title">🎯 Návštěvy podle zdrojů</h3>
                <canvas id="sourcesChart"></canvas>
            </div>

            <div class="chart-container">
                <h3 class="chart-title">📱 Rozložení zařízení</h3>
                <canvas id="devicesChart"></canvas>
            </div>
        </div>

        <?php if (!empty($zunClicksLog)): ?>
        <div class="charts-grid">
            <div class="chart-container">
                <h3 class="chart-title">📻 Denní kliky na ZUN Radio</h3>
                <canvas id="zunClicksChart"></canvas>
            </div>
        </div>
        <?php endif; ?>

        <?php if (!empty($ticketClicksDetails)): ?>
        <h2 class="section-title">🎫 Všechny kliky na lístky (<?php echo count($ticketClicksDetails); ?>)</h2>
        <div class="table-container" style="max-height: 400px; overflow-y: auto;">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Čas</th>
                        <th>IP adresa</th>
                        <th>Zařízení</th>
                        <th>Prohlížeč</th>
                        <th>OS</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $allClicks = array_reverse($ticketClicksDetails);
                    foreach ($allClicks as $click):
                    ?>
                    <tr>
                        <td><?php echo $click['timestamp']; ?></td>
                        <td>
                            <code><?php echo $click['ip']; ?></code>
                            <br>
                            <a href="https://ipinfo.io/<?php echo urlencode($click['ip']); ?>" target="_blank"
                               style="font-size: 0.7rem; color: #C9A227; text-decoration: none;">
                                🔍 Traceroute
                            </a>
                        </td>
                        <td><?php echo $click['device']; ?></td>
                        <td><?php echo $click['browser']; ?></td>
                        <td><?php echo $click['os']; ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>

        <?php if (!empty($zunClicksDetails)): ?>
        <h2 class="section-title">📻 Všechny kliky na ZUN Radio (<?php echo count($zunClicksDetails); ?>)</h2>
        <div class="table-container" style="max-height: 400px; overflow-y: auto;">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Čas</th>
                        <th>IP adresa</th>
                        <th>Zařízení</th>
                        <th>Prohlížeč</th>
                        <th>OS</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $allZunClicks = array_reverse($zunClicksDetails);
                    foreach ($allZunClicks as $click):
                    ?>
                    <tr>
                        <td><?php echo $click['timestamp']; ?></td>
                        <td>
                            <code><?php echo $click['ip']; ?></code>
                            <br>
                            <a href="https://ipinfo.io/<?php echo urlencode($click['ip']); ?>" target="_blank"
                               style="font-size: 0.7rem; color: #C9A227; text-decoration: none;">
                                🔍 Traceroute
                            </a>
                        </td>
                        <td><?php echo $click['device']; ?></td>
                        <td><?php echo $click['browser']; ?></td>
                        <td><?php echo $click['os']; ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>

        <!-- Komentáře kampaně -->
        <h2 class="section-title">💬 Poznámky k kampani</h2>

        <!-- Aktuality webu -->
        <?php if (empty($announcements)): ?>
            <div class="announcement-box">
                <div class="announcement-title">📢 Aktualita webu - Major Update 3.0</div>
                <div class="announcement-content">
                    <strong>🎯 Nová navigace:</strong> Implementováno hamburger menu s průhledným blur efektem a integrovaným Radio GROOVOLVER přehrávačem. Menu tracking nyní měří engagement - sledujeme, které sekce návštěvníky nejvíce zajímají.
                    <br><br>
                    <strong>📊 Vyhodnocení metrik:</strong> Radio GROOVOLVER ukazuje vysokou míru využití - návštěvníci aktivně poslouchají tracky a interagují s ovládáním. Geolokace odhaluje posluchače z ČR, SK a dalších zemí. Tracking menu položek ukáže, zda návštěvníci preferují scroll navigaci nebo přímé přeskočení na sekce.
                    <br><br>
                    <strong>✅ Co funguje:</strong> Audio přehrávač má konzistentní engagement, IP tracking ukazuje returning visitors, conversion tracking na lístky je aktivní. Dashboard poskytuje real-time přehled o zájmu o festival.
                    <br><br>
                    <strong>🎪 40 dní do festivalu!</strong> Sledujeme denní metriky vs celkové, optimalizujeme UX na základě dat. Další update: detailní analýza menu engagement patterns.
                </div>
                <div class="announcement-timestamp">Poslední aktualizace: <?php echo date('d.m.Y H:i'); ?></div>
            </div>
        <?php else: ?>
            <?php foreach ($announcements as $announcement): ?>
                <div class="announcement-box">
                    <a href="?delete_announcement=<?php echo $announcement['id']; ?>" class="announcement-delete-btn" onclick="return confirm('Opravdu smazat tuto aktualitu?')" title="Smazat aktualitu">×</a>
                    <div class="announcement-title"><?php echo htmlspecialchars($announcement['title']); ?></div>
                    <div class="announcement-content">
                        <?php echo nl2br(htmlspecialchars($announcement['content'])); ?>
                    </div>
                    <div class="announcement-timestamp">
                        <?php
                        if (isset($announcement['source']) && $announcement['source'] === 'comment') {
                            echo '📝 Z poznámky • ';
                        }
                        echo $announcement['timestamp'];
                        ?>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>

        <div class="comments-section">
            <form method="POST" class="comment-form">
                <input type="text" name="name" placeholder="Vaše jméno..." required class="comment-input" maxlength="50">
                <textarea name="message" placeholder="Napište poznámku k kampani..." required class="comment-textarea" rows="3" maxlength="500"></textarea>
                <div class="comment-checkbox-wrapper">
                    <input type="checkbox" name="is_important" value="1" id="important-checkbox" class="comment-checkbox">
                    <label for="important-checkbox" class="comment-checkbox-label">⭐ Označit jako důležité</label>
                </div>
                <button type="submit" name="add_comment" class="comment-submit">💬 Přidat poznámku</button>
            </form>

            <div class="comments-list">
                <?php if (empty($comments)): ?>
                    <div class="no-comments">Zatím žádné poznámky. Buďte první!</div>
                <?php else: ?>
                    <?php
                    // Řadit komentáře obráceně - poslední nahoře
                    $reversedComments = array_reverse($comments);
                    foreach ($reversedComments as $comment):
                        $isImportant = isset($comment['is_important']) && $comment['is_important'] === true;
                    ?>
                        <div class="comment-item<?php echo $isImportant ? ' important' : ''; ?>">
                            <div class="comment-header">
                                <span class="comment-author">
                                    <?php echo $comment['name']; ?>
                                    <?php if ($isImportant): ?>
                                        <span class="important-badge">⭐ Důležité</span>
                                    <?php endif; ?>
                                </span>
                                <span class="comment-meta">
                                    <span class="comment-time"><?php echo $comment['timestamp']; ?></span>
                                    <span class="comment-ip" title="IP adresa"><?php echo $comment['ip']; ?></span>
                                </span>
                            </div>
                            <div class="comment-body">
                                <?php echo nl2br($comment['message']); ?>
                            </div>
                            <div class="comment-actions">
                                <a href="?delete_comment=<?php echo $comment['id']; ?>" class="comment-delete" onclick="return confirm('Opravdu smazat tuto poznámku?')">🗑️ Smazat</a>
                                <a href="?add_to_announcements=<?php echo $comment['id']; ?>" class="comment-add-to-announcements" onclick="return confirm('Přidat tuto poznámku do aktualit webu?')">📢 Přidat do Aktuality</a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <!-- Historie verzí -->
        <div class="version-history">
            <h3 class="section-title">📜 Historie verzí webu</h3>

            <div class="version-item">
                <div class="version-header">
                    <span class="version-number">Verze 3.0.0</span>
                    <span class="version-date">15. března 2026</span>
                </div>
                <div class="version-changes">
                    <strong>Hlavní web:</strong>
                    <ul>
                        <li>☰ HAMBURGER MENU: Nový kompaktní navigační systém s průhledným blur efektem</li>
                        <li>📱 Slide-in panel z pravé strany (240px desktop, 170px mobil)</li>
                        <li>✨ Průhledné pozadí (opacity 0.45) s blur(25px) efektem</li>
                        <li>🎵 MENU PLAYER: Radio GROOVOLVER přímo v menu (Play/Stop, Mute, Next)</li>
                        <li>🔄 Tlačítka synchronizována s hlavním přehrávačem</li>
                        <li>📋 Menu položky: Main, Evoluce, Cast, Line-up, Idea, Visuals, Tickets, Place, F&Q, Partners, Press, Contacts</li>
                        <li>🎯 Optimalizované velikosti - kompaktní a responzivní design</li>
                        <li>🖼️ Logo D Smack U přidáno do sekce Partneři</li>
                    </ul>
                    <strong>Dashboard:</strong>
                    <ul>
                        <li>📊 MENU TRACKING: Sledování použití navigace (otevření menu, kliknutí na položky)</li>
                        <li>🎯 Statistiky popularity jednotlivých menu položek</li>
                        <li>📈 Míra využití menu vs scroll navigace</li>
                        <li>✅ Denní a celkové statistiky menu interakcí</li>
                    </ul>
                </div>
            </div>

            <div class="version-item">
                <div class="version-header">
                    <span class="version-number">Verze 2.26.0</span>
                    <span class="version-date">15. března 2026</span>
                </div>
                <div class="version-changes">
                    <strong>Dashboard:</strong>
                    <ul>
                        <li>🌍 GEOLOKACE: Přidána lokace posluchačů (město, region, země, ISP)</li>
                        <li>🇨🇿 Emoji vlajek pro vybrané země</li>
                        <li>💾 Cache geolokací s API ip-api.com</li>
                    </ul>
                </div>
            </div>

            <div class="version-item">
                <div class="version-header">
                    <span class="version-number">Verze 2.25.0 - 2.25.1</span>
                    <span class="version-date">15. března 2026</span>
                </div>
                <div class="version-changes">
                    <strong>Dashboard - Analytics:</strong>
                    <ul>
                        <li>📅 Denní metriky přehrávače (rozdělení "Dnes" vs "Celkově")</li>
                        <li>🎧 Tabulka IP adres s aktivním přehráváním (> 2 tracky)</li>
                        <li>📊 Detailní statistiky pro každou IP (tracky, čas, sessions)</li>
                    </ul>
                </div>
            </div>

            <div class="version-item">
                <div class="version-header">
                    <span class="version-number">Verze 2.23.0 - 2.24.0</span>
                    <span class="version-date">14. března 2026</span>
                </div>
                <div class="version-changes">
                    <strong>Radio GROOVOLVER - Tracking:</strong>
                    <ul>
                        <li>📊 Pokročilé sledování přehrávače (PLAY, STOP, NEXT, MUTE, Volume)</li>
                        <li>⏱️ Měření času přehrávání, počet tracků a reklam</li>
                        <li>🤖 Detekce autoplay vs manuální spuštění</li>
                        <li>📊 Dashboard sekce s kompletními metrikami</li>
                    </ul>
                    <strong>Design:</strong>
                    <ul>
                        <li>📱 Mobilní optimalizace tlačítek a layout</li>
                        <li>🎯 Scroll indikátor - odstraněn text, jen animace</li>
                    </ul>
                </div>
            </div>

            <div class="version-item">
                <div class="version-header">
                    <span class="version-number">Verze 2.20.0 - 2.22.0</span>
                    <span class="version-date">14. března 2026</span>
                </div>
                <div class="version-changes">
                    <strong>Radio Player - UI & Metadata:</strong>
                    <ul>
                        <li>🎵 Metadata z názvů souborů (formát: "název_Autor.mp3")</li>
                        <li>🔄 Redesign ovládání (Next → Mute → Volume → PLAY/STOP)</li>
                        <li>📱 Mobilní optimalizace tlačítek a layoutu</li>
                        <li>✨ Průhlednost přehrávače</li>
                        <li>🍎 Safari fix pro PLAY/STOP tlačítko</li>
                    </ul>
                </div>
            </div>

            <div class="version-item">
                <div class="version-header">
                    <span class="version-number">Verze 2.17.0 - 2.19.3</span>
                    <span class="version-date">14. března 2026</span>
                </div>
                <div class="version-changes">
                    <strong>Radio - Controls & Display:</strong>
                    <ul>
                        <li>▶️⏹️ PLAY/STOP tlačítko - přepínání stavů</li>
                        <li>🎵 "Now Playing" zobrazení s fallback na název souboru</li>
                        <li>📢 Fix detekce reklam (GV- prefix)</li>
                        <li>⏭️ Next button respektuje cyklus reklam</li>
                        <li>📱 Mobilní pozice ovládání (zarovnání se scroll indikátorem)</li>
                    </ul>
                </div>
            </div>

            <div class="version-item">
                <div class="version-header">
                    <span class="version-number">Verze 2.14.0 - 2.16.0</span>
                    <span class="version-date">14. března 2026</span>
                </div>
                <div class="version-changes">
                    <strong>Radio - Autoplay & NOW PLAYING:</strong>
                    <ul>
                        <li>🚀 Extrémní autoplay strategie (5 pokusů + user interaction)</li>
                        <li>📱 Mobil: vypnutý autoplay, desktop: aktivní</li>
                        <li>🎵 NOW PLAYING displej s ID3 tagy</li>
                        <li>📊 Tracking metrik (PLAY, NEXT, autostart)</li>
                        <li>✅ Cross-browser kompatibilita (Safari, Chrome, Firefox)</li>
                    </ul>
                </div>
            </div>

            <div class="version-item">
                <div class="version-header">
                    <span class="version-number">Verze 2.13.0</span>
                    <span class="version-date">14. března 2026</span>
                </div>
                <div class="version-changes">
                    <strong>Hlavní web:</strong>
                    <ul>
                        <li>🎯 VĚTŠÍ PLAY BUTTON: Zvětšen z 45px na 60px (50px mobile)</li>
                        <li>📢 Přidán text "KLIKNI PRO SPUŠTĚNÍ" pod PLAY buttonem</li>
                        <li>✨ Vylepšená pulsující animace pro lepší viditelnost</li>
                        <li>🔊 AGRESIVNÍ AUTOPLAY: Zkouší nejdřív muted play (nejspolehlivější)</li>
                        <li>⚡ Automatický unmute po 100ms pokud je to možné</li>
                        <li>🖱️ Unmute na click, touch i keydown jako backup</li>
                        <li>🌐 Lepší kompatibilita s Chrome, Firefox i Safari</li>
                    </ul>
                </div>
            </div>

            <div class="version-item">
                <div class="version-header">
                    <span class="version-number">Verze 2.12.0</span>
                    <span class="version-date">14. března 2026</span>
                </div>
                <div class="version-changes">
                    <strong>Hlavní web:</strong>
                    <ul>
                        <li>🔄 ŽÁDNÉ OPAKOVÁNÍ: Tracky se neopakují, dokud se nepřehrají všechny</li>
                        <li>🎲 Systém availableTracks/availableAds sleduje nepřehrané tracky</li>
                        <li>♻️ Když se přehrají všechny tracky/reklamy → automatický reset playlistu</li>
                        <li>📊 Debug: "[X/Y tracks left]" ukazuje kolik zbývá nepřehraných</li>
                        <li>🎯 Každý uživatel slyší všechny tracky, než se začnou opakovat</li>
                        <li>✅ Funguje pro skladby i reklamy samostatně</li>
                    </ul>
                </div>
            </div>

            <div class="version-item">
                <div class="version-header">
                    <span class="version-number">Verze 2.11.2</span>
                    <span class="version-date">14. března 2026</span>
                </div>
                <div class="version-changes">
                    <strong>Hlavní web:</strong>
                    <ul>
                        <li>🔧 FIX: Správný cyklus reklam - 3 skladby → 1 reklama → 3 skladby → 1 reklama</li>
                        <li>🎲 První track: 50% šance reklama</li>
                        <li>📊 Counter 'tracksSinceLastAd' sleduje normální tracky od poslední reklamy</li>
                        <li>✅ Po 3 normálních trackách MUSÍ být reklama</li>
                        <li>🚫 Po reklamě NESMÍ být další reklama</li>
                        <li>📢 Debug: "[tracksSinceAd: X]" zobrazuje aktuální counter</li>
                    </ul>
                </div>
            </div>

            <div class="version-item">
                <div class="version-header">
                    <span class="version-number">Verze 2.11.1</span>
                    <span class="version-date">14. března 2026</span>
                </div>
                <div class="version-changes">
                    <strong>Hlavní web:</strong>
                    <ul>
                        <li>🎲 První track po načtení stránky: 50% šance na reklamu (1:1 pravděpodobnost)</li>
                        <li>📢 Dále každý 4. track: vždy reklama (pozice 4, 8, 12, 16...) [NEFUNGOVALO SPRÁVNĚ]</li>
                        <li>🎯 Zvýšená expozice reklam při prvním kontaktu s návštěvníkem</li>
                        <li>📊 Debug: "AD #1 (first track, 50% chance)" nebo "Track #1 (first track, 50% chance)"</li>
                    </ul>
                </div>
            </div>

            <div class="version-item">
                <div class="version-header">
                    <span class="version-number">Verze 2.11.0</span>
                    <span class="version-date">14. března 2026</span>
                </div>
                <div class="version-changes">
                    <strong>Hlavní web:</strong>
                    <ul>
                        <li>📢 Implementována rotace reklam: každý 4. track je reklama (GV-*)</li>
                        <li>🎵 Rozdělení tracků na reklamy (GV-*) a normální skladby</li>
                        <li>🔢 Track counter pro sledování pořadí: 1,2,3=skladba, 4=reklama, 5,6,7=skladba, 8=reklama...</li>
                        <li>📊 Debug logy: 🎵 Track #X (skladba) nebo 📢 AD #X (reklama)</li>
                        <li>✅ Reklamy i skladby se vybírají náhodně ze svých kategorií</li>
                    </ul>
                </div>
            </div>

            <div class="version-item">
                <div class="version-header">
                    <span class="version-number">Verze 2.10.2</span>
                    <span class="version-date">14. března 2026</span>
                </div>
                <div class="version-changes">
                    <strong>Hlavní web:</strong>
                    <ul>
                        <li>🔧 FIX: Správné nastavení muted stavu před přehráním dalšího tracku</li>
                        <li>🔊 Nastavení volume před každým novým trackem</li>
                        <li>🎯 Přidán fallback na muted playback při selhání</li>
                        <li>✅ Lepší error handling pro kontinuální přehrávání</li>
                    </ul>
                </div>
            </div>

            <div class="version-item">
                <div class="version-header">
                    <span class="version-number">Verze 2.10.1</span>
                    <span class="version-date">14. března 2026</span>
                </div>
                <div class="version-changes">
                    <strong>Hlavní web:</strong>
                    <ul>
                        <li>📻 RADIO MODE: Tracky nyní hrají nepřetržitě za sebou (stále náhodně)</li>
                        <li>🔧 FIX: Odstraněna podmínka, která zastavovala přehrávání při mute</li>
                        <li>⏱️ Pauza mezi tracky zkrácena z 5s na 1s (radio styl)</li>
                        <li>🎵 Přidáno 16 nových tracků do rotace (celkem 28 tracků)</li>
                        <li>✅ Nyní funguje jako non-stop rádio s náhodným pořadím</li>
                    </ul>
                </div>
            </div>

            <div class="version-item">
                <div class="version-header">
                    <span class="version-number">Verze 2.10.0</span>
                    <span class="version-date">14. března 2026</span>
                </div>
                <div class="version-changes">
                    <strong>Hlavní web:</strong>
                    <ul>
                        <li>⏭ Přidáno tlačítko "Další track" (next) s ikonou ⏭</li>
                        <li>📏 Zmenšeno PLAY tlačítko (60px → 45px desktop, 45px → 38px mobile)</li>
                        <li>🎵 Next tlačítko okamžitě přeskočí na další náhodný track</li>
                        <li>✨ Next button s hover efekty a zlatým stylem</li>
                    </ul>
                </div>
            </div>

            <div class="version-item">
                <div class="version-header">
                    <span class="version-number">Verze 2.9.8</span>
                    <span class="version-date">14. března 2026</span>
                </div>
                <div class="version-changes">
                    <strong>Hlavní web:</strong>
                    <ul>
                        <li>🔧 FIX: Odstraněn JavaScript, který skrýval scroll indicator po scrollování</li>
                        <li>✅ Scroll indicator i audio controls nyní trvale viditelné</li>
                        <li>📍 Oba elementy zůstávají plovoucí na stejném místě</li>
                    </ul>
                </div>
            </div>

            <div class="version-item">
                <div class="version-header">
                    <span class="version-number">Verze 2.9.7</span>
                    <span class="version-date">14. března 2026</span>
                </div>
                <div class="version-changes">
                    <strong>Hlavní web:</strong>
                    <ul>
                        <li>📍 Scroll indicator nyní také plovoucí (position: fixed)</li>
                        <li>✅ Audio controls i scroll indicator stále viditelné při scrollování</li>
                        <li>🔧 Oba elementy přesunuty mimo &lt;section&gt; přímo do &lt;body&gt;</li>
                    </ul>
                </div>
            </div>

            <div class="version-item">
                <div class="version-header">
                    <span class="version-number">Verze 2.9.6</span>
                    <span class="version-date">14. března 2026</span>
                </div>
                <div class="version-changes">
                    <strong>Hlavní web:</strong>
                    <ul>
                        <li>🔧 FIX: Audio controls přesunuty mimo &lt;section&gt; do &lt;body&gt;</li>
                        <li>📍 Nyní position: fixed funguje správně na všech obrazovkách</li>
                        <li>✅ Controls viditelné i při scrollování dolů</li>
                    </ul>
                </div>
            </div>

            <div class="version-item">
                <div class="version-header">
                    <span class="version-number">Verze 2.9.5</span>
                    <span class="version-date">14. března 2026</span>
                </div>
                <div class="version-changes">
                    <strong>Hlavní web:</strong>
                    <ul>
                        <li>📍 Audio controls změněny na position: fixed (nefungovalo)</li>
                        <li>⚠️ Bug: controls se nezobrazovaly na dalších obrazovkách</li>
                    </ul>
                </div>
            </div>

            <div class="version-item">
                <div class="version-header">
                    <span class="version-number">Verze 2.9.4</span>
                    <span class="version-date">13. března 2026</span>
                </div>
                <div class="version-changes">
                    <strong>Hlavní web:</strong>
                    <ul>
                        <li>📱 Mobile fix: Výrazně zmenšené audio controls na mobilu</li>
                        <li>Scale 0.85x pro celý control panel</li>
                        <li>Menší mute button (32px místo 35px)</li>
                        <li>Kratší volume slider (50px místo 60px)</li>
                        <li>Menší thumb (10px místo 12px)</li>
                        <li>Menší fonty a spacing</li>
                        <li>Posun o kousek výš (bottom: 80px)</li>
                    </ul>
                </div>
            </div>

            <div class="version-item">
                <div class="version-header">
                    <span class="version-number">Verze 2.9.3</span>
                    <span class="version-date">13. března 2026</span>
                </div>
                <div class="version-changes">
                    <strong>Hlavní web:</strong>
                    <ul>
                        <li>▶️ PLAY button: Zobrazí se pokud prohlížeč zablokuje autoplay</li>
                        <li>Zlatý pulsující button nad audio controls</li>
                        <li>3-úrovňová autoplay strategie</li>
                        <li>Pulse animace na PLAY buttonu pro upoutání pozornosti</li>
                    </ul>
                </div>
            </div>

            <div class="version-item">
                <div class="version-header">
                    <span class="version-number">Verze 2.9.2</span>
                    <span class="version-date">13. března 2026</span>
                </div>
                <div class="version-changes">
                    <strong>Hlavní web:</strong>
                    <ul>
                        <li>🔊 AGRESIVNÍ AUTOPLAY: Pokus o automatické přehrávání</li>
                        <li>Fallback na muted autoplay pokud prohlížeč blokuje</li>
                        <li>DOMContentLoaded místo window.load - rychlejší start</li>
                    </ul>
                </div>
            </div>

            <div class="version-item">
                <div class="version-header">
                    <span class="version-number">Verze 2.9.1</span>
                    <span class="version-date">13. března 2026</span>
                </div>
                <div class="version-changes">
                    <strong>Hlavní web:</strong>
                    <ul>
                        <li>🎚️ Minimalistický audio controls - pouze zlatá barva</li>
                        <li>Přesun vlevo dole na úrovni scroll indikátoru</li>
                        <li>Vertikální volume slider bez čísla (úsporný design)</li>
                        <li>Blikající animace jako scroll indikátor</li>
                        <li>Mute button s transparentním borderrem</li>
                        <li>Odebrán "Now Playing" a volume procenta</li>
                        <li>Čistý, jednoduchý, elegantní design</li>
                    </ul>
                </div>
            </div>

            <div class="version-item">
                <div class="version-header">
                    <span class="version-number">Verze 2.9.0</span>
                    <span class="version-date">13. března 2026</span>
                </div>
                <div class="version-changes">
                    <strong>Hlavní web:</strong>
                    <ul>
                        <li>🎛️ DJ BOOTH: Kompletně redesignované audio controls v hero sekci</li>
                        <li>Automatické přehrávání další náhodné skladby po skončení (5s pauza)</li>
                        <li>Nekonečný playlist s 11 tracky</li>
                    </ul>
                </div>
            </div>

            <div class="version-item">
                <div class="version-header">
                    <span class="version-number">Verze 2.8.1</span>
                    <span class="version-date">13. března 2026</span>
                </div>
                <div class="version-changes">
                    <strong>Hlavní web:</strong>
                    <ul>
                        <li>🔊 Volume slider: Plynulá regulace hlasitosti (0-100%)</li>
                        <li>Dynamické načítání audio souborů přes PHP endpoint</li>
                        <li>Nyní 11 audio tracků v rotaci (automaticky detekuje všechny MP3 v /audio)</li>
                        <li>LocalStorage pro uložení hlasitosti</li>
                        <li>Vylepšený audio controls panel (mute + volume)</li>
                        <li>Auto-unmute při změně hlasitosti</li>
                    </ul>
                    <strong>Nové soubory:</strong>
                    <ul>
                        <li>get-audio-list.php - dynamický seznam audio souborů</li>
                    </ul>
                </div>
            </div>

            <div class="version-item">
                <div class="version-header">
                    <span class="version-number">Verze 2.8.0</span>
                    <span class="version-date">13. března 2026</span>
                </div>
                <div class="version-changes">
                    <strong>Hlavní web:</strong>
                    <ul>
                        <li>🎵 Audio reklamy: Náhodný výběr audio souborů při načtení stránky</li>
                        <li>Automatické přehrávání s fallbackem pro browser autoplay blocker</li>
                        <li>Mute button vlevo dole (sticky) - 🔊/🔇</li>
                        <li>LocalStorage pro uložení mute preference</li>
                        <li>Audio player s 50% výchozí hlasitostí</li>
                        <li>Responsive design pro mobile</li>
                    </ul>
                    <strong>Nové soubory:</strong>
                    <ul>
                        <li>audio-player.js - logika přehrávání a mute funkcionalita</li>
                        <li>audio/*.mp3 - audio reklamy</li>
                    </ul>
                </div>
            </div>

            <div class="version-item">
                <div class="version-header">
                    <span class="version-number">Verze 2.7.3</span>
                    <span class="version-date">13. března 2026</span>
                </div>
                <div class="version-changes">
                    <strong>Hlavní web:</strong>
                    <ul>
                        <li>ZUN Radio CTA: Přidán klikatelný text "👆 Nalaď kliknutím" pod logo</li>
                        <li>Pulsing animace pro dotykový efekt</li>
                        <li>Pill button styling se zlatým borderem</li>
                        <li>Font: Space Grotesk bold pro lepší čitelnost</li>
                    </ul>
                </div>
            </div>

            <div class="version-item">
                <div class="version-header">
                    <span class="version-number">Verze 2.7.2</span>
                    <span class="version-date">13. března 2026</span>
                </div>
                <div class="version-changes">
                    <strong>Dashboard:</strong>
                    <ul>
                        <li>Optimalizace grafů - zobrazení 2 vedle sebe pro lepší přehlednost</li>
                        <li>Přidána ZUN Radio click tracking</li>
                        <li>Přepracováno třídění poznámek - nejnovější nahoře</li>
                        <li>Přidána sekce "Aktualita webu" a "Historie verzí"</li>
                        <li>Možnost označit poznámku jako důležitou (⭐)</li>
                        <li>Historie verzí nyní loguje změny i na hlavním webu</li>
                    </ul>
                    <strong>Hlavní web:</strong>
                    <ul>
                        <li>Tracking kliků na ZUN Radio odkazy</li>
                        <li>Client-side engagement tracking (tracking.js)</li>
                    </ul>
                </div>
            </div>

            <div class="version-item">
                <div class="version-header">
                    <span class="version-number">Verze 2.7.1</span>
                    <span class="version-date">8. března 2026</span>
                </div>
                <div class="version-changes">
                    <strong>Dashboard:</strong>
                    <ul>
                        <li>Implementace pokročilých analytics (must-have + nice-to-have + advanced)</li>
                        <li>Tracking: referrer sources, device/browser/OS breakdown</li>
                        <li>Engagement metriky: scroll depth, time on page, bounce rate</li>
                        <li>Hodinová analýza aktivity návštěvníků</li>
                        <li>Systém komentářů k kampani s IP a timestamp</li>
                        <li>Analýza returning visitors</li>
                    </ul>
                    <strong>Hlavní web:</strong>
                    <ul>
                        <li>Tracking.js - client-side engagement monitoring</li>
                        <li>IntersectionObserver pro tracking viděných sekcí</li>
                        <li>Beacon API pro odesílání metrik</li>
                    </ul>
                </div>
            </div>

            <div class="version-item">
                <div class="version-header">
                    <span class="version-number">Verze 2.7.0</span>
                    <span class="version-date">5. března 2026</span>
                </div>
                <div class="version-changes">
                    <strong>Dashboard:</strong>
                    <ul>
                        <li>Ochrana statistik heslem (gr00v3) s blur efektem</li>
                        <li>Shake animace při špatném heslu</li>
                    </ul>
                    <strong>Hlavní web:</strong>
                    <ul>
                        <li>Animované pozadí v sekci Program (danceclip.webp)</li>
                        <li>Main poster overlay v galerii Vizuály</li>
                        <li>Změna textu tlačítka: "Tam chci být!" místo "Koupit vstupenku"</li>
                        <li>Skrytý přístup ke statistikám přes copyright link v patičce</li>
                        <li>Optimalizace scroll indicator pozice</li>
                        <li>Mobile optimalizace - zmenšení výšky tlačítek</li>
                        <li>Odebrání viditelných counterů z patičky (UN: a Sh:)</li>
                    </ul>
                </div>
            </div>

            <div class="version-item">
                <div class="version-header">
                    <span class="version-number">Verze 2.6.0</span>
                    <span class="version-date">28. února 2026</span>
                </div>
                <div class="version-changes">
                    <strong>Dashboard:</strong>
                    <ul>
                        <li>Základní visitor counter a ticket clicks tracking</li>
                        <li>První verze statistického dashboardu</li>
                        <li>Denní logování návštěv s Chart.js grafy</li>
                    </ul>
                    <strong>Hlavní web:</strong>
                    <ul>
                        <li>Counter.php - počítání unikátních návštěv (1x IP za den)</li>
                        <li>Ticket-clicks.php - tracking kliků na lístky</li>
                        <li>Zobrazení počítadel v patičce</li>
                    </ul>
                </div>
            </div>
        </div>

        <p class="info-text">
            🔒 Tato stránka není veřejně linkovaná • Data se ukládají automaticky • Uchovává se 90 dní historie<br>
            💡 Tip: Uložte si odkaz do záložek pro rychlý přístup
        </p>
    </div>

    <script>
        // Připrav data pro grafy
        const visitorData = <?php echo json_encode($visitorLog); ?>;
        const ticketData = <?php echo json_encode($ticketLog); ?>;

        // Extrahuj labels a values
        const dates = visitorData.map(entry => entry.date);
        const dailyVisits = visitorData.map(entry => entry.daily_visits || 0);
        const totalCounts = visitorData.map(entry => entry.total_count);

        const ticketDates = ticketData.map(entry => entry.date);
        const dailyClicks = ticketData.map(entry => entry.daily_clicks || 0);
        const totalClicks = ticketData.map(entry => entry.total_clicks);

        // Vypočítej denní konverzi
        const dailyConversion = dates.map((date, index) => {
            const visits = dailyVisits[index];
            const clicks = ticketData.find(t => t.date === date)?.daily_clicks || 0;
            return visits > 0 ? ((clicks / visits) * 100).toFixed(2) : 0;
        });

        // Weekday data
        const weekdayStats = <?php echo json_encode($weekdayStats); ?>;
        const weekdayLabels = ['Po', 'Út', 'St', 'Čt', 'Pá', 'So', 'Ne'];
        const weekdayVisits = [1,2,3,4,5,6,7].map(day => {
            const count = weekdayStats[day]?.count || 1;
            return weekdayStats[day] ? (weekdayStats[day].visits / count).toFixed(1) : 0;
        });
        const weekdayClicks = [1,2,3,4,5,6,7].map(day => {
            const count = weekdayStats[day]?.count || 1;
            return weekdayStats[day] ? (weekdayStats[day].clicks / count).toFixed(1) : 0;
        });

        // Společná konfigurace
        const chartColors = {
            gold: 'rgba(201, 162, 39, 1)',
            goldTransparent: 'rgba(201, 162, 39, 0.2)',
            pink: 'rgba(255, 46, 122, 1)',
            pinkTransparent: 'rgba(255, 46, 122, 0.2)',
            cyan: 'rgba(46, 230, 255, 1)',
            cyanTransparent: 'rgba(46, 230, 255, 0.2)'
        };

        const defaultOptions = {
            responsive: true,
            maintainAspectRatio: true,
            plugins: {
                legend: {
                    labels: {
                        color: '#F5F3EE'
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        color: 'rgba(245, 243, 238, 0.6)'
                    },
                    grid: {
                        color: 'rgba(201, 162, 39, 0.1)'
                    }
                },
                x: {
                    ticks: {
                        color: 'rgba(245, 243, 238, 0.6)'
                    },
                    grid: {
                        color: 'rgba(201, 162, 39, 0.1)'
                    }
                }
            }
        };

        // Graf 1: Návštěvnost
        new Chart(document.getElementById('visitorsChart'), {
            type: 'line',
            data: {
                labels: dates,
                datasets: [{
                    label: 'Denní návštěvy',
                    data: dailyVisits,
                    borderColor: chartColors.gold,
                    backgroundColor: chartColors.goldTransparent,
                    fill: true,
                    tension: 0.4
                }]
            },
            options: defaultOptions
        });

        // Graf 2: Kliknutí na lístky
        new Chart(document.getElementById('ticketsChart'), {
            type: 'bar',
            data: {
                labels: ticketDates,
                datasets: [{
                    label: 'Denní kliknutí',
                    data: dailyClicks,
                    backgroundColor: chartColors.pinkTransparent,
                    borderColor: chartColors.pink,
                    borderWidth: 2
                }]
            },
            options: defaultOptions
        });

        // Graf 3: Kombinovaný
        new Chart(document.getElementById('combinedChart'), {
            type: 'line',
            data: {
                labels: dates,
                datasets: [
                    {
                        label: 'Celkem návštěv',
                        data: totalCounts,
                        borderColor: chartColors.gold,
                        backgroundColor: chartColors.goldTransparent,
                        fill: false,
                        tension: 0.4,
                        yAxisID: 'y'
                    },
                    {
                        label: 'Celkem kliknutí na lístky',
                        data: totalClicks,
                        borderColor: chartColors.cyan,
                        backgroundColor: chartColors.cyanTransparent,
                        fill: false,
                        tension: 0.4,
                        yAxisID: 'y'
                    }
                ]
            },
            options: {
                ...defaultOptions,
                scales: {
                    y: {
                        type: 'linear',
                        position: 'left',
                        beginAtZero: true,
                        ticks: {
                            color: 'rgba(245, 243, 238, 0.6)'
                        },
                        grid: {
                            color: 'rgba(201, 162, 39, 0.1)'
                        }
                    },
                    x: {
                        ticks: {
                            color: 'rgba(245, 243, 238, 0.6)'
                        },
                        grid: {
                            color: 'rgba(201, 162, 39, 0.1)'
                        }
                    }
                }
            }
        });

        // Graf 4: Konverze
        new Chart(document.getElementById('conversionChart'), {
            type: 'line',
            data: {
                labels: dates,
                datasets: [{
                    label: 'Konverzní poměr (%)',
                    data: dailyConversion,
                    borderColor: chartColors.pink,
                    backgroundColor: chartColors.pinkTransparent,
                    fill: true,
                    tension: 0.4
                }]
            },
            options: {
                ...defaultOptions,
                scales: {
                    y: {
                        beginAtZero: true,
                        max: 100,
                        ticks: {
                            color: 'rgba(245, 243, 238, 0.6)',
                            callback: function(value) {
                                return value + '%';
                            }
                        },
                        grid: {
                            color: 'rgba(201, 162, 39, 0.1)'
                        }
                    },
                    x: {
                        ticks: {
                            color: 'rgba(245, 243, 238, 0.6)'
                        },
                        grid: {
                            color: 'rgba(201, 162, 39, 0.1)'
                        }
                    }
                }
            }
        });

        // Graf 5: Weekday analysis
        new Chart(document.getElementById('weekdayChart'), {
            type: 'bar',
            data: {
                labels: weekdayLabels,
                datasets: [
                    {
                        label: 'Ø Návštěvy',
                        data: weekdayVisits,
                        backgroundColor: chartColors.goldTransparent,
                        borderColor: chartColors.gold,
                        borderWidth: 2
                    },
                    {
                        label: 'Ø Kliky',
                        data: weekdayClicks,
                        backgroundColor: chartColors.cyanTransparent,
                        borderColor: chartColors.cyan,
                        borderWidth: 2
                    }
                ]
            },
            options: defaultOptions
        });

        // Graf 6: Sources (pie chart)
        const sourcesData = <?php echo json_encode(array_values($sources)); ?>;
        const sourcesLabels = <?php echo json_encode(array_keys($sources)); ?>;

        new Chart(document.getElementById('sourcesChart'), {
            type: 'doughnut',
            data: {
                labels: sourcesLabels,
                datasets: [{
                    data: sourcesData,
                    backgroundColor: [
                        'rgba(201, 162, 39, 0.8)',
                        'rgba(255, 46, 122, 0.8)',
                        'rgba(46, 230, 255, 0.8)',
                        'rgba(255, 206, 86, 0.8)',
                        'rgba(75, 192, 192, 0.8)',
                        'rgba(153, 102, 255, 0.8)'
                    ],
                    borderColor: '#0a0a0f',
                    borderWidth: 2
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                plugins: {
                    legend: {
                        position: 'right',
                        labels: {
                            color: '#F5F3EE',
                            padding: 15
                        }
                    }
                }
            }
        });

        // Graf 7: Hodinová aktivita
        const hourlyData = <?php echo json_encode($hourlyVisits); ?>;

        new Chart(document.getElementById('hourlyChart'), {
            type: 'bar',
            data: {
                labels: Array.from({length: 24}, (_, i) => i + ':00'),
                datasets: [{
                    label: 'Návštěvy',
                    data: hourlyData,
                    backgroundColor: chartColors.goldTransparent,
                    borderColor: chartColors.gold,
                    borderWidth: 2
                }]
            },
            options: defaultOptions
        });

        // Graf 8: Device breakdown
        const devicesData = <?php echo json_encode(array_values($devices)); ?>;
        const devicesLabels = <?php echo json_encode(array_keys($devices)); ?>;

        new Chart(document.getElementById('devicesChart'), {
            type: 'pie',
            data: {
                labels: devicesLabels,
                datasets: [{
                    data: devicesData,
                    backgroundColor: [
                        'rgba(201, 162, 39, 0.8)',
                        'rgba(255, 46, 122, 0.8)',
                        'rgba(46, 230, 255, 0.8)'
                    ],
                    borderColor: '#0a0a0f',
                    borderWidth: 2
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            color: '#F5F3EE',
                            padding: 15,
                            font: {
                                size: 14
                            }
                        }
                    }
                }
            }
        });

        // Graf 9: Ticket clicks hodinová aktivita
        const ticketHourlyData = <?php echo json_encode($ticketClicksByHour); ?>;

        new Chart(document.getElementById('ticketHourlyChart'), {
            type: 'line',
            data: {
                labels: Array.from({length: 24}, (_, i) => i + ':00'),
                datasets: [{
                    label: 'Kliky na lístky',
                    data: ticketHourlyData,
                    borderColor: chartColors.pink,
                    backgroundColor: chartColors.pinkTransparent,
                    fill: true,
                    tension: 0.4
                }]
            },
            options: defaultOptions
        });

        // Graf 10: ZUN clicks denní
        <?php if (!empty($zunClicksLog)): ?>
        const zunDates = <?php echo json_encode(array_column($zunClicksLog, 'date')); ?>;
        const zunDailyClicks = <?php echo json_encode(array_column($zunClicksLog, 'daily_clicks')); ?>;

        new Chart(document.getElementById('zunClicksChart'), {
            type: 'bar',
            data: {
                labels: zunDates,
                datasets: [{
                    label: 'Denní kliky na ZUN',
                    data: zunDailyClicks,
                    backgroundColor: chartColors.cyanTransparent,
                    borderColor: chartColors.cyan,
                    borderWidth: 2
                }]
            },
            options: defaultOptions
        });
        <?php endif; ?>
    </script>

    <?php if (!$isAuthenticated): ?>
    <!-- Login Overlay -->
    <div class="login-overlay">
        <div class="login-box<?php echo $loginError ? ' error' : ''; ?>">
            <h2 class="login-title">🔒 Přístup k statistikám</h2>
            <p class="login-subtitle">Zadejte heslo pro zobrazení dashboardu</p>
            <form method="POST" class="login-form">
                <input
                    type="password"
                    name="password"
                    class="login-input"
                    placeholder="Zadejte heslo..."
                    autocomplete="off"
                    autofocus
                    required
                />
                <button type="submit" class="login-button">🎛️ Zobrazit dashboard</button>
                <?php if ($loginError): ?>
                    <div class="login-error">❌ <?php echo htmlspecialchars($loginError); ?></div>
                <?php endif; ?>
            </form>
            <a href="index.html" class="login-back-link">← Zpět na Groovolver</a>
        </div>
    </div>
    <?php endif; ?>
</body>
</html>
