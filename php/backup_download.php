<?php
declare(strict_types=1);

require_once __DIR__ . "/auth_helpers.php";
require_user_role("admin", "../pages/Admin_Sign-In.php");

$rawFile = $_GET["file"] ?? "";
$file = basename(trim((string) $rawFile));

if ($file === "" || !preg_match('/^[A-Za-z0-9_.-]+\.sql$/i', $file)) {
    http_response_code(400);
    exit("Invalid backup file name.");
}

// Eksaktong mga folder na hahanapan ng .sql backup files
$possibleDirs = [
    __DIR__ . "/../backups",
    __DIR__ . "/../backup",
    __DIR__ . "/../sql_backups",
    __DIR__ . "/../sql",
    __DIR__ . "/../database/backups",
    __DIR__ . "/../database",
    __DIR__ . "/backups",
    __DIR__ . "/backup",
    __DIR__ . "/sql",
    __DIR__,
];

$filePath = null;

foreach ($possibleDirs as $dir) {
    $realDir = realpath($dir);
    if ($realDir && is_dir($realDir)) {
        $candidate = realpath($realDir . DIRECTORY_SEPARATOR . $file);
        if ($candidate && strpos($candidate, $realDir) === 0 && is_file($candidate)) {
            $filePath = $candidate;
            break;
        }
    }
}

if ($filePath === null) {
    $projectRoot = realpath(__DIR__ . "/..");
    if ($projectRoot && is_dir($projectRoot)) {
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($projectRoot, FilesystemIterator::SKIP_DOTS)
        );
        foreach ($iterator as $item) {
            if ($item->isFile() && strcasecmp($item->getFilename(), $file) === 0) {
                $realCandidate = realpath($item->getPathname());
                if ($realCandidate && strpos($realCandidate, $projectRoot) === 0) {
                    $filePath = $realCandidate;
                    break;
                }
            }
        }
    }
}

if ($filePath === null || !is_readable($filePath)) {
    http_response_code(404);
    exit("Backup file not found.");
}

while (ob_get_level() > 0) {
    ob_end_clean();
}

header("Content-Description: File Transfer");
header("Content-Type: application/sql; charset=utf-8");
header('Content-Disposition: attachment; filename="' . str_replace('"', "", $file) . '"');
header("Content-Length: " . (string) filesize($filePath));
header("Cache-Control: no-store, no-cache, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");

readfile($filePath);
exit;