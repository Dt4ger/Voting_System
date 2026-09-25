<?php
require_once __DIR__ . '/config.php';

log_activity('LOGOUT', 'User logged out.');

session_unset();
session_destroy();

header('Location: index.php');
exit;

