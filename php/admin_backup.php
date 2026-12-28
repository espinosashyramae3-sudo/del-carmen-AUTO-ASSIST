
<?php

require_once __DIR__ . "/auth_helpers.php";
require_once __DIR__ . "/database.php";

require_user_role("admin", "../pages/Admin.php/Admin_Sign-In.php");

date_default_timezone_set("Asia/Manila");

$backupDir = __DIR__ . "/../storage/backups";

if (
    !is_dir($backupDir) &&
    !mkdir($backupDir, 0755, true) &&
    !is_dir($backupDir)
) {
    http_response_code(500);
    header("Content-Type: application/json; charset=utf-8");

    echo json_encode([
        "success" => false,
        "message" => "Backup storage folder is unavailable."
    ]);

    exit;
}

/* =========================================================
   GENERAL HELPERS
========================================================= */

function backup_identifier($value)
{
    return "`" . str_replace("`", "``", $value) . "`";
}

function backup_json_response($status, $payload)
{
    http_response_code($status);
    header("Content-Type: application/json; charset=utf-8");

    echo json_encode($payload);
    exit;
}

function create_backup_filename($suffix = "")
{
    $filename = "del_carmen_auto_assist_backup_"
        . date("Ymd_His")
        . "_"
        . bin2hex(random_bytes(4));

    if ($suffix !== "") {
        $filename .= "_" . $suffix;
    }

    return $filename . ".sql";
}

/* =========================================================
   GET DATABASE TABLES
========================================================= */

function get_database_tables($conn)
{
    $result = mysqli_query($conn, "SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'");

    if (!$result) {
        throw new RuntimeException(
            "Unable to retrieve database tables: " . mysqli_error($conn)
        );
    }

    $tables = [];

    while ($row = mysqli_fetch_row($result)) {
        $tables[] = $row[0];
    }

    mysqli_free_result($result);

    if (empty($tables)) {
        throw new RuntimeException("No database tables were found.");
    }

    return $tables;
}

/* =========================================================
   BUILD COMPLETE TABLE-AND-DATA SQL BACKUP
========================================================= */

function build_sql_dump($conn, $databaseName)
{
    $tables = get_database_tables($conn);

    if (!mysqli_begin_transaction($conn, MYSQLI_TRANS_START_READ_ONLY)) {
        throw new RuntimeException(
            "Unable to start backup transaction: " . mysqli_error($conn)
        );
    }

    try {

        $sql = "-- Del Carmen Poblacion Auto Assist Database Backup\n";
        $sql .= "-- Database: " . $databaseName . "\n";
        $sql .= "-- Created: " . date("Y-m-d H:i:s") . "\n";
        $sql .= "-- Includes table structures and records.\n\n";

        $sql .= "SET NAMES utf8mb4;\n";
        $sql .= "SET FOREIGN_KEY_CHECKS=0;\n\n";

        /*
         * DROP EXISTING TABLES
         * Foreign key checks are disabled.
         */

        foreach ($tables as $table) {
            $sql .= "DROP TABLE IF EXISTS "
                . backup_identifier($table)
                . ";\n";
        }

        $sql .= "\n";

        /*
         * RECREATE TABLE STRUCTURES
         */

        foreach ($tables as $table) {

            $quotedTable = backup_identifier($table);

            $result = mysqli_query(
                $conn,
                "SHOW CREATE TABLE " . $quotedTable
            );

            if (!$result) {
                throw new RuntimeException(
                    "Unable to retrieve structure for {$table}: "
                    . mysqli_error($conn)
                );
            }

            $row = mysqli_fetch_assoc($result);

            mysqli_free_result($result);

            if (!$row || !isset($row["Create Table"])) {
                throw new RuntimeException(
                    "Invalid table structure for {$table}."
                );
            }

            $sql .= $row["Create Table"] . ";\n\n";
        }

        /*
         * EXPORT ALL TABLE RECORDS
         */

        foreach ($tables as $table) {

            $quotedTable = backup_identifier($table);

            $result = mysqli_query(
                $conn,
                "SELECT * FROM " . $quotedTable
            );

            if (!$result) {
                throw new RuntimeException(
                    "Unable to retrieve records from {$table}: "
                    . mysqli_error($conn)
                );
            }

            while ($record = mysqli_fetch_assoc($result)) {

                $columns = [];
                $values = [];







foreach ($record as $column => $value) {

    $columns[] = backup_identifier($column);

    // Protect users' password hashes
    if (
        $table === "users" &&
        $column === "password_hash" &&
        $value !== null
    ) {
        $passwordInfo = password_get_info((string) $value);

        if (empty($passwordInfo["algo"])) {
            $value = password_hash(
                (string) $value,
                PASSWORD_DEFAULT
            );

            if ($value === false) {
                throw new RuntimeException(
                    "Unable to protect user credentials."
                );
            }
        }
    }

    if ($value === null) {
        $values[] = "NULL";
    } else {
        $values[] = "'"
            . mysqli_real_escape_string(
                $conn,
                (string) $value
            )
            . "'";
    }
}








                
                $sql .= "INSERT INTO "
                    . $quotedTable
                    . " ("
                    . implode(", ", $columns)
                    . ") VALUES ("
                    . implode(", ", $values)
                    . ");\n";
            }

            mysqli_free_result($result);

            $sql .= "\n";
        }

        $sql .= "SET FOREIGN_KEY_CHECKS=1;\n";

        if (!mysqli_commit($conn)) {
            throw new RuntimeException(
                "Unable to complete backup transaction."
            );
        }

        return $sql;

    } catch (Throwable $error) {

        mysqli_rollback($conn);

        throw $error;
    }
}









