<?php
// Test get-audio-list.php output
header('Content-Type: text/html; charset=utf-8');

echo "<h1>Test Audio List</h1>";
echo "<h2>Checking directories:</h2>";

echo "<h3>1. Audio directory:</h3>";
$audioDir = 'audio/';
if (is_dir($audioDir)) {
    echo "✅ Directory exists: $audioDir<br>";
    $files = scandir($audioDir);
    $mp3Files = array_filter($files, function($f) {
        return pathinfo($f, PATHINFO_EXTENSION) === 'mp3';
    });
    echo "MP3 files found: " . count($mp3Files) . "<br>";
    echo "<ul>";
    foreach ($mp3Files as $f) {
        echo "<li>" . htmlspecialchars($audioDir . $f) . "</li>";
    }
    echo "</ul>";
} else {
    echo "❌ Directory does NOT exist: $audioDir<br>";
}

echo "<h3>2. Reklama directory:</h3>";
$adsDir = 'reklama/';
if (is_dir($adsDir)) {
    echo "✅ Directory exists: $adsDir<br>";
    $files = scandir($adsDir);
    $mp3Files = array_filter($files, function($f) {
        return pathinfo($f, PATHINFO_EXTENSION) === 'mp3';
    });
    echo "MP3 files found: " . count($mp3Files) . "<br>";
    echo "<ul>";
    foreach ($mp3Files as $f) {
        echo "<li>" . htmlspecialchars($adsDir . $f) . "</li>";
    }
    echo "</ul>";
} else {
    echo "❌ Directory does NOT exist: $adsDir<br>";
}

echo "<h3>3. get-audio-list.php output:</h3>";
include 'get-audio-list.php';
?>
