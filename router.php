<?php
/**
 * Smart Case-Insensitive Flash Router for "Slikarski Visovi (2003)"
 * Works on any Linux/macOS/Windows server (Apache, Nginx, or `php -S`).
 *
 * Solves two CD-ROM -> Web issues:
 * 1. Case sensitivity on Linux servers (e.g. Flash requests `Rechnik/kupola` or `800/lesmand`,
 *    while the file on disk is `RECHNIK/KUPOLA` or `800/LESMAND`).
 * 2. Extensionless SWF files on the CD (`SVSOFIJA`, `IKONI1`, `intro`, `800/*`, `RECHNIK/*`)
 *    need `Content-Type: application/x-shockwave-flash`.
 */

$uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$reqPath = ltrim(rawurldecode($uri), '/');

if ($reqPath === '' || $reqPath === 'index.html' || $reqPath === 'index.php') {
    header('Content-Type: text/html; charset=utf-8');
    readfile(__DIR__ . '/index.html');
    exit;
}

// Prevent directory traversal
if (strpos($reqPath, '..') !== false) {
    http_response_code(400);
    exit('Bad Request');
}

function findFileCaseInsensitive(string $baseDir, string $relativePath): ?string {
    $direct = $baseDir . '/' . $relativePath;
    if (is_file($direct)) {
        return $direct;
    }

    $parts = explode('/', $relativePath);
    $current = $baseDir;

    foreach ($parts as $i => $part) {
        if ($part === '') continue;
        $entries = @scandir($current);
        if ($entries === false) return null;

        $matched = null;
        $partLower = strtolower($part);
        $isLast = ($i === count($parts) - 1);

        foreach ($entries as $entry) {
            if ($entry === '.' || $entry === '..') continue;
            $entryLower = strtolower($entry);
            if ($entryLower === $partLower) {
                $matched = $entry;
                break;
            }
            if ($isLast && ($entryLower === $partLower . '.swf' || $entryLower . '.swf' === $partLower)) {
                $matched = $entry;
                break;
            }
        }

        if ($matched === null) {
            return null;
        }
        $current .= '/' . $matched;
    }

    return is_file($current) ? $current : null;
}

$target = findFileCaseInsensitive(__DIR__, $reqPath);

if ($target === null) {
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    echo "Not found: " . htmlspecialchars($reqPath, ENT_QUOTES, 'UTF-8');
    exit;
}

$ext = strtolower(pathinfo($target, PATHINFO_EXTENSION));
$fh = fopen($target, 'rb');
$hdr = fread($fh, 3);
fclose($fh);

if ($hdr === 'FWS' || $hdr === 'CWS' || $ext === 'swf') {
    $contentType = 'application/x-shockwave-flash';
} elseif ($ext === 'jpg' || $ext === 'jpeg') {
    $contentType = 'image/jpeg';
} elseif ($ext === 'png') {
    $contentType = 'image/png';
} elseif ($ext === 'mp3') {
    $contentType = 'audio/mpeg';
} elseif ($ext === 'json') {
    $contentType = 'application/json; charset=utf-8';
} elseif ($ext === 'html' || $ext === 'htm') {
    $contentType = 'text/html; charset=utf-8';
} elseif ($ext === 'js') {
    $contentType = 'application/javascript; charset=utf-8';
} elseif ($ext === 'css') {
    $contentType = 'text/css; charset=utf-8';
} elseif ($ext === 'ico') {
    $contentType = 'image/x-icon';
} else {
    $contentType = 'application/octet-stream';
}

header('Content-Type: ' . $contentType);
header('Content-Length: ' . filesize($target));
header('Cache-Control: public, max-age=86400');
readfile($target);