/* =========================================================
   SAVE A BACKUP SNAPSHOT
========================================================= */

function save_backup_snapshot($conn, $databaseName, $backupDir, $suffix = "")
{
    $sqlDump = build_sql_dump($conn, $databaseName);

    $filename = create_backup_filename($suffix);

    $filePath = $backupDir . DIRECTORY_SEPARATOR . $filename;

    $written = file_put_contents(
        $filePath,
        $sqlDump,
        LOCK_EX
    );

    if ($written === false || $written !== strlen($sqlDump)) {

        if (is_file($filePath)) {
            @unlink($filePath);
        }

        throw new RuntimeException(
            "Unable to save the complete database backup."
        );
    }

    if (!is_readable($filePath) || filesize($filePath) === 0) {
        throw new RuntimeException(
            "The saved backup file is empty or unreadable."
        );
    }

    return $filename;
}

/* =========================================================
   LIST SAVED BACKUPS
========================================================= */

function list_saved_backups($backupDir)
{
    $files = glob(
        $backupDir . "/del_carmen_auto_assist_backup_*.sql"
    );

    if (!is_array($files)) {
        return [];
    }

    usort($files, static function ($a, $b) {
        return filemtime($b) <=> filemtime($a);
    });

    $backups = [];

    foreach ($files as $filePath) {

        if (!is_file($filePath) || !is_readable($filePath)) {
            continue;
        }

        $filename = basename($filePath);

        $mtime = filemtime($filePath) ?: time();

        $backups[] = [
            "id" => $filename,
            "filename" => $filename,
            "label" => $filename,
            "created_at" => date("Y-m-d H:i:s", $mtime),
            "size_bytes" => filesize($filePath) ?: 0
        ];
    }

    return $backups;
}

/* =========================================================
   SPLIT SQL STATEMENTS
========================================================= */

