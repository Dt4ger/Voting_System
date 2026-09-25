<?php
require_once __DIR__ . '/config.php';

try {
    $mysqli->query("ALTER TABLE users ADD COLUMN totp_secret VARCHAR(255) DEFAULT NULL AFTER role");
    echo "Added totp_secret column to users table.<br>";
} catch (Exception $e) {
    if (strpos($e->getMessage(), 'Duplicate column name') !== false) {
        echo "totp_secret column already exists in users table.<br>";
    } else {
        echo "Error adding totp_secret: " . $e->getMessage() . "<br>";
    }
}
?>
