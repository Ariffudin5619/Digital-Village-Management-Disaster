<?php
// import_schema.php — import SQL via mysqli to avoid needing mysql client
$host = getenv('DVMD_DB_HOST') ?: '127.0.0.1';
$port = getenv('DVMD_DB_PORT') ?: '3306';
$user = getenv('DVMD_DB_USER') ?: 'root';
$pass = getenv('DVMD_DB_PASS') ?: '';
$db = getenv('DVMD_DB_NAME') ?: 'dvmd_db';

$sqlFile = __DIR__ . '/database/dvmd_db.sql';
if (!file_exists($sqlFile)) {
    echo "SQL file not found: $sqlFile\n";
    exit(1);
}

// connect without database to create it if needed
$conn = new mysqli($host, $user, $pass, '', (int)$port);
if ($conn->connect_error) {
    echo "MySQL connect failed: " . $conn->connect_error . "\n";
    exit(1);
}

if (! $conn->query("CREATE DATABASE IF NOT EXISTS `" . $conn->real_escape_string($db) . "` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci")) {
    echo "Failed to create database: " . $conn->error . "\n";
}

$conn->select_db($db);

$sql = file_get_contents($sqlFile);
// split statements (simple) — works for this SQL
$statements = array_filter(array_map('trim', preg_split('/;\s*\n/', $sql)));
foreach ($statements as $stmt) {
    if ($stmt === '') continue;
    if (! $conn->query($stmt)) {
        echo "Statement failed: " . $conn->error . "\n";
        // continue for now
    }
}

echo "Import complete.\n";

?>
