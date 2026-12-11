<?php
/**
 * OMIIZ2CX - Logout
 */
require_once __DIR__ . '/config/config.php';

unset($_SESSION['user']);
flash('info', 'You have been successfully signed out.');
header("Location: " . url());
exit;