function split_sql_statements($sqlContent)
{
    $statements = [];
    $buffer = "";

    $inSingleQuote = false;
    $inDoubleQuote = false;
    $inBacktick = false;

    $length = strlen($sqlContent);

    for ($i = 0; $i < $length; $i++) {

        $char = $sqlContent[$i];

        $next = ($i + 1 < $length)
            ? $sqlContent[$i + 1]
            : "";

        if (
            !$inSingleQuote &&
            !$inDoubleQuote &&
            !$inBacktick
        ) {

            if (
                ($char === "-" && $next === "-") ||
                $char === "#"
            ) {

                $newlinePos = strpos($sqlContent, "\n", $i);

                if ($newlinePos === false) {
                    break;
                }

                $i = $newlinePos;
                continue;
            }
        }

        if (
            $char === "'" &&
            !$inDoubleQuote &&
            !$inBacktick
        ) {

            $backslashCount = 0;

            for ($j = $i - 1; $j >= 0 && $sqlContent[$j] === "\\"; $j--) {
                $backslashCount++;
            }

            if ($backslashCount % 2 === 0) {
                $inSingleQuote = !$inSingleQuote;
            }

        } elseif (
            $char === '"' &&
            !$inSingleQuote &&
            !$inBacktick
        ) {

            $backslashCount = 0;

            for ($j = $i - 1; $j >= 0 && $sqlContent[$j] === "\\"; $j--) {
                $backslashCount++;
            }

            if ($backslashCount % 2 === 0) {
                $inDoubleQuote = !$inDoubleQuote;
            }

        } elseif (
            $char === "`" &&
            !$inSingleQuote &&
            !$inDoubleQuote
        ) {

            $inBacktick = !$inBacktick;
        }

        if (
            $char === ";" &&
            !$inSingleQuote &&
            !$inDoubleQuote &&
            !$inBacktick
        ) {

            $statement = trim($buffer);

            if ($statement !== "") {
                $statements[] = $statement;
            }

            $buffer = "";

            continue;
        }

        $buffer .= $char;
    }

    $tail = trim($buffer);

    if ($tail !== "") {
        $statements[] = $tail;
    }

    return $statements;
}

/* =========================================================
   DETERMINE REQUEST ACTION
========================================================= */

$action = $_GET["action"] ?? $_POST["action"] ?? "";

/* =========================================================
   ACTION 1: LIST BACKUP SNAPSHOTS
========================================================= */

if (
    $_SERVER["REQUEST_METHOD"] === "GET" &&
    $action === "list_backups"
) {

    try {

        backup_json_response(200, [
            "success" => true,
            "backups" => list_saved_backups($backupDir)
        ]);

    } catch (Throwable $error) {

        error_log(
            "Backup listing error: " . $error->getMessage()
        );

        backup_json_response(500, [
            "success" => false,
            "message" => "Unable to load backup list."
        ]);
    }
}

/* =========================================================
   ACTION 2: RESTORE FULL DATABASE BACKUP
========================================================= */

