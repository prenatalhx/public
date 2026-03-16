<?php
// Vrátí seznam všech MP3 souborů z /audio a /reklama složek
header('Content-Type: application/json');

$audioFiles = [];

// Načti běžné tracky z /audio
$audioDir = 'audio/';
if (is_dir($audioDir)) {
    $files = scandir($audioDir);
    foreach ($files as $file) {
        if (pathinfo($file, PATHINFO_EXTENSION) === 'mp3') {
            $audioFiles[] = $audioDir . $file;
        }
    }
}

// Načti reklamy z /reklama
$adsDir = 'reklama/';
if (is_dir($adsDir)) {
    $files = scandir($adsDir);
    foreach ($files as $file) {
        if (pathinfo($file, PATHINFO_EXTENSION) === 'mp3') {
            $audioFiles[] = $adsDir . $file;
        }
    }
}

// Shuffle pro náhodné pořadí
shuffle($audioFiles);

echo json_encode([
    'success' => true,
    'count' => count($audioFiles),
    'files' => $audioFiles
]);
?>
