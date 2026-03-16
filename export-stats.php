<?php
// CSV Export statistik
$visitorLog = json_decode(file_get_contents('visitor_log.json'), true) ?? [];
$ticketLog = json_decode(file_get_contents('ticket_clicks_log.json'), true) ?? [];

// Merge data by date
$combinedData = [];

foreach ($visitorLog as $entry) {
    $date = $entry['date'];
    $combinedData[$date] = [
        'date' => $date,
        'daily_visits' => $entry['daily_visits'] ?? 0,
        'total_visits' => $entry['total_count'] ?? 0,
        'daily_clicks' => 0,
        'total_clicks' => 0,
        'conversion_rate' => 0
    ];
}

foreach ($ticketLog as $entry) {
    $date = $entry['date'];
    if (!isset($combinedData[$date])) {
        $combinedData[$date] = [
            'date' => $date,
            'daily_visits' => 0,
            'total_visits' => 0,
            'daily_clicks' => $entry['daily_clicks'] ?? 0,
            'total_clicks' => $entry['total_clicks'] ?? 0,
            'conversion_rate' => 0
        ];
    } else {
        $combinedData[$date]['daily_clicks'] = $entry['daily_clicks'] ?? 0;
        $combinedData[$date]['total_clicks'] = $entry['total_clicks'] ?? 0;
    }
}

// Calculate conversion rates
foreach ($combinedData as $date => $data) {
    if ($data['daily_visits'] > 0) {
        $combinedData[$date]['conversion_rate'] = round(($data['daily_clicks'] / $data['daily_visits']) * 100, 2);
    }
}

// Sort by date
ksort($combinedData);

// Set headers for CSV download
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename=groovolver-stats-' . date('Y-m-d') . '.csv');

// Create output stream
$output = fopen('php://output', 'w');

// UTF-8 BOM for Excel compatibility
fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

// CSV Headers
fputcsv($output, [
    'Datum',
    'Denní návštěvy',
    'Celkem návštěv',
    'Denní kliky',
    'Celkem kliků',
    'Konverze (%)'
]);

// CSV Data
foreach ($combinedData as $row) {
    fputcsv($output, [
        $row['date'],
        $row['daily_visits'],
        $row['total_visits'],
        $row['daily_clicks'],
        $row['total_clicks'],
        $row['conversion_rate']
    ]);
}

fclose($output);
exit();
?>