if (
    $_SERVER["REQUEST_METHOD"] === "POST" &&
    $action === "restore_backup"
) {

    $csrfToken = $_POST["csrf_token"]
        ?? ($_SERVER["HTTP_X_CSRF_TOKEN"] ?? null);

    if (!valid_csrf_token($csrfToken)) {

        backup_json_response(403, [
            "success" => false,
            "message" => "Invalid security token. Refresh the page."
        ]);
    }

    $backupId = isset($_POST["backup_id"])
        ? basename(trim((string) $_POST["backup_id"]))
        : "";

    if (
        $backupId === "" ||
        !preg_match(
            '/\Adel_carmen_auto_assist_backup_[A-Za-z0-9_-]+\.sql\z/',
            $backupId
        )
    ) {

        backup_json_response(422, [
            "success" => false,
            "message" => "Invalid backup file selected."
        ]);
    }

    $targetFile = $backupDir . DIRECTORY_SEPARATOR . $backupId;

    if (!is_file($targetFile) || !is_readable($targetFile)) {

        backup_json_response(404, [
            "success" => false,
            "message" => "Selected backup snapshot was not found."
        ]);
    }

    $foreignKeysDisabled = false;
    $safetyBackupId = null;
    $restoreCompleted = false;

    try {

        /*
         * STEP 1:
         * READ SELECTED BACKUP
         */

        $sqlContent = file_get_contents($targetFile);

        if ($sqlContent === false || trim($sqlContent) === "") {
            throw new RuntimeException(
                "The selected backup file is empty or unreadable."
            );
        }

        if (
            strpos(
                $sqlContent,
                "-- Del Carmen Poblacion Auto Assist Database Backup"
            ) === false
        ) {

            throw new RuntimeException(
                "The selected file is not a recognized Auto Assist database backup."
            );
        }

        $statements = split_sql_statements($sqlContent);

        if (empty($statements)) {
            throw new RuntimeException(
                "No SQL statements were found in the backup."
            );
        }

        /*
         * STEP 2:
         * CREATE AUTOMATIC SAFETY BACKUP
         *
         * This protects the current database
         * before the selected backup is restored.
         */

        $safetyBackupId = save_backup_snapshot(
            $conn,
            $database ?? "",
            $backupDir,
            "safety"
        );






        /*
 * STEP 3:
 * IDENTIFY TABLES INCLUDED IN THE SELECTED BACKUP
 */

$backupTables = [];

foreach ($statements as $statement) {
    if (
        preg_match(
            '/^\s*CREATE\s+TABLE\s+`((?:``|[^`])+)`/i',
            $statement,
            $matches
        )
    ) {
        $tableName = str_replace("``", "`", $matches[1]);
        $backupTables[] = $tableName;
    }
}

$backupTables = array_values(array_unique($backupTables));

if (empty($backupTables)) {
    throw new RuntimeException(
        "No valid database table structures were found in this backup."
    );
}

/*
 * STEP 4:
 * DISABLE FOREIGN KEY CHECKS
 */

if (!mysqli_query($conn, "SET FOREIGN_KEY_CHECKS=0")) {
    throw new RuntimeException(
        "Unable to disable foreign key checks: "
        . mysqli_error($conn)
    );
}

$foreignKeysDisabled = true;

/*
 * STEP 5:
 * REMOVE TABLES NOT INCLUDED IN THE SELECTED BACKUP
 */

$currentTables = get_database_tables($conn);

foreach ($currentTables as $currentTable) {
    if (!in_array($currentTable, $backupTables, true)) {
        $dropQuery = "DROP TABLE IF EXISTS "
            . backup_identifier($currentTable);

        if (!mysqli_query($conn, $dropQuery)) {
            throw new RuntimeException(
                "Unable to remove table {$currentTable}: "
                . mysqli_error($conn)
            );
        }
    }
}

/*
 * STEP 6:
 * RESTORE THE SELECTED BACKUP
 */

foreach ($statements as $index => $statement) {
    if (!mysqli_query($conn, $statement)) {
        throw new RuntimeException(
            "SQL statement #" . ($index + 1)
            . " failed: "
            . mysqli_error($conn)
        );
    }
}

/*
 * STEP 7:
 * RE-ENABLE FOREIGN KEY CHECKS
 */

if (!mysqli_query($conn, "SET FOREIGN_KEY_CHECKS=1")) {
    throw new RuntimeException(
        "Unable to re-enable foreign key checks: "
        . mysqli_error($conn)
    );
}

$foreignKeysDisabled = false;

/*
 * STEP 8:
 * VERIFY RESTORED TABLES
 */

$restoredTables = get_database_tables($conn);

foreach ($backupTables as $expectedTable) {
    if (!in_array($expectedTable, $restoredTables, true)) {
        throw new RuntimeException(
            "Restoration verification failed. Missing table: "
            . $expectedTable
        );
    }
}

$restoreCompleted = true;







        backup_json_response(200, [
            "success" => true,
            "message" => "Full database restoration completed successfully.",
            "backup_id" => $backupId,
            "safety_backup_id" => $safetyBackupId
        ]);

    } catch (Throwable $error) {

        if ($foreignKeysDisabled) {
            @mysqli_query($conn, "SET FOREIGN_KEY_CHECKS=1");
        }

        error_log(
            "Database restoration error: "
            . $error->getMessage()
        );

        backup_json_response(500, [
            "success" => false,
            "message" => "Database restoration failed: "
                . $error->getMessage(),

            "safety_backup_created" => ($safetyBackupId !== null),

            "safety_backup_id" => $safetyBackupId,

            "recovery_instruction" =>
                "Your safety backup was saved before restoration. "
                . "Use that backup to recover the previous database state "
                . "if necessary."
        ]);
    }
}

/* =========================================================
   ACTION 3: CREATE AND DOWNLOAD DATABASE BACKUP
========================================================= */

try {

    $filename = save_backup_snapshot(
        $conn,
        $database ?? "",
        $backupDir
    );

    $savedPath = $backupDir . DIRECTORY_SEPARATOR . $filename;

    header("Content-Type: application/sql; charset=utf-8");

    header(
        "Content-Disposition: attachment; filename=\""
        . $filename
        . "\""
    );

    header("Cache-Control: private, no-store, max-age=0");

    readfile($savedPath);

    exit;

} catch (Throwable $error) {

    error_log(
        "Unable to create database backup: "
        . $error->getMessage()
    );

    http_response_code(500);

    exit("The database backup could not be created.");
}
