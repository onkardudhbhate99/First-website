<?php
/**
 * OMIIZ2CX - Admin Logout
 */
require_once dirname(__DIR__) . '/config/config.php';

unset($_SESSION['user']);
flash('info', 'Admin session terminated.');
header("Location: " . url('admin/login.php'));
exit;
