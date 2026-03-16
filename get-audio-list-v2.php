<?php
// Vrátí seznam všech MP3 souborů z /audio a /reklama složek - V2
header('Content-Type: application/json');
header('Cache-Control: no-cache, must-revalidate');

$audioFiles = [];
$debug = [];

// Načti běžné tracky z /audio
$audioDir = 'audio/';
if (is_dir($audioDir)) {
    $files = scandir($audioDir);
    $debug['audio_dir_exists'] = true;
    $debug['audio_files_count'] = 0;
    foreach ($files as $file) {
        if (pathinfo($file, PATHINFO_EXTENSION) === 'mp3') {
            $audioFiles[] = $audioDir . $file;
            $debug['audio_files_count']++;
        }
    }
} else {
    $debug['audio_dir_exists'] = false;
}

// Načti reklamy z /reklama
$adsDir = 'reklama/';
if (is_dir($adsDir)) {
    $files = scandir($adsDir);
    $debug['reklama_dir_exists'] = true;
    $debug['reklama_files_count'] = 0;
    foreach ($files as $file) {
        if (pathinfo($file, PATHINFO_EXTENSION) === 'mp3') {
            $audioFiles[] = $adsDir . $file;
            $debug['reklama_files_count']++;
        }
    }
} else {
    $debug['reklama_dir_exists'] = false;
}

// Shuffle pro náhodné pořadí
shuffle($audioFiles);

echo json_encode([
    'success' => true,
    'count' => count($audioFiles),
    'files' => $audioFiles,
    'debug' => $debug
], JSON_PRETTY_PRINT);
?>
