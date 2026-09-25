<?php
require_once __DIR__ . '/vendor/autoload.php';
try {
    $qr = new \RobThree\Auth\Providers\Qr\QRServerProvider();
    $tfa = new \RobThree\Auth\TwoFactorAuth($qr, 'VoteWisely');
    echo "Secret successfully created: " . $tfa->createSecret() . "\n";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
