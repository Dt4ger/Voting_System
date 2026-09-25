<?php
require_once __DIR__ . '/config.php';

try {
    // Add reset_token
    $mysqli->query("ALTER TABLE users ADD COLUMN reset_token VARCHAR(64) DEFAULT NULL");
    echo "Added reset_token column.<br>";
} catch (Exception $e) {
    if (strpos($e->getMessage(), 'Duplicate column name') !== false) {
        echo "reset_token column already exists.<br>";
    } else {
        echo "Error adding reset_token: " . $e->getMessage() . "<br>";
    }
}

try {
    // Add reset_expires
    $mysqli->query("ALTER TABLE users ADD COLUMN reset_expires DATETIME DEFAULT NULL");
    echo "Added reset_expires column.<br>";
} catch (Exception $e) {
    if (strpos($e->getMessage(), 'Duplicate column name') !== false) {
        echo "reset_expires column already exists.<br>";
    } else {
        echo "Error adding reset_expires: " . $e->getMessage() . "<br>";
    }
}

echo "Database upgrade completed.";
?>
